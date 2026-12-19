<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use App\Models\Ujian;
use App\Models\Soal;
use App\Models\Kelas;
use App\Models\Siswa;
use App\Models\HasilUjian;
use App\Models\JawabanSiswa;
use App\Models\LogUjian;
use App\Models\Setting;
use App\Models\Nilai;
use App\Models\Bab;
use App\Models\PeriodeAkademik;
use App\Models\NilaiSumatifLingkup;
use App\Support\Audit;
use App\Support\Laporan;

class UjianController extends Controller
{
    use \App\Http\Controllers\Concerns\UjianKepemilikan, \App\Http\Controllers\Concerns\PenilaianUjian;

    public function index(Request $request)
    {
        $query = $this->scopeMilik(Ujian::with('kelasList'))->orderBy('created_at', 'desc');
        $status = $request->input('status');
        $query = $this->filterArsip($query, $status === 'arsip');

        if (in_array($status, ['draft', 'aktif', 'selesai'], true)) {
            $query->where('status', $status);
        }

        $ujians = $query->paginate(20)->withQueryString();
        return view('guru.ujian.index', compact('ujians'));
    }

    public function create()
    {
        $daftar_bab = Bab::orderBy('nama')->pluck('nama');
        return view('guru.ujian.create', compact('daftar_bab'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'judul' => 'required|string|max:255',
            'bab' => 'required|string|max:255',
        ]);

        $babMaster = Bab::resolve($request->bab);
        $ujian = Ujian::create([
            'judul' => $request->judul,
            'bab' => $babMaster?->nama ?? trim($request->bab),
            'bab_id' => $babMaster?->id,
            'guru_id' => auth()->id(),
            'periode_id' => PeriodeAkademik::aktifId(),
            'status' => 'draft',
            'durasi' => 60,
        ]);

        Audit::catat('tambah_ujian', 'ujians', $ujian->id, 'Membuat ujian ' . $ujian->judul);
        return redirect('/app/ujian/' . $ujian->id)->with('success', 'Ujian berhasil dibuat! Silakan tambahkan soal terlebih dahulu, lalu atur Tanggal, Durasi, Token, dan Kelas di Setting Ujian.');
    }

    public function show($id)
    {
        $ujian = Ujian::with(['kelasList', 'soals'])->findOrFail($id);
        $this->assertPemilik($ujian);
        $user = \Illuminate\Support\Facades\Auth::user();
        $allKelas = ($user && $user->isAdmin()) ? Kelas::all() : ($user ? $user->kelasMengajar()->orderBy('nama_kelas')->get() : Kelas::all());
        return view('guru.ujian.show', compact('ujian', 'allKelas'));
    }

    public function update(Request $request, $id)
    {
        $ujian = Ujian::findOrFail($id);
        $this->assertPemilik($ujian);

        if (!$ujian->isDraft()) {
            return back()->withErrors(['Ujian yang sudah aktif/selesai tidak bisa diedit.']);
        }

        $request->validate([
            'judul' => 'required|string|max:255',
            'bab' => 'required|string|max:255',
            'tanggal' => 'required|date',
            'durasi' => 'required|integer|min:5|max:180',
            'kelas_ids' => 'required|array|min:1',
            'kelas_ids.*' => 'exists:kelas,id',
        ]);

        $this->assertKelasAmpuanList($request->kelas_ids);
        $babMaster = Bab::resolve($request->bab);
        $ujian->update([
            'judul' => $request->judul,
            'bab' => $babMaster?->nama ?? trim($request->bab),
            'bab_id' => $babMaster?->id,
            'guru_id' => $ujian->guru_id ?? auth()->id(),
            'tanggal' => $request->tanggal,
            'durasi' => $request->durasi,
        ]);

        $ujian->kelasList()->sync($request->kelas_ids);
        Audit::catat('ubah_ujian', 'ujians', $ujian->id, 'Mengubah ujian ' . $ujian->judul);

        return back()->with('success', 'Ujian berhasil diperbarui!');
    }

