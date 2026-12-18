<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use App\Models\Ujian;
use App\Models\Soal;
use App\Models\HasilUjian;
use App\Models\JawabanSiswa;
use App\Models\LogUjian;

class UjianSiswaController extends Controller
{
    /**
     * Daftar ujian aktif sesuai kelas siswa
     */
    public function index()
    {
        $siswa = Auth::user()->siswa()->with('kelas')->first();

        if (!$siswa) {
            return redirect('/app/dashboard-siswa')->withErrors(['Data siswa tidak ditemukan.']);
        }

        // Hanya ujian periode aktif yang ditampilkan ke siswa
        // (ujians.periode_id sudah ada; guard bila migrasi belum jalan).
        $periodeAktifId = \App\Models\PeriodeAkademik::aktifId();
        $filterPeriode = $periodeAktifId && \Illuminate\Support\Facades\Schema::hasColumn('ujians', 'periode_id');

        // Ujian aktif untuk kelas siswa ini
        $ujianAktif = Ujian::whereHas('kelasList', fn($q) => $q->where('kelas.id', $siswa->kelas_id))
            ->where('status', 'aktif')
            ->when($filterPeriode, fn ($q) => $q->where('periode_id', $periodeAktifId))
            ->with('kelasList')
            ->first();

        // Ujian yang sudah dikerjakan siswa (selesai/dinilai)
        $riwayat = HasilUjian::where('siswa_id', $siswa->id)
            ->when($filterPeriode, fn ($q) => $q->whereHas('ujian', fn ($u) => $u->where('periode_id', $periodeAktifId)))
            ->with(['ujian' => fn($q) => $q->select('id', 'judul', 'bab', 'tanggal', 'status')])
            ->whereIn('status', ['selesai', 'dinilai'])
            ->orderBy('created_at', 'desc')
            ->get();

        // Cek apakah siswa sedang mengerjakan ujian
        $sedangMengerjakan = HasilUjian::where('siswa_id', $siswa->id)
            ->where('status', 'mengerjakan')
            ->with('ujian')
            ->first();

        return view('siswa.ujian.index', compact('siswa', 'ujianAktif', 'riwayat', 'sedangMengerjakan'));
    }

