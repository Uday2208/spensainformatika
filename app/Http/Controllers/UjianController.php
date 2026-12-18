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
    protected function kelasIdsGuru(): array
    {
        return auth()->user()->kelasMengajar()->pluck('kelas.id')->map(fn ($i) => (int) $i)->all();
    }

    /** Ujian milik guru login; ujian lama tanpa pemilik hanya untuk guru kelas targetnya. */
    protected function assertPemilik(Ujian $ujian): void
    {
        if ($ujian->guru_id) {
            if ((int) $ujian->guru_id !== (int) auth()->id()) {
                abort(403, 'Ujian ini milik guru lain.');
            }
            return;
        }
        $kelasTarget = $ujian->kelasList()->pluck('kelas.id')->map(fn ($i) => (int) $i)->all();
        if (!empty($kelasTarget) && empty(array_intersect($kelasTarget, $this->kelasIdsGuru()))) {
            abort(403, 'Ujian ini bukan untuk kelas ampuan Anda.');
        }
    }

    /**
     * Ujian lama tanpa pemilik (audit butir 21): guru kelas target yang
     * pertama mengubah/mengaktifkan/mengakhiri menjadi pemiliknya,
     * sesudah itu guru lain tidak bisa lagi menimpanya. Tercatat audit.
     */
    protected function klaimBilaTanpaPemilik(Ujian $ujian): void
    {
        if (!$ujian->guru_id) {
            $ujian->update(['guru_id' => auth()->id()]);
            Audit::catat('klaim_ujian_tanpa_pemilik', 'ujians', $ujian->id,
                'Ujian lama tanpa pemilik kini milik guru ini');
        }
    }

    protected function scopeMilik($query)
    {
        $kelasIds = $this->kelasIdsGuru();
        return $query->where(function ($q) use ($kelasIds) {
            $q->where('guru_id', auth()->id())
              ->orWhere(function ($q2) use ($kelasIds) {
                  $q2->whereNull('guru_id')->where(function ($q3) use ($kelasIds) {
                      $q3->whereDoesntHave('kelasList')
                         ->orWhereHas('kelasList', fn ($qk) => $qk->whereIn('kelas.id', $kelasIds));
                  });
              });
        });
    }

    protected function kolomArsipAda(): bool
    {
        return Schema::hasTable('ujians') && Schema::hasColumn('ujians', 'archived_at');
    }

    /** Sembunyikan arsip secara bawaan; filter arsip hanya menampilkan arsip. */
    protected function filterArsip($query, bool $arsip)
    {
        if (!$this->kolomArsipAda()) {
            return $arsip ? $query->whereRaw('1 = 0') : $query;
        }

        return $arsip
            ? $query->whereNotNull('ujians.archived_at')
            : $query->whereNull('ujians.archived_at');
    }

    protected function assertKelasAmpuanList(array $kelasIds): void
    {
        foreach ($kelasIds as $kid) {
            if (!in_array((int) $kid, $this->kelasIdsGuru(), true)) {
                abort(403, 'Ada kelas di luar kelas ampuan Anda.');
            }
        }
    }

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

    /**
     * Dampak finalisasi (audit butir 12): nilai lama yang akan ditimpa
     * (ulangan manual di nilais / sumatif lingkup yang berbeda) dan
     * siswa kelas target yang belum mengerjakan.
     */
    protected function peringatanFinalisasi(Ujian $ujian, $hasilUjians): array
    {
        $periodeId = $ujian->periode_id ?? PeriodeAkademik::aktifId();
        $babId = $ujian->bab_id ?? Bab::resolve($ujian->bab)?->id;
        // Calon nilai yang akan ditulis: sudah dinilai, atau selesai PG
        // yang akan menjadi dinilai pada finalisasi ini.
        $calon = $hasilUjians->whereIn('status', ['dinilai', 'selesai'])
            ->mapWithKeys(fn ($h) => [(int) $h->siswa_id => (float) ($h->nilai_akhir ?? $h->nilai_pg ?? 0)]);
        $namaSiswa = Siswa::with('user')->whereIn('id', $calon->keys())->get()
            ->mapWithKeys(fn ($s) => [(int) $s->id => $s->user->name ?? ('Siswa #' . $s->id)]);

        $timpa = [];
        if ($calon->isNotEmpty()) {
            foreach (Nilai::whereIn('siswa_id', $calon->keys())
                ->where('bab', $ujian->bab)->where('periode_id', $periodeId)
                ->whereNotNull('ulangan')->get() as $lama) {
                if (abs((float) $lama->ulangan - $calon[(int) $lama->siswa_id]) > 0.001) {
                    $timpa[(int) $lama->siswa_id] = $namaSiswa[(int) $lama->siswa_id] ?? ('Siswa #' . $lama->siswa_id);
                }
            }
            if ($babId && Schema::hasTable('nilai_sumatif_lingkups')) {
                foreach (NilaiSumatifLingkup::whereIn('siswa_id', $calon->keys())
                    ->where('bab_id', $babId)->where('periode_id', $periodeId)->get() as $lama) {
                    if (abs((float) $lama->nilai - $calon[(int) $lama->siswa_id]) > 0.001) {
                        $timpa[(int) $lama->siswa_id] = $namaSiswa[(int) $lama->siswa_id] ?? ('Siswa #' . $lama->siswa_id);
                    }
                }
            }
        }

        $belum = [];
        $kelasTarget = $ujian->kelasList()->pluck('kelas.id')->all();
        if (!empty($kelasTarget)) {
            $sudah = $hasilUjians->whereIn('status', ['selesai', 'dinilai'])
                ->pluck('siswa_id')->map(fn ($i) => (int) $i)->all();
            $belum = Siswa::with('user')->whereIn('kelas_id', $kelasTarget)
                ->whereNotIn('id', $sudah ?: [0])->get()
                ->map(fn ($s) => $s->user->name ?? ('Siswa #' . $s->id))->values()->all();
        }

        return [
            'ujian_id' => $ujian->id,
            'jumlah_timpa' => count($timpa),
            'nama_timpa' => array_slice(array_values($timpa), 0, 20),
            'jumlah_belum' => count($belum),
            'nama_belum' => array_slice($belum, 0, 20),
        ];
    }

    public function finalisasi(Request $request, $id)
    {
        $ujian = Ujian::findOrFail($id);
        $this->assertPemilik($ujian);

        if (!$ujian->isSelesai()) {
            return back()->withErrors(['Ujian belum selesai.']);
        }
        if ($ujian->isArchived()) {
            return back()->withErrors(['Ujian ini sudah diarsipkan. Pulihkan dari arsip untuk finalisasi nilai.']);
        }

        $hasilUjians = HasilUjian::where('ujian_id', $id)->get();
        $hasEssay = $ujian->soalEssayOtomatis()->count() > 0;

        // Jika ada essay, pastikan sudah dikoreksi
        if ($hasEssay) {
            $belumDinilai = $hasilUjians->where('status', 'selesai')->count();
            if ($belumDinilai > 0) {
                return back()->withErrors(["Masih ada $belumDinilai siswa yang belum dikoreksi essay-nya."]);
            }
        }

        // Audit butir 12: jangan timpa nilai manual/ujian lain dan jangan
        // lewati siswa belum mengerjakan diam-diam. Finalisasi pertama
        // yang berdampak menampilkan peringatan berisi jumlah + nama;
        // guru menekan tombol konfirmasi untuk melanjutkan.
        if (!$request->boolean('konfirmasi_finalisasi')) {
            $peringatan = $this->peringatanFinalisasi($ujian, $hasilUjians);
            if ($peringatan['jumlah_timpa'] > 0 || $peringatan['jumlah_belum'] > 0) {
                return back()->with('peringatan_finalisasi', $peringatan);
            }
        }

        if (!$hasEssay) {
            // Jika hanya PG, set status ke dinilai dan nilai_akhir = nilai_pg
            foreach ($hasilUjians->where('status', 'selesai') as $h) {
                $h->update([
                    'status'      => 'dinilai',
                    'nilai_akhir' => $h->nilai_pg,
                ]);
            }
        }

        // Simpan nilai_akhir ke tabel nilais (kolom ulangan) – Batch upsert agar efisien dan bebas N+1 query
        DB::beginTransaction();
        try {
            $hasilList = HasilUjian::where('ujian_id', $id)
                ->where('status', 'dinilai')
                ->get();

            $now = now();
            $upsertData = [];

            foreach ($hasilList as $hasil) {
                $upsertData[] = [
                    'siswa_id'   => $hasil->siswa_id,
                    'bab'        => $ujian->bab,
                    'bab_id'     => $ujian->bab_id ?? Bab::resolve($ujian->bab)?->id,
                    'periode_id' => $ujian->periode_id ?? PeriodeAkademik::aktifId(),
                    'ulangan'    => $hasil->nilai_akhir,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }

            if (!empty($upsertData)) {
                Nilai::upsert(
                    $upsertData,
                    ['siswa_id', 'bab', 'periode_id'],
                    ['bab_id', 'ulangan', 'updated_at']
                );
            }

            // Struktur Daftar Nilai baru: ujian lingkup materi masuk
            // Sumatif Lingkup Materi (bila tabelnya sudah dimigrasi).
            $babId = $ujian->bab_id ?? Bab::resolve($ujian->bab)?->id;
            if ($babId && Schema::hasTable('nilai_sumatif_lingkups')) {
                $sumatifData = [];
                foreach ($hasilList as $hasil) {
                    $sumatifData[] = [
                        'siswa_id' => $hasil->siswa_id,
                        'bab_id' => $babId,
                        'periode_id' => $ujian->periode_id ?? PeriodeAkademik::aktifId(),
                        'guru_id' => auth()->id(),
                        'nilai' => $hasil->nilai_akhir,
                        'sumber' => 'ujian',
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }
                if (!empty($sumatifData)) {
                    NilaiSumatifLingkup::upsert(
                        $sumatifData,
                        ['siswa_id', 'bab_id', 'periode_id'],
                        ['guru_id', 'nilai', 'sumber', 'updated_at']
                    );
                }
            }

            $savedCount = count($upsertData);

            DB::commit();
            Audit::catat('finalisasi_ujian', 'ujian', $ujian->id,
                "Finalisasi ujian {$ujian->id}: $savedCount nilai ke sumatif lingkup materi");
            return back()->with('success', "Nilai ujian telah difinalisasi! $savedCount nilai berhasil disimpan ke Sumatif Lingkup Materi di Daftar Nilai.");
        } catch (\Exception $e) {
            DB::rollBack();
            \Illuminate\Support\Facades\Log::error('Gagal finalisasi ujian', ['error' => $e->getMessage()]);
            return back()->withErrors(['Finalisasi gagal dan tidak ada nilai yang diubah. Coba lagi; bila tetap gagal hubungi admin.']);
        }
    }


    // ==================== HELPER ====================

    private function hitungNilaiPg(Ujian $ujian, HasilUjian $hasil, $soalPg = null, $totalBobotPg = null, $hasEssay = null, $jawabanMap = null, &$correctIds = null, &$incorrectIds = null)
    {
        $soalPg = $soalPg ?? $ujian->soals()->where('tipe', 'pg')->get();
        $totalBobotPg = $totalBobotPg ?? $soalPg->sum('bobot');

        if ($totalBobotPg == 0) {
            return ['nilai_pg' => 0];
        }

        $bobotBenar = 0;
        foreach ($soalPg as $soal) {
            if ($jawabanMap !== null) {
                $jawaban = $jawabanMap[$hasil->siswa_id . '_' . $soal->id] ?? null;
            } else {
                $jawaban = JawabanSiswa::where('siswa_id', $hasil->siswa_id)
                    ->where('soal_id', $soal->id)
                    ->first();
            }

            if ($jawaban && strtolower(trim($jawaban->jawaban)) === strtolower(trim($soal->jawaban_benar))) {
                if ($correctIds !== null) {
                    $correctIds[] = $jawaban->id;
                } else {
                    $jawaban->update(['is_correct' => true]);
                }
                $bobotBenar += $soal->bobot;
            } else if ($jawaban) {
                if ($incorrectIds !== null) {
                    $incorrectIds[] = $jawaban->id;
                } else {
                    $jawaban->update(['is_correct' => false]);
                }
            }
        }

        $nilaiPg = ($bobotBenar / $totalBobotPg) * 100;
        
        // Jika tidak ada essay, nilai_akhir = nilai_pg
        $hasEssay = $hasEssay ?? ($ujian->soalEssayOtomatis()->count() > 0);
        $updateData = ['nilai_pg' => round($nilaiPg, 2)];
        
        if (!$hasEssay) {
            $updateData['nilai_akhir'] = round($nilaiPg, 2);
        }

        return $updateData;
    }

    // ==================== HASIL & KOREKSI UJIAN ====================

    public function indexHasil(Request $request)
    {
        $query = $this->scopeMilik(Ujian::with('kelasList'))
            ->withCount([
                'soals', 
                'hasilUjians',
                'hasilUjians as selesai_count' => function ($q) {
                    $q->whereIn('status', ['selesai', 'dinilai']);
                },
                'hasilUjians as perlu_koreksi_count' => function ($q) {
                    $q->where('status', 'selesai');
                },
                'soals as soal_essay_count' => function ($q) {
                    $q->where('tipe', 'essay');
                    if (\Illuminate\Support\Facades\Schema::hasColumn('soals', 'mode_essay')) {
                        $q->where(function ($w) {
                            $w->where('mode_essay', 'otomatis')->orWhereNull('mode_essay');
                        });
                    }
                }
            ])
            ->where('status', 'selesai')
            ->orderBy('created_at', 'desc');

        // Menu Hasil & Koreksi khusus ujian selesai. Arsip disembunyikan
        // secara bawaan dan hanya tampil melalui filter arsip.
        $query = $this->filterArsip($query, $request->boolean('arsip'));

        $ujians = $query->paginate(15)->withQueryString();

        foreach ($ujians as $ujian) {
            $ujian->perlu_koreksi = ($ujian->soal_essay_count > 0 && $ujian->perlu_koreksi_count > 0);
        }

        return view('guru.ujian.hasil-index', compact('ujians'));
    }

    public function showHasil(Request $request, $id)
    {
        $ujian = Ujian::with(['kelasList', 'soals'])->findOrFail($id);
        $this->assertPemilik($ujian);
        $selectedKelas = $request->input('kelas_id', '');

        // Ambil daftar kelas yang ditargetkan oleh ujian ini (jika ada target khusus), atau semua kelas
        $kelasList = $ujian->kelasList->count() > 0
            ? $ujian->kelasList
            : auth()->user()->kelasMengajar()->orderBy('nama_kelas', 'asc')->get();

        // Hitung statistik ringkas per kelas (total peserta & yang belum dinilai) untuk badge navigasi tab
        $statsPerKelas = HasilUjian::where('ujian_id', $id)
            ->join('siswas', 'hasil_ujians.siswa_id', '=', 'siswas.id')
            ->selectRaw('siswas.kelas_id, count(*) as total, sum(case when hasil_ujians.status != "dinilai" then 1 else 0 end) as belum_dinilai, avg(hasil_ujians.nilai_akhir) as rata_rata')
            ->groupBy('siswas.kelas_id')
            ->get()
            ->keyBy('kelas_id');

        $hasilUjians = collect();
        $selectedKelasObj = null;
        $stats = null;

        $kkmSetting = Setting::where('key', 'kkm_nilai')->first();
        $kkm = $kkmSetting ? (float)$kkmSetting->value : 75;
        $hasEssay = $ujian->soalEssayOtomatis()->count() > 0;

        // Hanya load data detail siswa dan KPI jika kelas_id dipilih
        if ($selectedKelas) {
            $selectedKelasObj = Kelas::find($selectedKelas);

            $hasilUjians = HasilUjian::where('ujian_id', $id)
                ->whereHas('siswa', function ($q) use ($selectedKelas) {
                    $q->where('kelas_id', $selectedKelas);
                })
                ->with(['siswa.user', 'siswa.kelas'])
                ->orderByRaw("CASE WHEN status = 'dinilai' THEN 1 ELSE 0 END ASC")
                ->orderBy('created_at', 'desc')
                ->get();

            // Hitung statistik analisis hasil ujian khusus untuk kelas yang dipilih
            $totalPeserta = $hasilUjians->count();
            $rataKelas = $totalPeserta > 0 ? round($hasilUjians->avg('nilai_akhir'), 1) : 0;
            $nilaiTertinggi = $totalPeserta > 0 ? round($hasilUjians->max('nilai_akhir'), 1) : 0;
            $nilaiTerendah = $totalPeserta > 0 ? round($hasilUjians->min('nilai_akhir'), 1) : 0;
            $tuntasCount = $hasilUjians->where('nilai_akhir', '>=', $kkm)->count();
            $belumTuntasCount = $hasilUjians->where('nilai_akhir', '<', $kkm)->count();
            $persenTuntas = $totalPeserta > 0 ? round(($tuntasCount / $totalPeserta) * 100, 1) : 0;

            $stats = [
                'total_peserta' => $totalPeserta,
                'rata_kelas' => $rataKelas,
                'nilai_tertinggi' => $nilaiTertinggi,
                'nilai_terendah' => $nilaiTerendah,
                'tuntas_count' => $tuntasCount,
                'belum_tuntas_count' => $belumTuntasCount,
                'persen_tuntas' => $persenTuntas,
            ];
        }

        $cetak = $request->boolean('cetak');
        $periodeLabel = $ujian->periode_id ? Laporan::labelPeriode((int) $ujian->periode_id) : Laporan::labelPeriode(PeriodeAkademik::aktifId());
        $hasEssayManual = $ujian->soalEssayManual()->count() > 0;
        return view('guru.ujian.hasil-show', compact('ujian', 'hasilUjians', 'kelasList', 'selectedKelas', 'selectedKelasObj', 'kkm', 'hasEssay', 'hasEssayManual', 'stats', 'statsPerKelas', 'cetak', 'periodeLabel'));
    }

    /** Export CSV hasil ujian, termasuk siswa target yang belum mengerjakan. */
    public function exportHasil(Request $request, $id)
    {
        \App\Support\Audit::catat('export_hasil_ujian', 'ujians', $id, 'Export hasil ujian');
        $ujian = Ujian::with('kelasList')->findOrFail($id);
        $this->assertPemilik($ujian);
        $selectedKelas = $request->input('kelas_id');
        if ($selectedKelas) {
            $this->assertKelasAmpuanList([(int) $selectedKelas]);
        }

        $kelasTargetIds = $selectedKelas
            ? [(int) $selectedKelas]
            : ($ujian->kelasList->count() > 0
                ? $ujian->kelasList->pluck('id')->map(fn ($i) => (int) $i)->all()
                : $this->kelasIdsGuru());

        $siswas = Siswa::whereIn('kelas_id', $kelasTargetIds)
            ->with(['user', 'kelas'])
            ->orderBy('kelas_id')->orderBy(\App\Models\Siswa::kolomNisn())->get();
        $hasilMap = HasilUjian::where('ujian_id', $id)
            ->whereIn('siswa_id', $siswas->pluck('id'))
            ->get()->keyBy('siswa_id');

        $kkmSetting = Setting::where('key', 'kkm_nilai')->first();
        $kkm = $kkmSetting ? (float) $kkmSetting->value : 75;
        $periodeLabel = $ujian->periode_id
            ? Laporan::labelPeriode((int) $ujian->periode_id)
            : Laporan::labelPeriode(PeriodeAkademik::aktifId());
        $kelasLabel = $selectedKelas
            ? (Kelas::find($selectedKelas)?->nama_kelas ?? 'kelas')
            : 'semua_kelas';
        $filename = 'hasil_ujian_' . preg_replace('/[^A-Za-z0-9]+/', '_', $ujian->judul)
            . '_' . str_replace(' ', '_', $kelasLabel) . '.csv';
        $columns = ['No', 'NISN', 'Nama Lengkap', 'Kelas', 'Ujian', 'Bab', 'Periode', 'KKM',
            'Nilai PG', 'Nilai Essay', 'Nilai Akhir', 'Ketuntasan', 'Status', 'Mulai', 'Selesai'];

        $callback = function () use ($siswas, $hasilMap, $ujian, $kkm, $periodeLabel, $columns) {
            $file = fopen('php://output', 'w');
            fprintf($file, chr(0xEF) . chr(0xBB) . chr(0xBF));
            fputcsv($file, \App\Support\CsvAman::baris($columns), ';');
            foreach ($siswas as $index => $siswa) {
                $h = $hasilMap->get($siswa->id);
                fputcsv($file, \App\Support\CsvAman::baris([
                    $index + 1,
                    $siswa->nisn,
                    $siswa->user->name ?? '-',
                    $siswa->kelas->nama_kelas ?? '-',
                    $ujian->judul,
                    $ujian->bab ?? '-',
                    $periodeLabel,
                    Laporan::desimal($kkm, 0),
                    $h ? Laporan::desimal($h->nilai_pg, 2) : '-',
                    $h ? Laporan::desimal($h->nilai_essay, 2) : '-',
                    $h ? Laporan::desimal($h->nilai_akhir, 2) : '-',
                    $h ? ((float) $h->nilai_akhir >= $kkm ? 'TUNTAS' : 'BELUM TUNTAS') : 'BELUM MENGERJAKAN',
                    $h ? ucfirst($h->status) : 'Belum mengerjakan',
                    $h && $h->started_at ? $h->started_at->translatedFormat('d F Y H:i') : '-',
                    $h && $h->finished_at ? $h->finished_at->translatedFormat('d F Y H:i') : '-',
                ]), ';');
            }
            fclose($file);
        };

        return response()->stream($callback, 200, Laporan::csvHeaders($filename));
    }

    public function detailJawabanSiswa($id, $siswaId)
    {
        $ujian = Ujian::with('soals')->findOrFail($id);
        $this->assertPemilik($ujian);
        $siswa = Siswa::with(['user', 'kelas'])->findOrFail($siswaId);
        
        $hasil = HasilUjian::where('ujian_id', $id)
            ->where('siswa_id', $siswaId)
            ->first();

        if (!$hasil) {
            return back()->withErrors(['Siswa belum mengerjakan ujian ini.']);
        }

        $jawaban = JawabanSiswa::with('aiKoreksi')
            ->where('ujian_id', $id)
            ->where('siswa_id', $siswaId)
            ->get()
            ->keyBy('soal_id');

        $logs = LogUjian::where('ujian_id', $id)
            ->where('siswa_id', $siswaId)
            ->orderBy('created_at', 'desc')
            ->get();

        $kkmSetting = Setting::where('key', 'kkm_nilai')->first();
        $kkm = $kkmSetting ? (float)$kkmSetting->value : 75;

        return view('guru.ujian.hasil-detail-siswa', compact('ujian', 'siswa', 'hasil', 'jawaban', 'logs', 'kkm'));
    }

    public function updateNilaiSiswaIndividu(Request $request, $id, $siswaId)
    {
        $ujian = Ujian::findOrFail($id);
        $this->assertPemilik($ujian);
        if ($ujian->isArchived()) {
            return back()->withErrors(['Ujian ini sudah diarsipkan. Pulihkan dari arsip untuk mengubah nilai.']);
        }

        $request->validate([
            'nilai_pg' => 'required|numeric|min:0|max:100',
            'nilai_essay' => 'nullable|numeric|min:0|max:100',
            'nilai_akhir' => 'nullable|numeric|min:0|max:100',
            'essay_scores' => 'nullable|array',
            'essay_scores.*' => 'nullable|numeric|min:0|max:100',
        ]);

        $totalBobot = $ujian->totalBobotSistem();
        $bobotPg = $ujian->soalPg()->sum('bobot');
        $bobotEssay = $ujian->soalEssayOtomatis()->sum('bobot');

        // Audit butir 13: kunci baris hasil (urutan sama dengan submit)
        // dan larang mengubah nilai siswa yang masih mengerjakan, agar
        // siswa tidak terkunci di tengah ujian. Perubahan tercatat audit.
        $hasil = DB::transaction(function () use ($request, $id, $siswaId, $totalBobot, $bobotPg, $bobotEssay) {
            Ujian::whereKey($id)->lockForUpdate()->firstOrFail();
            $hasil = HasilUjian::where('ujian_id', $id)->where('siswa_id', $siswaId)
                ->lockForUpdate()->firstOrFail();
            if ($hasil->status === 'mengerjakan') {
                return null;
            }

            $nilaiPg = $request->input('nilai_pg', $hasil->nilai_pg);
            $nilaiEssay = $request->input('nilai_essay', $hasil->nilai_essay);
            if ($request->filled('nilai_akhir')) {
                $nilaiAkhir = $request->input('nilai_akhir');
            } elseif ($totalBobot > 0 && $bobotEssay > 0) {
                $nilaiAkhir = (($nilaiPg * $bobotPg) + (($nilaiEssay ?? 0) * $bobotEssay)) / $totalBobot;
            } else {
                $nilaiAkhir = $nilaiPg;
            }

            $lama = [
                'pg' => $hasil->nilai_pg, 'essay' => $hasil->nilai_essay,
                'akhir' => $hasil->nilai_akhir, 'status' => $hasil->status,
            ];
            $hasil->update([
                'nilai_pg' => round((float) $nilaiPg, 2),
                'nilai_essay' => $nilaiEssay === null ? null : round((float) $nilaiEssay, 2),
                'nilai_akhir' => round((float) $nilaiAkhir, 2),
                'status' => 'dinilai',
            ]);
            Audit::catat('ubah_nilai_individu', 'hasil_ujians', $hasil->id,
                "Ujian $id siswa $siswaId: PG {$lama['pg']}->{$hasil->nilai_pg}, "
                . "essay {$lama['essay']}->{$hasil->nilai_essay}, "
                . "akhir {$lama['akhir']}->{$hasil->nilai_akhir} (status {$lama['status']}->dinilai)");
            return $hasil;
        });

        if ($hasil === null) {
            return back()->withErrors([
                'Nilai siswa yang masih mengerjakan tidak bisa diubah. Tunggu siswa mengumpulkan atau akhiri ujian terlebih dahulu, lalu ubah nilainya.',
            ]);
        }

        return back()->with('success', 'Nilai lembar ujian siswa berhasil diperbarui!');
    }
}