    public function destroy($id)
    {
        $ujian = Ujian::findOrFail($id);
        $this->assertPemilik($ujian);

        if (!$ujian->isDraft()) {
            return back()->withErrors(['Hanya ujian draft yang bisa dihapus. Ujian selesai gunakan Arsipkan agar soal, jawaban, dan nilai tetap tersimpan.']);
        }

        $judulUjian = $ujian->judul;
        $ujian->delete();
        Audit::catat('hapus_ujian', 'ujians', $id, 'Menghapus ujian draft ' . $judulUjian);
        return redirect('/app/ujian')->with('success', 'Ujian berhasil dihapus!');
    }

    /** Arsipkan ujian selesai tanpa menghapus soal, jawaban, hasil, atau nilai. */
    public function archive($id)
    {
        $ujian = Ujian::findOrFail($id);
        $this->assertPemilik($ujian);

        if (!$this->kolomArsipAda()) {
            return back()->withErrors(['Database belum diperbarui. Admin perlu menekan Jalankan Pembaruan Database di Pengaturan terlebih dahulu.']);
        }
        if (!$ujian->isSelesai()) {
            return back()->withErrors(['Hanya ujian selesai yang bisa diarsipkan.']);
        }
        if ($ujian->isArchived()) {
            return back()->with('success', 'Ujian ini sudah berada di arsip.');
        }

        $this->klaimBilaTanpaPemilik($ujian);
        $ujian->update(['archived_at' => now()]);
        Audit::catat('arsip_ujian', 'ujians', $ujian->id, 'Mengarsipkan ujian ' . $ujian->judul);

        return redirect('/app/ujian')->with('success', 'Ujian selesai berhasil diarsipkan. Soal, jawaban, hasil, dan nilai tetap tersimpan.');
    }

    public function restoreArchive($id)
    {
        $ujian = Ujian::findOrFail($id);
        $this->assertPemilik($ujian);

        if (!$this->kolomArsipAda()) {
            return back()->withErrors(['Database belum diperbarui. Admin perlu menekan Jalankan Pembaruan Database di Pengaturan terlebih dahulu.']);
        }
        if (!$ujian->isArchived()) {
            return back()->with('success', 'Ujian ini tidak berada di arsip.');
        }

        $this->klaimBilaTanpaPemilik($ujian);
        $ujian->update(['archived_at' => null]);
        Audit::catat('pulihkan_arsip_ujian', 'ujians', $ujian->id, 'Memulihkan ujian ' . $ujian->judul . ' dari arsip');

        return redirect('/app/ujian?status=selesai')->with('success', 'Ujian berhasil dipulihkan dari arsip.');
    }

    // ==================== SOAL ====================