    /**
     * Validasi token dan mulai ujian
     */
    public function masuk(Request $request, $id)
    {
        $request->validate([
            'token' => 'required|string|size:6',
        ]);

        $siswa = Auth::user()->siswa()->with('kelas')->first();
        if (!$siswa) {
            return back()->withErrors(['Data siswa tidak ditemukan.']);
        }

        $ujian = Ujian::with('kelasList')->find($id);

        if (!$ujian || !$ujian->isAktif()) {
            return back()->withErrors(['Ujian tidak aktif atau tidak ditemukan.']);
        }

        // Cek kelas siswa sesuai
        $kelasIds = $ujian->kelasList->pluck('id')->map(fn ($i) => (int) $i)->toArray();
        if (!in_array((int) $siswa->kelas_id, $kelasIds, true)) {
            return back()->withErrors(['Anda tidak terdaftar di kelas ujian ini.']);
        }

        // Periode & tanggal (audit butir 26): ujian periode lain atau
        // yang tanggalnya belum tiba tidak bisa dimasuki.
        $periodeAktifId = \App\Models\PeriodeAkademik::aktifId();
        if ($ujian->periode_id && $periodeAktifId && (int) $ujian->periode_id !== (int) $periodeAktifId) {
            return back()->withErrors(['Ujian ini bukan ujian periode aktif.']);
        }
        $sudahMulai = HasilUjian::where('siswa_id', $siswa->id)
            ->where('ujian_id', $ujian->id)->where('status', 'mengerjakan')->exists();
        if (!$sudahMulai && $ujian->tanggal) {
            $tanggalUjian = \Illuminate\Support\Carbon::parse($ujian->tanggal)->startOfDay();
            if ($tanggalUjian->gt(now()->startOfDay())) {
                return back()->withErrors(['Ujian belum dimulai. Ujian dilaksanakan pada ' . $tanggalUjian->translatedFormat('d F Y') . '.']);
            }
            if ($tanggalUjian->lt(now()->startOfDay())) {
                return back()->withErrors(['Tanggal ujian sudah lewat. Hubungi guru bila ujian masih harus dikerjakan.']);
            }
        }

        if (!$ujian->token) {
            return back()->withErrors(['Token ujian belum dibuat. Minta guru mengaktifkan ujian terlebih dahulu.']);
        }
        if ($ujian->token_expired_at && now()->gt($ujian->token_expired_at)) {
            return back()->withErrors(['Token ujian sudah kedaluwarsa. Minta token baru kepada guru.']);
        }

        // Batas percobaan token (audit butir 15): maksimal 5 token salah
        // per siswa per ujian dalam 10 menit, agar token tidak ditebak paksa.
        $kunciToken = 'token-ujian:' . $ujian->id . ':' . $siswa->id;
        if (RateLimiter::tooManyAttempts($kunciToken, 5)) {
            return back()->withErrors([
                'Terlalu banyak percobaan token salah. Tunggu ' . RateLimiter::availableIn($kunciToken) . ' detik, lalu coba lagi dengan token dari guru.',
            ]);
        }
        if (!hash_equals(strtoupper((string) $ujian->token), strtoupper(trim($request->token)))) {
            RateLimiter::hit($kunciToken, 600);
            return back()->withErrors(['Token ujian salah.']);
        }
        RateLimiter::clear($kunciToken);

        // Cek sudah pernah submit
        $existing = HasilUjian::where('siswa_id', $siswa->id)
            ->where('ujian_id', $ujian->id)
            ->first();

        if ($existing && in_array($existing->status, ['selesai', 'dinilai'])) {
            return redirect()->route('siswa.ujian.hasil', $ujian->id)
                ->with('info', 'Anda sudah menyelesaikan ujian ini.');
        }

        // Cek multi device — tandai session
        $deviceKey = 'ujian_device_' . $ujian->id;
        $existingSession = session($deviceKey);

        if ($existing && $existing->status === 'mengerjakan') {
            // Resume memakai token ujian = ambil alih sesi secara sadar;
            // perangkat lama sesudah ini ditolak (butir 27).
            session([$deviceKey => $siswa->id]);
            $this->terbitkanSesi($existing);
            return redirect()->route('siswa.ujian.kerjakan', $ujian->id);
        }

        // Buat record hasil ujian baru
        DB::beginTransaction();
        try {
            $hasilBaru = HasilUjian::create([
                'siswa_id'    => $siswa->id,
                'ujian_id'    => $ujian->id,
                'status'      => 'mengerjakan',
                'started_at'  => now(),
            ]);

            LogUjian::create([
                'siswa_id'   => $siswa->id,
                'ujian_id'   => $ujian->id,
                'event'      => 'mulai',
                'detail'     => 'Siswa mulai mengerjakan ujian',
                'created_at' => now(),
            ]);

            DB::commit();
            session([$deviceKey => $siswa->id]);
            $this->terbitkanSesi($hasilBaru);
            return redirect()->route('siswa.ujian.kerjakan', $ujian->id);
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withErrors(['Gagal memulai ujian. Silakan coba lagi.']);
        }
    }

    /**
     * Satu sesi aktif (audit butir 27): token sesi acak per hasil ujian.
     * Masuk memakai token ujian menerbitkan token sesi baru (mengambil
     * alih); perangkat lama sesudah itu ditolak di kerjakan/autosave/
     * submit/log. Sebelum migrasi sesi_aktif jalan, perilaku lama.
     */
    private function kolomSesiAda(): bool
    {
        return \Illuminate\Support\Facades\Schema::hasColumn('hasil_ujians', 'sesi_aktif');
    }

    private function terbitkanSesi(HasilUjian $hasil): void
    {
        if (!$this->kolomSesiAda()) return;
        $token = \Illuminate\Support\Str::random(48);
        $hasil->forceFill(['sesi_aktif' => hash('sha256', $token)])->save();
        session(['ujian_sesi_' . $hasil->ujian_id => $token]);
    }

    private function sesiSayaAktif(HasilUjian $hasil): bool
    {
        if (!$this->kolomSesiAda() || !$hasil->sesi_aktif) return true;
        $token = session('ujian_sesi_' . $hasil->ujian_id);
        return is_string($token) && hash_equals($hasil->sesi_aktif, hash('sha256', $token));
    }

    private function pesanSesiLain(): string
    {
        return 'Ujian ini sedang dibuka di perangkat lain. Tutup perangkat itu, atau masuk lagi memakai token ujian dari guru untuk melanjutkan di perangkat ini.';
    }