    public function storeSoal(Request $request, $id)
    {
        $ujian = Ujian::findOrFail($id);
        $this->assertPemilik($ujian);

        if (!$ujian->isDraft()) {
            return back()->withErrors(['Tidak bisa menambah soal saat ujian aktif/selesai.']);
        }

        $rules = [
            'tipe' => 'required|in:pg,essay',
            'mode_essay' => 'nullable|in:otomatis,manual',
            'poin_wajib' => 'nullable|string|max:5000',
            'poin_pendukung' => 'nullable|string|max:5000',
            'pertanyaan' => 'required|string',
            'bobot' => 'required|integer|min:1|max:100',
        ];

        if ($request->tipe === 'pg') {
            $rules['opsi_a'] = 'required|string';
            $rules['opsi_b'] = 'required|string';
            $rules['opsi_c'] = 'required|string';
            $rules['opsi_d'] = 'required|string';
            $rules['jawaban_benar'] = 'required|in:a,b,c,d';
        }

        $request->validate($rules);

        $modeEssay = $request->tipe === 'essay' ? ($request->mode_essay ?? 'otomatis') : 'otomatis';
        $kolomModeAda = \Illuminate\Support\Facades\Schema::hasColumn('soals', 'mode_essay');
        if ($modeEssay === 'manual' && !$kolomModeAda) {
            return back()->withErrors(['Database belum diperbarui. Admin perlu menekan Jalankan Pembaruan Database di Pengaturan agar essay manual di buku bisa dipakai.']);
        }
        $kolomRubrikAda = \Illuminate\Support\Facades\Schema::hasColumn('soals', 'poin_wajib');
        if ($request->tipe === 'essay' && $modeEssay === 'otomatis') {
            if (!$kolomRubrikAda) {
                return back()->withErrors(['Database belum diperbarui. Admin perlu menekan Jalankan Pembaruan Database di Pengaturan agar rubrik kunci essay bisa dipakai.']);
            }
            if (\App\Models\Soal::pecahPoin($request->poin_wajib) === []) {
                return back()->withErrors(['Essay otomatis wajib diisi kunci jawaban: tulis poin wajib, satu poin per baris. AI menilai makna poin, bukan kata yang persis sama.'])->withInput();
            }
        }

        $maxUrutan = $ujian->soals()->max('urutan') ?? 0;

        $dataSoal = [
            'ujian_id' => $ujian->id,
            'tipe' => $request->tipe,
            'pertanyaan' => $request->pertanyaan,
            'opsi_a' => $request->opsi_a,
            'opsi_b' => $request->opsi_b,
            'opsi_c' => $request->opsi_c,
            'opsi_d' => $request->opsi_d,
            'jawaban_benar' => $request->jawaban_benar,
            'bobot' => $request->bobot,
            'urutan' => $maxUrutan + 1,
        ];
        if ($kolomModeAda) {
            $dataSoal['mode_essay'] = $modeEssay;
        }
        if ($kolomRubrikAda) {
            $otomatis = $request->tipe === 'essay' && $modeEssay === 'otomatis';
            $dataSoal['poin_wajib'] = $otomatis ? trim((string) $request->poin_wajib) : null;
            $dataSoal['poin_pendukung'] = $otomatis ? (trim((string) $request->poin_pendukung) ?: null) : null;
        }
        Soal::create($dataSoal);

        return back()->with('success', 'Soal berhasil ditambahkan!');
    }

    public function updateSoal(Request $request, $id, $soalId)
    {
        $ujian = Ujian::findOrFail($id);
        $this->assertPemilik($ujian);

        if (!$ujian->isDraft()) {
            return back()->withErrors(['Tidak bisa mengedit soal saat ujian aktif/selesai.']);
        }

        $soal = Soal::where('ujian_id', $id)->findOrFail($soalId);

        $rules = [
            'mode_essay' => 'nullable|in:otomatis,manual',
            'poin_wajib' => 'nullable|string|max:5000',
            'poin_pendukung' => 'nullable|string|max:5000',
            'pertanyaan' => 'required|string',
            'bobot' => 'required|integer|min:1|max:100',
        ];

        if ($soal->tipe === 'pg') {
            $rules['opsi_a'] = 'required|string';
            $rules['opsi_b'] = 'required|string';
            $rules['opsi_c'] = 'required|string';
            $rules['opsi_d'] = 'required|string';
            $rules['jawaban_benar'] = 'required|in:a,b,c,d';
        }

        $request->validate($rules);

        $modeEssay = $soal->tipe === 'essay' ? ($request->mode_essay ?? ($soal->mode_essay ?? 'otomatis')) : 'otomatis';
        $kolomModeAda = \Illuminate\Support\Facades\Schema::hasColumn('soals', 'mode_essay');
        if ($modeEssay === 'manual' && !$kolomModeAda) {
            return back()->withErrors(['Database belum diperbarui. Admin perlu menekan Jalankan Pembaruan Database di Pengaturan agar essay manual di buku bisa dipakai.']);
        }
        $kolomRubrikAda = \Illuminate\Support\Facades\Schema::hasColumn('soals', 'poin_wajib');
        if ($soal->tipe === 'essay' && $modeEssay === 'otomatis') {
            if (!$kolomRubrikAda) {
                return back()->withErrors(['Database belum diperbarui. Admin perlu menekan Jalankan Pembaruan Database di Pengaturan agar rubrik kunci essay bisa dipakai.']);
            }
            if (\App\Models\Soal::pecahPoin($request->poin_wajib) === []) {
                return back()->withErrors(['Essay otomatis wajib diisi kunci jawaban: tulis poin wajib, satu poin per baris. AI menilai makna poin, bukan kata yang persis sama.'])->withInput();
            }
        }

        $updateData = [
            'pertanyaan' => $request->pertanyaan,
            'bobot' => $request->bobot,
        ];
        if ($kolomModeAda) {
            $updateData['mode_essay'] = $modeEssay;
        }
        if ($kolomRubrikAda) {
            $otomatis = $soal->tipe === 'essay' && $modeEssay === 'otomatis';
            $updateData['poin_wajib'] = $otomatis ? trim((string) $request->poin_wajib) : null;
            $updateData['poin_pendukung'] = $otomatis ? (trim((string) $request->poin_pendukung) ?: null) : null;
        }

        if ($soal->tipe === 'pg') {
            $updateData['opsi_a'] = $request->opsi_a;
            $updateData['opsi_b'] = $request->opsi_b;
            $updateData['opsi_c'] = $request->opsi_c;
            $updateData['opsi_d'] = $request->opsi_d;
            $updateData['jawaban_benar'] = $request->jawaban_benar;
        }

        $soal->update($updateData);

        return back()->with('success', 'Soal berhasil diperbarui!');
    }

    public function destroySoal($id, $soalId)
    {
        $ujian = Ujian::findOrFail($id);
        $this->assertPemilik($ujian);

        if (!$ujian->isDraft()) {
            return back()->withErrors(['Tidak bisa menghapus soal saat ujian aktif/selesai.']);
        }

        Soal::where('ujian_id', $id)->findOrFail($soalId)->delete();
        return back()->with('success', 'Soal berhasil dihapus!');
    }

    // ==================== STATUS ====================

    public function activate($id)
    {
        $ujian = Ujian::findOrFail($id);
        $this->assertPemilik($ujian);
        $this->klaimBilaTanpaPemilik($ujian);

        if (!$ujian->isDraft()) {
            return back()->withErrors(['Ujian sudah aktif atau selesai.']);
        }

        if ($ujian->soals()->count() === 0) {
            return back()->withErrors(['Tambahkan minimal 1 soal sebelum mengaktifkan ujian.']);
        }

        if ($ujian->kelasList()->count() === 0) {
            return back()->withErrors(['Pilih minimal 1 kelas target di Setting Ujian sebelum mengaktifkan ujian.']);
        }

        if (!$ujian->token) {
            $ujian->generateToken();
        } elseif (!$ujian->token_expired_at || now()->gt($ujian->token_expired_at)) {
            // Token lama yang belum/kedaluwarsa diberi masa berlaku baru
            // saat ujian diaktifkan (audit butir 15).
            $ujian->update(['token_expired_at' => $ujian->tokenKedaluwarsaBaru()]);
        }

        $ujian->update(['status' => 'aktif']);
        Audit::catat('aktifkan_ujian', 'ujians', $ujian->id, 'Mengaktifkan ujian ' . $ujian->judul);

        return back()->with('success', 'Ujian berhasil diaktifkan! Token: ' . $ujian->token);
    }