    /** Batas akhir pengerjaan menurut server (started_at + durasi + toleransi jaringan 60 detik). */
    private function lewatBatasWaktu($hasil, $ujian): bool
    {
        if (!$hasil?->started_at || !$ujian) {
            return false;
        }
        return now()->gt($hasil->started_at->copy()->addMinutes(max(1, (int) $ujian->durasi))->addSeconds(60));
    }

    /**
     * Halaman pengerjaan ujian
     */
    public function kerjakan(Request $request, $id)
    {
        $siswa = Auth::user()->siswa;
        if (!$siswa) {
            return redirect()->route('siswa.ujian.index');
        }

        $ujian = Ujian::with(['kelasList', 'soals' => fn($q) => $q->orderBy('urutan')])->find($id);

        if (!$ujian || !$ujian->isAktif()) {
            return redirect()->route('siswa.ujian.index')->withErrors(['Ujian sudah tidak aktif.']);
        }

        // Pemeriksaan halaman disamakan dengan server (audit butir 26):
        // kelas target, periode aktif, dan tanggal pelaksanaan.
        $kelasIds = $ujian->kelasList->pluck('id')->map(fn ($i) => (int) $i)->all();
        if (!in_array((int) $siswa->kelas_id, $kelasIds, true)) {
            return redirect()->route('siswa.ujian.index')
                ->withErrors(['Anda tidak terdaftar di kelas ujian ini.']);
        }
        $periodeAktifId = \App\Models\PeriodeAkademik::aktifId();
        if ($ujian->periode_id && $periodeAktifId && (int) $ujian->periode_id !== (int) $periodeAktifId) {
            return redirect()->route('siswa.ujian.index')
                ->withErrors(['Ujian ini bukan ujian periode aktif.']);
        }
        if ($ujian->tanggal
            && \Illuminate\Support\Carbon::parse($ujian->tanggal)->startOfDay()->gt(now()->startOfDay())) {
            return redirect()->route('siswa.ujian.index')
                ->withErrors(['Ujian belum dimulai.']);
        }

        $hasil = HasilUjian::where('siswa_id', $siswa->id)
            ->where('ujian_id', $id)
            ->first();

        if (!$hasil) {
            return redirect()->route('siswa.ujian.index')->withErrors(['Anda belum memulai ujian ini.']);
        }

        if (in_array($hasil->status, ['selesai', 'dinilai'])) {
            return redirect()->route('siswa.ujian.hasil', $id);
        }

        if (!$this->sesiSayaAktif($hasil)) {
            return redirect()->route('siswa.ujian.index')->withErrors([$this->pesanSesiLain()]);
        }

        // Deadline durasi server: halaman tidak dibuka lagi setelah waktu
        // habis. Jawaban yang sudah tersimpan langsung dikumpulkan dan
        // dinilai (payload baru tidak diterima), siswa tidak menggantung.
        if ($this->lewatBatasWaktu($hasil, $ujian)) {
            $request->merge(['jawaban' => [], 'reason' => 'Waktu habis, halaman dibuka kembali']);
            return $this->submit($request, $id);
        }

        // Ambil jawaban yang sudah disimpan
        $jawabanTersimpan = JawabanSiswa::where('siswa_id', $siswa->id)
            ->where('ujian_id', $id)
            ->pluck('jawaban', 'soal_id');
        // Cap waktu jawaban server terbaru: jawaban lokal browser yang
        // lebih lama dari ini tidak boleh menimpa (butir 27).
        $terbaruServer = JawabanSiswa::where('siswa_id', $siswa->id)
            ->where('ujian_id', $id)->max('updated_at');
        $jawabanServerTs = $terbaruServer
            ? \Illuminate\Support\Carbon::parse($terbaruServer)->getTimestamp() * 1000
            : 0;

        // Hitung sisa waktu berdasarkan server time
        $startedAt = $hasil->started_at;
        $durasiDetik = (int) $ujian->durasi * 60;
        $terpakai = $startedAt ? max(0, now()->getTimestamp() - $startedAt->getTimestamp()) : 0;
        $sisaDetik = max(0, $durasiDetik - $terpakai);

        return response()
            ->view('siswa.ujian.kerjakan', compact('ujian', 'hasil', 'jawabanTersimpan', 'sisaDetik', 'jawabanServerTs'))
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0, post-check=0, pre-check=0')
            ->header('Pragma', 'no-cache')
            ->header('Expires', 'Sun, 02 Jan 1990 00:00:00 GMT');
    }