    public function saveSetting(Request $request, $id)
    {
        $ujian = Ujian::findOrFail($id);
        $this->assertPemilik($ujian);
        $this->klaimBilaTanpaPemilik($ujian);

        if ($ujian->isArchived()) {
            return back()->withErrors(['Ujian yang diarsipkan tidak bisa diubah. Pulihkan dari arsip terlebih dahulu.']);
        }

        $request->validate([
            'tanggal' => 'nullable|date',
            'durasi' => 'required|integer|min:5|max:180',
            'kelas_ids' => 'nullable|array',
            'kelas_ids.*' => 'exists:kelas,id',
            'token_option' => 'required|in:keep,random,custom',
            'custom_token' => 'nullable|string|size:6',
            'status' => 'required|in:draft,aktif,selesai',
        ]);

        // Status hanya boleh maju melalui alur resmi. Setting tidak boleh
        // mengembalikan ujian aktif/selesai ke draft (celah hapus permanen),
        // melompat draft ke selesai, atau mengakhiri ujian aktif tanpa
        // auto-submit melalui tombol Akhiri.
        $transisiDiizinkan = [
            'draft' => ['draft', 'aktif'],
            'aktif' => ['aktif'],
            'selesai' => ['selesai'],
        ];
        if (!in_array($request->status, $transisiDiizinkan[$ujian->status] ?? [$ujian->status], true)) {
            $pesan = $ujian->isAktif() && $request->status === 'selesai'
                ? 'Gunakan tombol Akhiri Ujian agar siswa yang masih mengerjakan otomatis dikumpulkan.'
                : 'Status ujian tidak bisa dimundurkan. Ujian selesai gunakan Arsipkan, bukan dikembalikan ke draft.';
            return back()->withErrors([$pesan])->withInput();
        }

        $kelasIds = array_map('intval', $request->input('kelas_ids', []));
        $this->assertKelasAmpuanList($kelasIds);

        // Audit butir 25: pengaturan ujian yang sudah aktif/selesai
        // terkunci. Tanggal, durasi, kelas, dan token tidak boleh diubah
        // retroaktif; menyimpan nilai yang sama persis tetap boleh.
        if (!$ujian->isDraft()) {
            $kelasSekarang = $ujian->kelasList()->pluck('kelas.id')
                ->map(fn ($i) => (int) $i)->sort()->values()->all();
            $kelasBaru = collect($kelasIds)->sort()->values()->all();
            $tanggalSekarang = $ujian->tanggal
                ? \Illuminate\Support\Carbon::parse($ujian->tanggal)->format('Y-m-d') : null;
            $berubah = (int) $request->durasi !== (int) $ujian->durasi
                || ($request->tanggal ?: null) !== $tanggalSekarang
                || $kelasBaru !== $kelasSekarang
                || $request->token_option !== 'keep';
            if ($berubah) {
                return back()->withErrors([
                    'Pengaturan ujian yang sudah ' . $ujian->status . ' terkunci: tanggal, durasi, kelas, dan token tidak bisa diubah agar siswa yang sudah/sedang mengerjakan tidak terpengaruh.',
                ])->withInput();
            }
            return back()->with('success', 'Setting ujian tidak berubah (terkunci karena ujian sudah ' . $ujian->status . ').');
        }

        if ($request->status === 'aktif') {
            if ($ujian->soals()->count() === 0) {
                return back()->withErrors(['Tambahkan minimal 1 soal sebelum mengaktifkan ujian.']);
            }
            if (empty($kelasIds)) {
                return back()->withErrors(['Pilih minimal 1 kelas target yang diaktifkan untuk ujian ini.']);
            }
        }

        $updateData = [
            'tanggal' => $request->tanggal,
            'durasi' => $request->durasi,
            'status' => $request->status,
        ];

        // Token (audit butir 15): custom wajib diisi dan cukup kuat,
        // token baru/aktivasi selalu diberi kedaluwarsa.
        if ($request->token_option === 'random') {
            $updateData['token'] = Ujian::tokenAcak();
        } elseif ($request->token_option === 'custom') {
            if (!$request->filled('custom_token')) {
                return back()->withErrors(['Isi token custom 6 karakter, atau pilih token acak.'])->withInput();
            }
            $custom = strtoupper(trim($request->custom_token));
            if (!Ujian::tokenCustomKuat($custom)) {
                return back()->withErrors([
                    'Token custom terlalu lemah. Gunakan 6 karakter campuran huruf dan angka yang tidak berurutan dan tidak mudah ditebak, contoh: K7M2PX. Atau pilih token acak.',
                ])->withInput();
            }
            $updateData['token'] = $custom;
        } elseif (!$ujian->token) {
            $updateData['token'] = Ujian::tokenAcak();
        }
        $tokenBaru = isset($updateData['token']) && $updateData['token'] !== $ujian->token;
        if ($tokenBaru || $request->status === 'aktif'
            || !$ujian->token_expired_at || now()->gt($ujian->token_expired_at)) {
            $salinan = clone $ujian;
            $salinan->tanggal = $request->tanggal;
            $updateData['token_expired_at'] = $salinan->tokenKedaluwarsaBaru();
        }

        if (!$ujian->guru_id) {
            $updateData['guru_id'] = auth()->id();
        }
        $ujian->update($updateData);
        $ujian->kelasList()->sync($kelasIds);

        return back()->with('success', 'Setting Ujian berhasil diperbarui!');
    }

    public function finish($id)
    {
        $ujianAwal = Ujian::findOrFail($id);
        $this->assertPemilik($ujianAwal);
        $this->klaimBilaTanpaPemilik($ujianAwal);

        if (!$ujianAwal->isAktif()) {
            return back()->withErrors(['Hanya ujian aktif yang bisa diakhiri.']);
        }

        // Audit butir 11: Akhiri dan submit siswa dikunci transaksi yang
        // sama. Urutan kunci selalu baris ujian lalu baris hasil (sama
        // seperti submit/autosave) agar tidak deadlock dan nilai PG tidak
        // saling menimpa: siapa yang mengunci lebih dulu yang menang,
        // pihak lain membaca status terbaru setelah kunci lepas.
        try {
            $jumlahAutoSubmit = DB::transaction(function () use ($id) {
                $ujian = Ujian::whereKey($id)->lockForUpdate()->firstOrFail();
                if (!$ujian->isAktif()) {
                    return -1;
                }

                $hasilMengerjakan = HasilUjian::where('ujian_id', $id)
                    ->where('status', 'mengerjakan')
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get();

                if ($hasilMengerjakan->isNotEmpty()) {
                    $soalPg = $ujian->soals()->where('tipe', 'pg')->get();
                    $totalBobotPg = $soalPg->sum('bobot');
                    $hasEssay = $ujian->soalEssayOtomatis()->exists();
                    $jawabanMap = [];
                    foreach (JawabanSiswa::where('ujian_id', $id)
                        ->whereIn('siswa_id', $hasilMengerjakan->pluck('siswa_id'))
                        ->get() as $j) {
                        $jawabanMap[$j->siswa_id . '_' . $j->soal_id] = $j;
                    }

                    $correctIds = [];
                    $incorrectIds = [];
                    $now = now();
                    foreach ($hasilMengerjakan as $hasil) {
                        $pgData = $this->hitungNilaiPg($ujian, $hasil, $soalPg, $totalBobotPg, $hasEssay, $jawabanMap, $correctIds, $incorrectIds);
                        // Hanya baris yang masih mengerjakan yang diubah.
                        HasilUjian::whereKey($hasil->id)
                            ->where('status', 'mengerjakan')
                            ->update([
                                'nilai_pg' => $pgData['nilai_pg'],
                                'nilai_akhir' => $pgData['nilai_akhir'] ?? $hasil->nilai_akhir,
                                'status' => 'selesai',
                                'finished_at' => $now,
                                'updated_at' => $now,
                            ]);
                    }
                    if (!empty($correctIds)) {
                        JawabanSiswa::whereIn('id', $correctIds)->update(['is_correct' => true]);
                    }
                    if (!empty($incorrectIds)) {
                        JawabanSiswa::whereIn('id', $incorrectIds)->update(['is_correct' => false]);
                    }
                }

                $ujian->update(['status' => 'selesai']);
                return $hasilMengerjakan->count();
            });
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('Gagal mengakhiri ujian: ' . $e->getMessage());
            return back()->withErrors(['Ujian belum berhasil diakhiri. Silakan coba lagi.']);
        }

        if ($jumlahAutoSubmit < 0) {
            return back()->withErrors(['Hanya ujian aktif yang bisa diakhiri.']);
        }

        Audit::catat('akhiri_ujian', 'ujians', $id, "Mengakhiri ujian, $jumlahAutoSubmit siswa auto-submit");
            return back()->with('success', 'Ujian berhasil diakhiri! ' . $jumlahAutoSubmit . ' siswa di-auto-submit.');
    }