    /**
     * AJAX: simpan jawaban (auto-save)
     */
    public function simpanJawaban(Request $request, $id)
    {
        if (!$request->ajax() && !$request->wantsJson() && !$request->isJson() && $request->header('X-Requested-With') !== 'XMLHttpRequest') {
            return response()->json(['error' => 'Forbidden'], 403);
        }

        $siswa = Auth::user()->siswa;
        if (!$siswa) {
            return response()->json(['error' => 'Unauthorized'], 401);
        }

        $jawabanPayload = $request->input('jawaban', []);

        if (is_array($jawabanPayload) && count($jawabanPayload) > 200) {
            return response()->json(['error' => 'Payload jawaban terlalu besar'], 413);
        }
        if (!is_array($jawabanPayload) || empty($jawabanPayload)) {
            return response()->json(['success' => true]);
        }

        DB::beginTransaction();
        try {
            $hasil = HasilUjian::where('siswa_id', $siswa->id)
                ->where('ujian_id', $id)
                ->lockForUpdate()
                ->first();

            if (!$hasil) {
                DB::rollBack();
                return response()->json(['error' => 'Ujian tidak ditemukan'], 400);
            }

            if ($hasil->status !== 'mengerjakan') {
                DB::rollBack();
                return response()->json(['error' => 'Ujian sudah selesai'], 409);
            }

            if (!$this->sesiSayaAktif($hasil)) {
                DB::rollBack();
                return response()->json(['error' => $this->pesanSesiLain(), 'sesi_lain' => true], 409);
            }

            if ($this->lewatBatasWaktu($hasil, Ujian::find($id))) {
                DB::rollBack();
                return response()->json(['error' => 'Waktu ujian sudah habis. Jawaban tidak lagi disimpan.', 'expired' => true], 409);
            }

            // Essay manual dikerjakan di buku: jawabannya tidak disimpan sistem.
            $soalIds = Soal::where('ujian_id', $id)->get()
                ->reject(fn ($soal) => $soal->isEssayManual())
                ->pluck('id')->toArray();
            
            $now = now();
            $batchJawaban = [];

            foreach ($jawabanPayload as $soalId => $jawaban) {
                if (in_array($soalId, $soalIds)) {
                    $batchJawaban[] = [
                        'siswa_id'   => $siswa->id,
                        'soal_id'    => $soalId,
                        'ujian_id'   => $id,
                        'jawaban'    => is_scalar($jawaban) ? mb_substr((string) $jawaban, 0, 10000) : '',
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }
            }

            if (!empty($batchJawaban)) {
                JawabanSiswa::upsert(
                    $batchJawaban,
                    ['siswa_id', 'soal_id'], // Unique index
                    ['ujian_id', 'jawaban', 'updated_at']
                );
            }

            DB::commit();
            return response()->json(['success' => true, 'saved_at' => now()->toTimeString()]);
        } catch (\Exception $e) {
            DB::rollBack();
            \Illuminate\Support\Facades\Log::error('Error simpan jawaban autosave: ' . $e->getMessage());
            return response()->json(['error' => 'Gagal menyimpan jawaban'], 500);
        }
    }

    /**
     * Submit ujian (selesai mengerjakan)
     */
    public function submit(Request $request, $id)
    {
        $siswa = Auth::user()->siswa;
        if (!$siswa) {
            return $this->submitResponse($request, false, 'Unauthorized');
        }

        $ujian = Ujian::with('soals')->find($id);
        if (!$ujian) {
            return $this->submitResponse($request, false, 'Ujian tidak ditemukan.');
        }

        DB::beginTransaction();
        try {
            // Kunci baris ujian lebih dulu, lalu hasil — urutan yang sama
            // dengan Akhiri guru (audit butir 11) agar submit bersamaan
            // tidak saling menimpa dan tidak deadlock.
            Ujian::whereKey($id)->lockForUpdate()->first();
            $hasil = HasilUjian::where('siswa_id', $siswa->id)
                ->where('ujian_id', $id)
                ->lockForUpdate()
                ->first();

            if (!$hasil) {
                DB::rollBack();
                return $this->submitResponse($request, false, 'Tidak ada sesi ujian aktif.');
            }

            if ($hasil->status !== 'mengerjakan') {
                DB::rollBack();
                return $this->submitResponse($request, true, 'Ujian sudah dikumpulkan sebelumnya.', $id);
            }

            if (!$this->sesiSayaAktif($hasil)) {
                DB::rollBack();
                return $this->submitResponse($request, false, $this->pesanSesiLain());
            }

            // Lewat batas waktu server: payload baru diabaikan, yang dinilai
            // hanya jawaban yang sudah tersimpan sebelum waktu habis.
            $jawabanPayload = $this->lewatBatasWaktu($hasil, $ujian) ? [] : $request->input('jawaban', []);
            if (is_array($jawabanPayload) && count($jawabanPayload) > 200) {
                $jawabanPayload = array_slice($jawabanPayload, 0, 200, true);
            }
            if (is_array($jawabanPayload) && !empty($jawabanPayload)) {
                $soalIds = $ujian->soals->reject(fn ($soal) => $soal->isEssayManual())->pluck('id')->toArray();
                $now = now();
                $batchSubmitJawaban = [];

                foreach ($jawabanPayload as $soalId => $jawaban) {
                    if (in_array($soalId, $soalIds)) {
                        $batchSubmitJawaban[] = [
                            'siswa_id'   => $siswa->id,
                            'soal_id'    => $soalId,
                            'ujian_id'   => $id,
                            'jawaban'    => is_scalar($jawaban) ? mb_substr((string) $jawaban, 0, 10000) : '',
                            'created_at' => $now,
                            'updated_at' => $now,
                        ];
                    }
                }

                if (!empty($batchSubmitJawaban)) {
                    JawabanSiswa::upsert(
                        $batchSubmitJawaban,
                        ['siswa_id', 'soal_id'],
                        ['ujian_id', 'jawaban', 'updated_at']
                    );
                }
            }

            // Hitung nilai PG
            $soalPg = $ujian->soals->where('tipe', 'pg');
            $totalBobotPg = $soalPg->sum('bobot');
            $bobotBenar = 0;

            // Pre-fetch jawaban siswa untuk menghindari N+1 query
            $jawabanSiswa = JawabanSiswa::where('siswa_id', $siswa->id)
                ->where('ujian_id', $id)
                ->whereIn('soal_id', $soalPg->pluck('id'))
                ->get()
                ->keyBy('soal_id');

            $correctIds = [];
            $incorrectIds = [];

            foreach ($soalPg as $soal) {
                $jawaban = $jawabanSiswa->get($soal->id);

                if ($jawaban && strtolower(trim($jawaban->jawaban)) === strtolower(trim($soal->jawaban_benar))) {
                    $correctIds[] = $jawaban->id;
                    $bobotBenar += $soal->bobot;
                } elseif ($jawaban) {
                    $incorrectIds[] = $jawaban->id;
                }
            }

            // Bulk update jawaban
            if (!empty($correctIds)) {
                JawabanSiswa::whereIn('id', $correctIds)->update(['is_correct' => true, 'updated_at' => now()]);
            }
            if (!empty($incorrectIds)) {
                JawabanSiswa::whereIn('id', $incorrectIds)->update(['is_correct' => false, 'updated_at' => now()]);
            }

            $nilaiPg = $totalBobotPg > 0 ? round(($bobotBenar / $totalBobotPg) * 100, 2) : 0;

            // Jika tidak ada essay, nilai_akhir = nilai_pg
            // Hanya essay otomatis yang menunggu koreksi sistem;
            // essay manual di buku tidak menahan nilai akhir.
            $hasEssay = $ujian->soals->filter(fn ($soal) => $soal->isEssayOtomatis())->count() > 0;
            $updateData = [
                'nilai_pg'    => $nilaiPg,
                'status'      => 'selesai',
                'finished_at' => now(),
            ];

            if (!$hasEssay) {
                $updateData['nilai_akhir'] = $nilaiPg;
            }

            $hasil->update($updateData);

            // Hapus session device + token sesi aktif
            session()->forget(['ujian_device_' . $id, 'ujian_sesi_' . $id]);
            if ($this->kolomSesiAda()) {
                $hasil->forceFill(['sesi_aktif' => null])->save();
            }

            LogUjian::create([
                'siswa_id'   => $siswa->id,
                'ujian_id'   => $id,
                'event'      => 'submit',
                'detail'     => $request->input('reason', 'Siswa submit manual'),
                'created_at' => now(),
            ]);

            DB::commit();
            return $this->submitResponse($request, true, 'Ujian berhasil dikumpulkan!', $id);
        } catch (\Exception $e) {
            DB::rollBack();
            \Illuminate\Support\Facades\Log::error('Gagal submit ujian', ['error' => $e->getMessage()]);
            return $this->submitResponse($request, false, 'Jawaban gagal dikumpulkan. Periksa koneksi lalu tekan Kumpulkan lagi.');
        }
    }

    private function submitResponse(Request $request, bool $success, string $message, $ujianId = null)
    {
        if ($request->ajax() || $request->wantsJson() || $request->isJson() || $request->header('X-Requested-With') === 'XMLHttpRequest') {
            return response()->json([
                'success'    => $success,
                'message'    => $message,
                'redirect'   => $ujianId ? route('siswa.ujian.hasil', $ujianId) : route('siswa.ujian.index'),
            ]);
        }

        if ($success && $ujianId) {
            return redirect()->route('siswa.ujian.hasil', $ujianId)->with('success', $message);
        }

        return redirect()->route('siswa.ujian.index')->withErrors([$message]);
    }

    /**
     * Halaman bukti selesai ujian siswa (tanpa tampilan nilai)
     */
    public function hasil($id)
    {
        $siswa = Auth::user()->siswa;
        if (!$siswa) {
            return redirect()->route('siswa.ujian.index');
        }

        $ujian = Ujian::select('id', 'judul', 'bab', 'tanggal', 'status')->find($id);
        if (!$ujian) {
            return redirect()->route('siswa.ujian.index');
        }

        $hasil = HasilUjian::where('siswa_id', $siswa->id)
            ->where('ujian_id', $id)
            ->first();

        if (!$hasil) {
            return redirect()->route('siswa.ujian.index');
        }

        return view('siswa.ujian.hasil', compact('ujian', 'hasil'));
    }

    /**
     * AJAX: log event kecurangan
     */
    public function logKecurangan(Request $request)
    {
        if (!$request->ajax() && !$request->wantsJson() && !$request->isJson() && $request->header('X-Requested-With') !== 'XMLHttpRequest') {
            return response()->json(['error' => 'Forbidden'], 403);
        }

        $siswa = Auth::user()->siswa;
        if (!$siswa) {
            return response()->json(['error' => 'Unauthorized'], 401);
        }

        // Validasi ketat (audit butir 39): hanya event yang dikenal
        // dari halaman kerjakan, detail dibatasi.
        $valid = $request->validate([
            'ujian_id' => 'required|integer',
            'event' => 'required|string|in:tab_switch,blur,minimize',
            'detail' => 'nullable|string|max:255',
        ]);
        $ujianId = $valid['ujian_id'];
        $event = $valid['event'];

        // Verifikasi siswa sedang mengerjakan ujian ini
        $hasil = HasilUjian::where('siswa_id', $siswa->id)
            ->where('ujian_id', $ujianId)
            ->where('status', 'mengerjakan')
            ->first();

        if (!$hasil) {
            return response()->json(['error' => 'Tidak ada sesi aktif'], 400);
        }

        if (!$this->sesiSayaAktif($hasil)) {
            return response()->json(['error' => $this->pesanSesiLain()], 409);
        }

        // Dedup: event sama dalam 5 detik dihitung sekali, agar
        // blur+visibilitychange beruntun tidak menggelembungkan hitungan.
        $terakhir = LogUjian::where('siswa_id', $siswa->id)
            ->where('ujian_id', $ujianId)->where('event', $event)
            ->latest('created_at')->first();
        if ($terakhir && $terakhir->created_at
            && $terakhir->created_at->gt(now()->subSeconds(5))) {
            return response()->json(['success' => true, 'switch_count' => (int) $hasil->tab_switch_count, 'duplikat' => true]);
        }

        LogUjian::create([
            'siswa_id'   => $siswa->id,
            'ujian_id'   => $ujianId,
            'event'      => $event,
            'detail'     => $valid['detail'] ?? '',
            'created_at' => now(),
        ]);

        // Update tab_switch_count
        if (in_array($event, ['tab_switch', 'minimize', 'blur'])) {
            $hasil->increment('tab_switch_count');
            $switchCount = $hasil->fresh()->tab_switch_count;
            return response()->json(['success' => true, 'switch_count' => $switchCount]);
        }

        return response()->json(['success' => true]);
    }
}