    // ==================== MONITORING ====================

    public function monitoring($id)
    {
        $ujian = Ujian::with('kelasList')->findOrFail($id);
        $this->assertPemilik($ujian);

        $hasilUjians = HasilUjian::where('ujian_id', $id)
            ->with(['siswa.user', 'siswa.kelas'])
            ->paginate(25)
            ->withQueryString();

        $totalSoal = $ujian->soals()->count();

        // Hitung progress per siswa dengan 1 query
        $siswaIds = $hasilUjians->pluck('siswa_id')->toArray();
        $jawabanCounts = JawabanSiswa::where('ujian_id', $id)
            ->whereIn('siswa_id', $siswaIds)
            ->whereNotNull('jawaban')
            ->where('jawaban', '!=', '')
            ->selectRaw('siswa_id, count(*) as count')
            ->groupBy('siswa_id')
            ->pluck('count', 'siswa_id');

        foreach ($hasilUjians as $hasil) {
            $hasil->jawaban_count = $jawabanCounts[$hasil->siswa_id] ?? 0;
        }

        $logs = LogUjian::where('ujian_id', $id)
            ->with(['siswa.user'])
            ->orderBy('created_at', 'desc')
            ->limit(50)
            ->get();

        return view('guru.ujian.monitoring', compact('ujian', 'hasilUjians', 'totalSoal', 'logs'));
    }

    // ==================== KOREKSI ====================

    public function koreksiEssay(Request $request, $id)
    {
        $ujian = Ujian::with('soals')->findOrFail($id);
        $this->assertPemilik($ujian);
        $kelas_id = $request->kelas_id;

        if ($ujian->isArchived()) {
            return redirect()->route('guru.hasil.show', $ujian->id)
                ->withErrors(['Ujian ini sudah diarsipkan. Pulihkan dari arsip untuk melanjutkan koreksi essay.']);
        }

        if (!$ujian->isSelesai()) {
            return back()->withErrors(['Akhiri ujian terlebih dahulu sebelum koreksi.']);
        }

        $soalEssay = $ujian->soalEssayOtomatis()->get();
        $soalEssayManual = $ujian->soalEssayManual()->get();

        $kelasList = $ujian->kelasList->count() > 0 ? $ujian->kelasList : auth()->user()->kelasMengajar()->orderBy('nama_kelas', 'asc')->get();

        // Hitung statistik ringkas per kelas (total peserta & yang belum dinilai) untuk badge navigasi tab
        $statsPerKelas = HasilUjian::where('ujian_id', $id)
            ->join('siswas', 'hasil_ujians.siswa_id', '=', 'siswas.id')
            ->selectRaw('siswas.kelas_id, count(*) as total, sum(case when hasil_ujians.status != "dinilai" then 1 else 0 end) as belum_dinilai')
            ->groupBy('siswas.kelas_id')
            ->get()
            ->keyBy('kelas_id');

        $hasilUjians = collect();
        $jawabanEssay = collect();
        $selectedKelas = null;

        // Hanya load data siswa jika filter kelas dipilih untuk mencegah memory bloat & browser freezing
        if ($kelas_id) {
            $selectedKelas = Kelas::find($kelas_id);

            $hasilUjians = HasilUjian::where('ujian_id', $id)
                ->whereHas('siswa', function($q) use ($kelas_id) {
                    $q->where('kelas_id', $kelas_id);
                })
                ->with(['siswa.user', 'siswa.kelas'])
                ->orderByRaw("CASE WHEN status = 'dinilai' THEN 1 ELSE 0 END ASC")
                ->orderBy('created_at', 'desc')
                ->get();

            $siswaIds = $hasilUjians->pluck('siswa_id')->toArray();

            // Get essay answers for displayed students only with aiKoreksi eager loaded to prevent N+1 query
            $jawabanEssay = JawabanSiswa::with('aiKoreksi')
                ->where('ujian_id', $id)
                ->whereIn('siswa_id', $siswaIds)
                ->whereIn('soal_id', $soalEssay->pluck('id'))
                ->get()
                ->groupBy('siswa_id');
        }

        $kkmSetting = Setting::where('key', 'kkm_nilai')->first();
        $kkm = $kkmSetting ? $kkmSetting->value : 75;

        return view('guru.ujian.koreksi', compact('ujian', 'soalEssay', 'soalEssayManual', 'hasilUjians', 'jawabanEssay', 'kkm', 'kelasList', 'kelas_id', 'statsPerKelas', 'selectedKelas'));
    }

    public function storeKoreksi(Request $request, $id)
    {
        $ujian = Ujian::findOrFail($id);
        $this->assertPemilik($ujian);

        if (!$ujian->isSelesai()) {
            return back()->withErrors(['Ujian belum selesai.']);
        }
        if ($ujian->isArchived()) {
            return back()->withErrors(['Ujian ini sudah diarsipkan. Pulihkan dari arsip untuk melanjutkan koreksi essay.']);
        }
        if ($ujian->soalEssayOtomatis()->count() === 0) {
            return back()->withErrors(['Essay ujian ini dikerjakan manual di buku siswa, jadi koreksi essay di sistem tidak aktif.']);
        }

        $request->validate([
            'nilai_essay' => 'required|array',
            'nilai_essay.*' => 'required|numeric|min:0|max:100',
            'kelas_id' => 'nullable|integer',
        ]);

        $totalBobot = $ujian->totalBobotSistem();
        $bobotPg = $ujian->soalPg()->sum('bobot');
        $bobotEssay = $ujian->soalEssayOtomatis()->sum('bobot');

        $siswaIds = array_keys($request->nilai_essay);
        $hasilMap = HasilUjian::where('ujian_id', $id)
            ->whereIn('siswa_id', $siswaIds)
            ->get()
            ->keyBy('siswa_id');

        DB::beginTransaction();
        try {
            foreach ($request->nilai_essay as $siswa_id => $nilaiEssay) {
                $hasil = $hasilMap->get($siswa_id);

                if ($hasil) {
                    // nilai_akhir = weighted average
                    $nilaiAkhir = 0;
                    if ($totalBobot > 0) {
                        $nilaiAkhir = (($hasil->nilai_pg * $bobotPg) + ($nilaiEssay * $bobotEssay)) / $totalBobot;
                    }

                    $hasil->update([
                        'nilai_essay' => $nilaiEssay,
                        'nilai_akhir' => round($nilaiAkhir, 2),
                        'status' => 'dinilai',
                    ]);
                }
            }

            DB::commit();
            Audit::catat('koreksi_essay_manual', 'ujians', $ujian->id,
                'Koreksi essay manual ' . count($request->nilai_essay) . ' siswa');
            $redirectUrl = route('guru.ujian.koreksi', $ujian->id);
            if ($request->filled('kelas_id')) {
                $redirectUrl .= '?kelas_id=' . $request->kelas_id;
            }
            return redirect($redirectUrl)->with('success', 'Nilai essay untuk kelas ini berhasil disimpan!');
        } catch (\Exception $e) {
            DB::rollBack();
            \Illuminate\Support\Facades\Log::error('Gagal koreksi essay manual', ['error' => $e->getMessage()]);
            return back()->withErrors(['Nilai essay gagal disimpan. Coba lagi; bila tetap gagal hubungi admin.']);
        }
    }

}
