<?php

namespace App\Http\Controllers;

use App\Models\Kelas;
use App\Models\LatihanSheetPengaturan;
use App\Models\LatihanSheetProgres;
use App\Models\LatihanSheetKelompokKelas;
use App\Models\LatihanSheetSoalKelas;
use App\Models\LatihanSheetSoalGuru;
use App\Models\Siswa;
use App\Support\Audit;
use App\Support\LatihanSheetRumus;
use App\Support\LatihanSheetSoal;
use Illuminate\Http\Request;

/**
 * Latihan Sheet kelas 7 (keputusan Wahyu 18 Des 2026): siswa belajar
 * spreadsheet dari HP, soal buatan sendiri konteks sekolah. Guru
 * kelas ampuan mengaktifkan/menonaktifkan menu per kelas dan per
 * soal, serta melihat progres. Progres latihan bukan nilai rapor.
 */
class LatihanSheetController extends Controller
{
    protected function perluPembaruan()
    {
        return back()->withErrors(['pembaruan' => 'Database belum diperbarui. Jalankan Pembaruan Database di Pengaturan admin terlebih dahulu.']);
    }

    protected function kelasGuru()
    {
        return auth()->user()->kelasMengajar()->orderBy('nama_kelas')->get();
    }

    protected function assertKelasAmpuan($kelasId): void
    {
        if (!$this->kelasGuru()->contains('id', (int) $kelasId)) {
            abort(403, 'Kelas ini bukan kelas ampuan Anda.');
        }
    }

    /**
     * Peringatan tabrakan paket antar-guru sekelas (audit butir 29):
     * paket per kelas dipakai bersama; bila pengaturan terakhir kelas
     * itu dibuat guru lain, perubahan tidak langsung diterapkan —
     * guru melihat peringatan dan menekan konfirmasi dulu.
     * Mengembalikan redirect peringatan, atau null bila boleh lanjut.
     */
    protected function peringatanTabrakanPaket(Request $request, array $kelasIds, string $urlTujuan, array $dataKirim)
    {
        if ($request->boolean('konfirmasi_tabrakan')) {
            return null;
        }
        $pengaturanLain = LatihanSheetPengaturan::whereIn('kelas_id', $kelasIds)
            ->whereNotNull('guru_id')->where('guru_id', '!=', auth()->id())
            ->with('guru')->get();
        if ($pengaturanLain->isEmpty()) {
            return null;
        }
        $namaKelas = Kelas::whereIn('id', $pengaturanLain->pluck('kelas_id'))
            ->pluck('nama_kelas')->implode(', ');
        $namaGuru = $pengaturanLain->map(fn ($p) => $p->guru?->name)->filter()->unique()->implode(', ');
        session()->put('latihan_tabrakan_pending', [
            'url' => $urlTujuan, 'data' => $dataKirim,
            'kedaluwarsa' => now()->addMinutes(15)->timestamp,
        ]);
        return back()->with('peringatan_tabrakan_latihan',
            "Pengaturan paket kelas $namaKelas terakhir diubah oleh guru lain"
            . ($namaGuru ? " ($namaGuru)" : '')
            . '. Perubahan Anda akan menimpa pengaturan bersama itu untuk siswa kelas tersebut.');
    }

    /** Data kiriman dari konfirmasi tabrakan yang masih berlaku. */
    protected function dataKonfirmasiTabrakan(Request $request): ?array
    {
        if (!$request->boolean('konfirmasi_tabrakan')) return null;
        $pending = session('latihan_tabrakan_pending');
        if (!is_array($pending) || ($pending['kedaluwarsa'] ?? 0) < now()->timestamp) return null;
        session()->forget('latihan_tabrakan_pending');
        return $pending['data'] ?? null;
    }

    // ================= GURU =================

    public function guruIndex(Request $request)
    {
        if (!LatihanSheetPengaturan::tabelAda()) {
            return view('guru.latihan-sheet', ['perluPembaruan' => true]);
        }
        $kelasGuru = $this->kelasGuru();
        // Paket aktif per kelas: menu siswa aktif otomatis dari pilihan paket,
        // tanpa filter kelas dan tanpa sakelar menu terpisah (Wahyu 18 Des 2026).
        $paketAktif = LatihanSheetPengaturan::kelompokAktifBanyak(
            $kelasGuru->pluck('id')->map(fn ($i) => (int) $i)->all());
        // Soal guru dibuat tanpa kelas tujuan (Wahyu 18 Des 2026): kelas
        // dipilih setelahnya saat mengaktifkan soal di paketnya.
        $soalGurusQuery = LatihanSheetSoalGuru::where('guru_id', auth()->id());
        if (LatihanSheetSoalGuru::kolomBawaanAda()) $soalGurusQuery->whereNull('bawaan_kode');
        $soalGurus = $soalGurusQuery->with('kelas')->orderByDesc('id')->get();
        $soalsBawaan = LatihanSheetSoal::bawaanUntukGuru((int) auth()->id());
        // Kelas yang sudah dipilih untuk tiap soal guru (aktif per soal).
        $kelasSoalGuru = [];
        foreach (LatihanSheetSoalKelas::whereIn('kelas_id', $kelasGuru->pluck('id'))
            ->where('aktif', true)->get() as $sk) {
            $kelasSoalGuru[$sk->soal_kode][] = (int) $sk->kelas_id;
        }
        $pilihanAda = LatihanSheetSoalKelas::whereIn('kelas_id', $kelasGuru->pluck('id'))
            ->get(['kelas_id', 'soal_kode'])
            ->map(fn ($sk) => $sk->kelas_id . '|' . $sk->soal_kode)->flip();
        foreach ($soalGurus as $sg) {
            // Soal lama yang masih ber-kelas_id dan belum punya baris pilihan
            // dianggap sudah dipilih untuk kelas lamanya.
            if ($sg->kelas_id && !isset($kelasSoalGuru[$sg->kode()])
                && !isset($pilihanAda[$sg->kelas_id . '|' . $sg->kode()])) {
                $kelasSoalGuru[$sg->kode()][] = (int) $sg->kelas_id;
            }
        }
        $soalsPerKelas = [];
        foreach ($kelasGuru as $k) {
            $soalsPerKelas[$k->id] = collect($soalsBawaan)
                ->merge($soalGurus->filter(fn ($x) => $x->terbit
                    && in_array($k->id, $kelasSoalGuru[$x->kode()] ?? [], true))
                    ->map(fn ($x) => $x->keArray()))
                ->values();
        }
        $soalEdit = $request->filled('edit')
            ? $soalGurus->firstWhere('id', (int) $request->input('edit')) : null;
        // Edit soal bawaan: formulir terisi isi bawaan/penyesuaian guru ini.
        if (!$soalEdit && $request->filled('edit_bawaan')) {
            $soalEdit = $this->soalEditBawaan((string) $request->input('edit_bawaan'));
        }
        $kelompokSemua = LatihanSheetSoal::kelompok();
        $kelompokTerpilih = $request->input('kelompok');
        if (!isset($kelompokSemua[$kelompokTerpilih])) {
            $kelompokTerpilih = $soalEdit
                ? LatihanSheetSoal::slugKelompok($soalEdit->kelompok)
                : array_key_first($kelompokSemua);
        }

        $siswasPerKelas = [];
        $progres = [];
        $siswaAmpuan = Siswa::with('user')->whereIn('kelas_id', $kelasGuru->pluck('id'))->get()
            ->sortBy(fn ($x) => mb_strtolower($x->user->name ?? ''));
        foreach ($siswaAmpuan as $sw) {
            $siswasPerKelas[$sw->kelas_id][] = $sw;
        }
        foreach (LatihanSheetProgres::whereIn('siswa_id', $siswaAmpuan->pluck('id'))->get() as $pr) {
            $progres[$pr->siswa_id][$pr->soal_kode] = $pr;
        }

        return view('guru.latihan-sheet', [
            'perluPembaruan' => false,
            'kelasGuru' => $kelasGuru,
            'paketAktif' => $paketAktif,
            'soalsBawaan' => $soalsBawaan, 'kelompokTerpilih' => $kelompokTerpilih,
            'soalGurus' => $soalGurus,
            'kelasSoalGuru' => $kelasSoalGuru,
            'soalsPerKelas' => $soalsPerKelas,
            'soalEdit' => $soalEdit,
            'siswasPerKelas' => $siswasPerKelas, 'progres' => $progres,
        ]);
    }


    /** Model formulir untuk edit soal bawaan (penyesuaian guru ini bila ada). */
    protected function soalEditBawaan(string $kode): ?LatihanSheetSoalGuru
    {
        $bawaan = collect(LatihanSheetSoal::bawaan())->firstWhere('kode', $kode);
        if (!$bawaan) return null;
        if (LatihanSheetSoalGuru::kolomBawaanAda()) {
            $ada = LatihanSheetSoalGuru::where('guru_id', auth()->id())
                ->where('bawaan_kode', $kode)->first();
            if ($ada) return $ada;
        }
        return new LatihanSheetSoalGuru([
            'guru_id' => auth()->id(), 'bawaan_kode' => $kode,
            'kelompok' => $bawaan['kelompok'], 'judul' => $bawaan['judul'],
            'cerita' => $bawaan['cerita'], 'tugas' => $bawaan['tugas'],
            'header_a' => $bawaan['header'][0], 'header_b' => $bawaan['header'][1],
            'data_json' => json_encode($bawaan['data']), 'label_target' => $bawaan['label_target'],
            'hasil' => (string) $bawaan['hasil'], 'fungsi' => $bawaan['fungsi'],
            'petunjuk_json' => json_encode($bawaan['petunjuk']), 'pembahasan' => $bawaan['pembahasan'],
            'terbit' => true, 'dihapus' => false,
        ]);
    }

    /** Hapus soal bawaan hanya untuk guru ini (guru lain tidak berubah). */
    public function guruHapusSoalBawaan(string $kode)
    {
        if (!LatihanSheetPengaturan::tabelAda() || !LatihanSheetSoalGuru::kolomBawaanAda()) {
            return $this->perluPembaruan();
        }
        $soal = $this->soalEditBawaan($kode);
        if (!$soal) abort(404, 'Soal tidak ditemukan.');
        $soal->fill(['terbit' => true, 'dihapus' => true, 'kelas_id' => null])->save();
        Audit::catat('latihan_sheet_hapus_soal_bawaan', 'latihan_sheet_soal_gurus', $soal->id,
            'Soal bawaan "' . $soal->judul . '" dihapus untuk guru ini');
        return redirect()->to(url('/app/latihan-sheet-guru?kelompok=' . LatihanSheetSoal::slugKelompok($soal->kelompok)))
            ->with('success', 'Soal bawaan "' . $soal->judul . '" dihapus untuk Anda. Guru lain tidak berubah.');
    }

    public function guruToggleSoal(Request $request)
    {
        if (!LatihanSheetPengaturan::tabelAda()) {
            return $this->perluPembaruan();
        }
        $request->validate([
            'kelas_id' => 'required|integer',
            'soal_kode' => 'required|string|max:64',
            'aktif' => 'required|boolean',
        ]);
        $kelasId = (int) $request->input('kelas_id');
        $this->assertKelasAmpuan($kelasId);
        $kode = $request->input('soal_kode');
        $bawaan = collect(LatihanSheetSoal::bawaan())->firstWhere('kode', $kode);
        $soalGuru = null;
        if (!$bawaan && preg_match('/^guru-(\d+)$/', $kode, $m)) {
            // Memilih kelas untuk soal guru: hanya pembuatnya, hanya soal terbit.
            $soalGuru = LatihanSheetSoalGuru::where('id', (int) $m[1])
                ->where('guru_id', auth()->id())->where('terbit', true)->first();
        }
        if (!$bawaan && !$soalGuru) {
            abort(404, 'Soal tidak ditemukan.');
        }
        if ($bawaan) {
            // Soal bawaan dipakai bersama sekelas (butir 29).
            $peringatan = $this->peringatanTabrakanPaket($request, [$kelasId],
                url('/app/latihan-sheet-guru/soal'),
                ['kelas_id' => $kelasId, 'soal_kode' => $kode, 'aktif' => $request->boolean('aktif') ? 1 : 0]);
            if ($peringatan) return $peringatan;
        }
        LatihanSheetSoalKelas::updateOrCreate(
            ['kelas_id' => $kelasId, 'soal_kode' => $kode],
            ['aktif' => $request->boolean('aktif')]
        );
        Audit::catat('latihan_sheet_soal_kelas', 'latihan_sheet_soal_kelas', $kelasId,
            'Soal ' . $kode . ' kelas ' . $kelasId . ' ' . ($request->boolean('aktif') ? 'diaktifkan' : 'dinonaktifkan'));
        $namaKelas = Kelas::where('id', $kelasId)->value('nama_kelas');
        return back()->with('success', $soalGuru
            ? ($request->boolean('aktif')
                ? 'Soal "' . $soalGuru->judul . '" aktif untuk ' . $namaKelas . '. Pastikan paketnya juga aktif agar tampil di HP siswa.'
                : 'Soal "' . $soalGuru->judul . '" nonaktif untuk ' . $namaKelas . '.')
            : 'Pengaturan soal diperbarui.');
    }

    public function guruToggleKelompok(Request $request)
    {
        if (!LatihanSheetPengaturan::tabelAda()) {
            return $this->perluPembaruan();
        }
        $request->validate([
            'kelas_id' => 'required|integer',
            'kelompok' => 'required|string|max:64',
            'aktif' => 'required|boolean',
        ]);
        $kelasId = (int) $request->input('kelas_id');
        $this->assertKelasAmpuan($kelasId);
        if (!array_key_exists($request->input('kelompok'), LatihanSheetSoal::kelompok())) {
            abort(404, 'Kelompok tidak ditemukan.');
        }
        $peringatan = $this->peringatanTabrakanPaket($request, [$kelasId],
            url('/app/latihan-sheet-guru/kelompok'),
            ['kelas_id' => $kelasId, 'kelompok' => $request->input('kelompok'),
             'aktif' => $request->boolean('aktif') ? 1 : 0]);
        if ($peringatan) return $peringatan;
        // Kelas lama bermenu aktif tanpa baris paket: materialisasi dulu
        // agar paket lain tidak ikut mati saat satu paket diubah.
        $adaBaris = LatihanSheetKelompokKelas::where('kelas_id', $kelasId)->exists();
        if (!$adaBaris && LatihanSheetPengaturan::where('kelas_id', $kelasId)->value('aktif')) {
            foreach (array_keys(LatihanSheetSoal::kelompok()) as $slugPaket) {
                LatihanSheetKelompokKelas::create(['kelas_id' => $kelasId, 'kelompok' => $slugPaket, 'aktif' => true]);
            }
        }
        LatihanSheetKelompokKelas::updateOrCreate(
            ['kelas_id' => $kelasId, 'kelompok' => $request->input('kelompok')],
            ['aktif' => $request->boolean('aktif')]
        );
        $menuAktif = LatihanSheetPengaturan::menuAktif($kelasId);
        LatihanSheetPengaturan::updateOrCreate(
            ['kelas_id' => $kelasId],
            ['guru_id' => auth()->id(), 'aktif' => $menuAktif]
        );
        Audit::catat('latihan_sheet_paket', 'latihan_sheet_kelompok_kelas', $kelasId,
            'Paket ' . $request->input('kelompok') . ' kelas ' . $kelasId . ' ' . ($request->boolean('aktif') ? 'diaktifkan' : 'dinonaktifkan'));
        $namaKelas = Kelas::where('id', $kelasId)->value('nama_kelas');
        return back()->with('success', $request->boolean('aktif')
            ? 'Paket aktif untuk ' . $namaKelas . '. Menu Latihan tampil otomatis di HP siswa kelas itu.'
            : 'Paket nonaktif untuk ' . $namaKelas . '.' . ($menuAktif ? '' : ' Menu Latihan hilang dari HP siswa karena tidak ada paket aktif.'));
    }


    /**
     * Simpan centang kelas pada popup aktivasi paket (Wahyu 18 Des 2026):
     * daftar kelas tidak tampil di halaman, hanya popup saat paket
     * diaktifkan; bisa mencentang lebih dari satu kelas sekaligus.
     */
    public function guruSimpanKelompokKelas(Request $request)
    {
        if (!LatihanSheetPengaturan::tabelAda()) {
            return $this->perluPembaruan();
        }
        $request->validate([
            'kelompok' => 'required|string|max:64',
            'kelas_ids' => 'nullable|array',
            'kelas_ids.*' => 'integer',
        ]);
        $slug = $request->input('kelompok');
        if (!array_key_exists($slug, LatihanSheetSoal::kelompok())) {
            abort(404, 'Kelompok tidak ditemukan.');
        }
        $dataPending = $this->dataKonfirmasiTabrakan($request);
        if ($dataPending !== null && ($dataPending['kelompok'] ?? null) === $slug) {
            $request->merge(['kelas_ids' => $dataPending['kelas_ids'] ?? []]);
        }
        $tercentang = array_map('intval', $request->input('kelas_ids', []));
        foreach ($tercentang as $kelasId) {
            $this->assertKelasAmpuan($kelasId);
        }
        // Hanya kelas yang status paket ini berubah yang berpotensi
        // menimpa pengaturan guru lain.
        $kelasBerubah = [];
        foreach ($this->kelasGuru() as $k) {
            $aktifSekarang = in_array($slug, LatihanSheetPengaturan::kelompokAktif($k->id), true);
            if ($aktifSekarang !== in_array((int) $k->id, $tercentang, true)) {
                $kelasBerubah[] = (int) $k->id;
            }
        }
        if ($kelasBerubah) {
            $peringatan = $this->peringatanTabrakanPaket($request, $kelasBerubah,
                url('/app/latihan-sheet-guru/kelompok-kelas'),
                ['kelompok' => $slug, 'kelas_ids' => $tercentang]);
            if ($peringatan) return $peringatan;
        }
        $namaAktif = [];
        foreach ($this->kelasGuru() as $k) {
            // Kelas lama bermenu aktif tanpa baris paket: materialisasi dulu
            // agar paket lain tidak ikut mati.
            $adaBaris = LatihanSheetKelompokKelas::where('kelas_id', $k->id)->exists();
            if (!$adaBaris && LatihanSheetPengaturan::where('kelas_id', $k->id)->value('aktif')) {
                foreach (array_keys(LatihanSheetSoal::kelompok()) as $slugPaket) {
                    LatihanSheetKelompokKelas::create(['kelas_id' => $k->id, 'kelompok' => $slugPaket, 'aktif' => true]);
                }
            }
            $aktif = in_array((int) $k->id, $tercentang, true);
            LatihanSheetKelompokKelas::updateOrCreate(
                ['kelas_id' => $k->id, 'kelompok' => $slug],
                ['aktif' => $aktif]
            );
            // Menu siswa aktif otomatis mengikuti paket yang tercentang.
            LatihanSheetPengaturan::updateOrCreate(
                ['kelas_id' => $k->id],
                ['guru_id' => auth()->id(), 'aktif' => LatihanSheetPengaturan::menuAktif($k->id)]
            );
            if ($aktif) $namaAktif[] = $k->nama_kelas;
        }
        Audit::catat('latihan_sheet_paket_popup', 'latihan_sheet_kelompok_kelas', null,
            'Paket ' . $slug . ' aktif untuk kelas: ' . ($namaAktif ? implode(', ', $namaAktif) : '(tidak ada)'));
        return redirect()->to(url('/app/latihan-sheet-guru?kelompok=' . $slug))
            ->with('success', $namaAktif
                ? 'Paket ' . LatihanSheetSoal::kelompok()[$slug] . ' aktif untuk ' . implode(', ', $namaAktif) . '. Menu Latihan tampil otomatis di HP siswa kelas itu.'
                : 'Paket ' . LatihanSheetSoal::kelompok()[$slug] . ' tidak aktif di kelas mana pun.');
    }

    /** Simpan centang kelas pada popup pemilihan kelas untuk satu soal guru. */
    public function guruSimpanSoalKelas(Request $request)
    {
        if (!LatihanSheetPengaturan::tabelAda()) {
            return $this->perluPembaruan();
        }
        $request->validate([
            'soal_kode' => 'required|string|max:64',
            'kelas_ids' => 'nullable|array',
            'kelas_ids.*' => 'integer',
        ]);
        $kode = $request->input('soal_kode');
        $soalGuru = null;
        if (preg_match('/^guru-(\d+)$/', $kode, $m)) {
            $soalGuru = LatihanSheetSoalGuru::where('id', (int) $m[1])
                ->where('guru_id', auth()->id())->where('terbit', true)->first();
        }
        if (!$soalGuru) {
            abort(404, 'Soal tidak ditemukan.');
        }
        $tercentang = array_map('intval', $request->input('kelas_ids', []));
        foreach ($tercentang as $kelasId) {
            $this->assertKelasAmpuan($kelasId);
        }
        $namaAktif = [];
        foreach ($this->kelasGuru() as $k) {
            $aktif = in_array((int) $k->id, $tercentang, true);
            LatihanSheetSoalKelas::updateOrCreate(
                ['kelas_id' => $k->id, 'soal_kode' => $kode],
                ['aktif' => $aktif]
            );
            if ($aktif) $namaAktif[] = $k->nama_kelas;
        }
        return redirect()->to(url('/app/latihan-sheet-guru?kelompok=' . LatihanSheetSoal::slugKelompok($soalGuru->kelompok)))
            ->with('success', $namaAktif
                ? 'Soal "' . $soalGuru->judul . '" dipilih untuk ' . implode(', ', $namaAktif) . '. Pastikan paketnya juga aktif agar tampil di HP siswa.'
                : 'Soal "' . $soalGuru->judul . '" belum dipilih untuk kelas mana pun.');
    }


    // ---- Soal input manual guru ----
    protected function parseDataTabel(string $teks): array
    {
        $data = [];
        foreach (preg_split('/\r\n|\r|\n/', trim($teks)) as $baris) {
            $baris = trim($baris);
            if ($baris === '') continue;
            $bagian = array_map('trim', explode('|', $baris, 2));
            if (count($bagian) !== 2 || $bagian[0] === '' || $bagian[1] === '') {
                throw \Illuminate\Validation\ValidationException::withMessages(['data_tabel' => 'Format data tabel: satu baris "Keterangan | nilai". Contoh: Senin | 5000']);
            }
            $nilai = str_replace(['.', ','], ['', '.'], $bagian[1]);
            $data[] = [$bagian[0], is_numeric($nilai) ? (float) $nilai : $bagian[1]];
        }
        if (count($data) < 1 || count($data) > 12) {
            throw \Illuminate\Validation\ValidationException::withMessages(['data_tabel' => 'Data tabel wajib 1 sampai 12 baris.']);
        }
        return $data;
    }

    protected function validasiSoalGuru(Request $request): array
    {
        $v = $request->validate([
            'kelompok' => 'required|string|max:64',
            'judul' => 'required|string|max:160',
            'cerita' => 'required|string|max:2000',
            'tugas' => 'required|string|max:2000',
            'header_a' => 'nullable|string|max:80',
            'header_b' => 'nullable|string|max:80',
            'data_tabel' => 'nullable|string|max:3000',
            'data_keterangan' => 'nullable|array|max:12',
            'data_keterangan.*' => 'nullable|string|max:80',
            'data_nilai' => 'nullable|array|max:12',
            'data_nilai.*' => 'nullable|string|max:40',
            'jenis_jawaban' => 'nullable|in:angka,teks',
            'label_target' => 'nullable|string|max:80',
            'hasil' => 'nullable|string|max:120',
            'fungsi' => 'nullable|in:SUM,AVERAGE,MAX,MIN,COUNT,COUNTIF,IF',
            'petunjuk' => 'nullable|string|max:2000',
            'pembahasan' => 'nullable|string|max:2000',
            'rumus_uji' => 'nullable|string|max:200',
            'aksi' => 'required|in:uji,draft,terbit',
            'bawaan_kode' => 'nullable|string|max:64',
            'mode_tabel' => 'nullable|boolean',
            'kolom_judul' => 'nullable|array|max:8',
            'kolom_judul.*' => 'nullable|string|max:80',
            'kolom_target' => 'nullable|array|max:8',
            'kolom_target.*' => 'nullable|boolean',
            'kolom_jenis' => 'nullable|array|max:8',
            'kolom_jenis.*' => 'nullable|in:data,isian,hitung',
            'kolom_fungsi' => 'nullable|array|max:8',
            'kolom_fungsi.*' => 'nullable|in:SUM,AVERAGE,MAX,MIN,COUNT,COUNTIF,IF',
            'kolom_rumus' => 'nullable|array|max:8',
            'kolom_rumus.*' => 'nullable|string|max:200',
            'sel_data' => 'nullable|array|max:15',
            'sel_data.*' => 'nullable|array|max:8',
            'sel_data.*.*' => 'nullable|string|max:80',
        ]);
        if (!in_array($v['kelompok'], array_values(LatihanSheetSoal::kelompok()), true)) {
            throw \Illuminate\Validation\ValidationException::withMessages(['kelompok' => 'Kelompok tidak dikenal.']);
        }
        if (!empty($v['mode_tabel'])) {
            $v['tabel'] = $this->parseTabelFleksibel($v);
            // Kolom lama diisi turunan tabel agar daftar soal tetap terbaca.
            $targetPertama = collect($v['tabel']['kolom'])->first(fn ($k) => \App\Support\LatihanSheetSoal::jenisKolom($k) === 'hitung');
            $v['header_a'] = $v['tabel']['kolom'][0]['judul'];
            $v['header_b'] = $v['tabel']['kolom'][1]['judul'] ?? 'Nilai';
            $v['data'] = array_map(fn ($b) => [$b[0], $b[1] ?? ''], $v['tabel']['baris']);
            $v['label_target'] = $targetPertama['judul'];
            $v['fungsi'] = $targetPertama['fungsi'];
            $jawaban = LatihanSheetSoal::selTargetSemua(['tabel' => $v['tabel']]);
            $v['hasil'] = (string) ($jawaban[0]['jawaban'] ?? '');
            return $v;
        }
        $v['tabel'] = null;
        if (trim((string) ($v['label_target'] ?? '')) === '' || trim((string) ($v['hasil'] ?? '')) === '') {
            throw \Illuminate\Validation\ValidationException::withMessages(['hasil' => 'Label sel target dan jawaban benar wajib diisi.']);
        }
        if (!empty($v['data_keterangan']) && is_array($v['data_keterangan'])) {
            $baris = [];
            foreach ($v['data_keterangan'] as $i => $ket) {
                $ket = trim((string) $ket); $nil = trim((string) ($v['data_nilai'][$i] ?? ''));
                if ($ket === '' && $nil === '') continue;
                if ($ket === '' || $nil === '') {
                    throw \Illuminate\Validation\ValidationException::withMessages(['data_keterangan' => 'Setiap baris data wajib berisi keterangan dan nilai.']);
                }
                $baris[] = $ket . ' | ' . $nil;
            }
            $v['data'] = $this->parseDataTabel(implode("\n", $baris));
        } else {
            $v['data'] = $this->parseDataTabel($v['data_tabel'] ?? '');
        }
        if (($v['jenis_jawaban'] ?? 'angka') === 'angka') {
            $kunci = str_replace(['.', ','], ['', '.'], trim($v['hasil']));
            if (!is_numeric($kunci)) {
                throw \Illuminate\Validation\ValidationException::withMessages(['hasil' => 'Jenis jawaban Angka: jawaban benar wajib berupa angka. Pilih jenis Teks bila jawabannya kata.']);
            }
        }
        return $v;
    }

    /**
     * Tabel fleksibel (Wahyu 18 Des 2026): guru menyesuaikan jumlah
     * kolom dan baris, menandai kolom target (boleh lebih dari satu),
     * fungsi wajib dan rumus contoh per kolom target untuk baris data
     * pertama. Jawaban benar tiap sel target dihitung sistem.
     */
    protected function parseTabelFleksibel(array $v): array
    {
        $gagal = fn ($pesan) => throw \Illuminate\Validation\ValidationException::withMessages(['mode_tabel' => $pesan]);
        $judul = array_values($v['kolom_judul'] ?? []);
        // Buang kolom kosong di ujung (sisa editor), kolom tengah wajib berjudul.
        while ($judul && trim((string) end($judul)) === '') array_pop($judul);
        if (count($judul) < 2 || count($judul) > 8) $gagal('Tabel wajib 2 sampai 8 kolom.');
        $kolom = [];
        foreach ($judul as $i => $j) {
            $j = trim((string) $j);
            if ($j === '') $gagal('Semua kolom wajib punya judul.');
            $jenis = $v['kolom_jenis'][$i] ?? (!empty($v['kolom_target'][$i]) ? 'hitung' : 'data');
            $target = $jenis === 'hitung';
            $rumus = trim((string) ($v['kolom_rumus'][$i] ?? ''));
            $fungsi = $v['kolom_fungsi'][$i] ?? null;
            if ($target) {
                if ($rumus === '' || !str_starts_with($rumus, '=')) {
                    $gagal('Kolom target "' . $j . '" wajib punya rumus contoh diawali tanda =, ditulis untuk baris data pertama. Contoh: =SUM(B2:D2).');
                }
                if (!LatihanSheetRumus::memakaiFungsi($rumus, $fungsi)) {
                    $gagal($fungsi
                        ? 'Rumus contoh kolom "' . $j . '" wajib memakai fungsi ' . $fungsi . '.'
                        : 'Rumus contoh kolom "' . $j . '" wajib memakai alamat sel, bukan angka hasil akhir.');
                }
            }
            $kolom[] = ['judul' => $j, 'jenis' => $jenis, 'target' => $target,
                'fungsi' => $target ? $fungsi : null, 'rumus' => $target ? $rumus : null];
        }
        if (!collect($kolom)->contains('jenis', 'hitung')) $gagal('Pilih minimal satu kolom Perhitungan untuk rumus siswa.');
        if (!collect($kolom)->contains(fn ($k) => $k['jenis'] !== 'hitung')) $gagal('Minimal satu kolom Data atau Isian Siswa wajib ada.');
        $baris = [];
        foreach (($v['sel_data'] ?? []) as $selBaris) {
            $selBaris = array_values(is_array($selBaris) ? $selBaris : []);
            $isi = [];
            $adaIsi = false;
            foreach ($kolom as $i => $k) {
                if ($k['jenis'] === 'hitung') { $isi[] = null; continue; }
                $nilai = trim((string) ($selBaris[$i] ?? ''));
                if ($k['jenis'] === 'isian' && $nilai === '') {
                    $gagal('Kolom Isian Siswa "' . $k['judul'] . '" wajib punya kunci jawaban di setiap baris.');
                }
                if ($nilai !== '') $adaIsi = true;
                $angka = str_replace(['.', ','], ['', '.'], $nilai);
                $isi[] = $nilai === '' ? null : (is_numeric($angka) ? (float) $angka : $nilai);
            }
            if ($adaIsi) $baris[] = $isi;
        }
        if (count($baris) < 1 || count($baris) > 15) $gagal('Tabel wajib 1 sampai 15 baris data.');
        $tabel = ['kolom' => $kolom, 'baris' => $baris];
        foreach (LatihanSheetSoal::selTargetSemua(['tabel' => $tabel]) as $target) {
            if ($target['jawaban'] === null) {
                $gagal('Rumus contoh kolom "' . $target['judul_kolom'] . '" belum bisa dihitung untuk sel ' . $target['sel'] . '. Periksa alamat sel dan data tabelnya.');
            }
        }
        return $tabel;
    }

    /** Uji kunci: rumus contoh guru harus memakai fungsi wajib dan hasilnya cocok. */
    protected function ujiKunci(array $v): array
    {
        if (!empty($v['tabel'])) {
            $semua = LatihanSheetSoal::selTargetSemua(['tabel' => $v['tabel']]);
            $ringkas = [];
            foreach (collect($semua)->groupBy('judul_kolom') as $judulKolom => $selKolom) {
                $ringkas[] = $selKolom->first()['jenis'] === 'isian'
                    ? $judulKolom . ' isian siswa (' . $selKolom->count() . ' sel, kunci tersimpan)'
                    : $judulKolom . ' baris pertama = ' . $this->formatHasil($selKolom->first()['jawaban'])
                        . ' (' . $selKolom->count() . ' sel)';
            }
            return [true, 'Uji lulus: jawaban semua sel target dihitung sistem dari rumus contoh Anda — '
                . implode('; ', $ringkas) . '. Periksa angkanya, lalu terbitkan.'];
        }
        $rumus = trim($v['rumus_uji'] ?? '');
        if ($rumus === '' || !str_starts_with($rumus, '=')) {
            return [false, 'Isi rumus contoh diawali tanda =, misalnya =SUM(B2:B5), lalu tekan Uji Soal.'];
        }
        if (!LatihanSheetRumus::memakaiFungsi($rumus, $v['fungsi'] ?? null)) {
            return [false, $v['fungsi'] ? 'Rumus contoh wajib memakai fungsi ' . $v['fungsi'] . '.' : 'Rumus contoh wajib memakai alamat sel, bukan angka hasil akhir.'];
        }
        $peta = [];
        foreach ($v['data'] as $i => $b) $peta['B' . ($i + 2)] = $b[1];
        $hasil = LatihanSheetRumus::nilai($rumus, $peta);
        if ($hasil === null) return [false, 'Rumus contoh belum bisa dihitung. Periksa kurung dan alamat selnya.'];
        $kunci = trim(str_replace(['.', ','], ['', '.'], $v['hasil']));
        $cocok = is_numeric($kunci) && is_numeric($hasil)
            ? abs((float) $hasil - (float) $kunci) < 0.01
            : mb_strtolower(trim((string) $hasil)) === mb_strtolower(trim($v['hasil']));
        return $cocok
            ? [true, 'Uji lulus: rumus contoh menghasilkan ' . $this->formatHasil($hasil) . ', cocok dengan jawaban benar. Soal siap diterbitkan.']
            : [false, 'Uji gagal: rumus contoh menghasilkan ' . $this->formatHasil($hasil) . ', sedangkan jawaban benar yang diinput "' . $v['hasil'] . '". Perbaiki data, rumus, atau kuncinya.'];
    }

    public function guruSimpanSoal(Request $request, ?int $id = null)
    {
        if (!LatihanSheetPengaturan::tabelAda()) return $this->perluPembaruan();
        $v = $this->validasiSoalGuru($request);
        if ($v['aksi'] === 'uji') {
            [$lulus, $pesan] = $this->ujiKunci($v);
            return back()->withInput()->with($lulus ? 'success' : 'uji_gagal', $pesan);
        }
        if ($v['aksi'] === 'terbit') {
            [$lulus, $pesan] = $this->ujiKunci($v);
            if (!$lulus) return back()->withInput()->with('uji_gagal', 'Soal belum diterbitkan. ' . $pesan);
        }
        $bawaanKode = $v['bawaan_kode'] ?? null;
        if ($bawaanKode && !collect(LatihanSheetSoal::bawaan())->firstWhere('kode', $bawaanKode)) {
            abort(404, 'Soal bawaan tidak ditemukan.');
        }
        if ($bawaanKode && !LatihanSheetSoalGuru::kolomBawaanAda()) return $this->perluPembaruan();
        $soal = $id ? LatihanSheetSoalGuru::where('id', $id)->where('guru_id', auth()->id())->firstOrFail()
            : ($bawaanKode
                ? (LatihanSheetSoalGuru::where('guru_id', auth()->id())->where('bawaan_kode', $bawaanKode)->first()
                    ?: new LatihanSheetSoalGuru(['guru_id' => auth()->id(), 'bawaan_kode' => $bawaanKode]))
                : new LatihanSheetSoalGuru(['guru_id' => auth()->id()]));
        // Soal lama ber-kelas_id: pilihan kelasnya dipertahankan sebagai
        // baris aktif per soal sebelum kelas_id dikosongkan.
        if ($id && $soal->kelas_id
            && !LatihanSheetSoalKelas::where('kelas_id', $soal->kelas_id)
                ->where('soal_kode', $soal->kode())->exists()) {
            LatihanSheetSoalKelas::create([
                'kelas_id' => $soal->kelas_id, 'soal_kode' => $soal->kode(), 'aktif' => true,
            ]);
        }
        $petunjuk = array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', $v['petunjuk'] ?? ''))));
        $soal->fill([
            'kelas_id' => null, 'kelompok' => $v['kelompok'], 'judul' => $v['judul'],
            'cerita' => $v['cerita'], 'tugas' => $v['tugas'],
            'header_a' => $v['header_a'] ?: 'Keterangan', 'header_b' => $v['header_b'] ?: 'Nilai',
            'data_json' => json_encode($v['data']), 'label_target' => $v['label_target'],
            'hasil' => $v['hasil'], 'fungsi' => $v['fungsi'] ?? null,
            'petunjuk_json' => json_encode($petunjuk), 'pembahasan' => $v['pembahasan'] ?? null,
            'terbit' => $v['aksi'] === 'terbit', 'dihapus' => false,
        ]);
        if (LatihanSheetSoalGuru::kolomTabelAda()) {
            $soal->tabel_json = !empty($v['tabel']) ? json_encode($v['tabel']) : null;
        } elseif (!empty($v['tabel'])) {
            return back()->withInput()->withErrors(['pembaruan' =>
                'Database belum diperbarui untuk soal tabel banyak kolom. Admin perlu menekan Jalankan Pembaruan Database di Pengaturan, lalu coba lagi.']);
        }
        try {
            $soal->save();
        } catch (\Illuminate\Database\QueryException $e) {
            // Kolom kelas_id belum nullable: migrasi belum dijalankan admin.
            return back()->withInput()->withErrors(['pembaruan' =>
                'Database belum diperbarui untuk soal tanpa kelas tujuan. Admin perlu menekan Jalankan Pembaruan Database di Pengaturan, lalu coba lagi.']);
        }
        Audit::catat('latihan_sheet_soal_guru', 'latihan_sheet_soal_gurus', $soal->id,
            'Soal guru "' . $soal->judul . '" ' . ($soal->terbit ? 'diterbitkan' : 'disimpan draft'));
        return redirect()->to(url('/app/latihan-sheet-guru?kelompok=' . LatihanSheetSoal::slugKelompok($soal->kelompok)))
            ->with('success', $soal->bawaan_kode
                ? ($soal->terbit
                    ? 'Soal bawaan "' . $soal->judul . '" disesuaikan untuk Anda. Guru lain tidak berubah.'
                    : 'Penyesuaian soal bawaan "' . $soal->judul . '" tersimpan draft, belum berlaku.')
                : ($soal->terbit
                    ? 'Soal "' . $soal->judul . '" terbit. Sekarang pilih kelasnya pada soal ini, dan pastikan paketnya aktif untuk kelas itu.'
                    : 'Soal "' . $soal->judul . '" tersimpan sebagai draft, belum tampil untuk siswa.'));
    }

    public function guruHapusSoal(int $id)
    {
        // Hanya soal buatan guru sendiri; soal bawaan sistem tidak ada di tabel ini.
        $soal = LatihanSheetSoalGuru::where('id', $id)->where('guru_id', auth()->id())->firstOrFail();
        $kode = $soal->kode();
        $judul = $soal->judul;
        // Baris penyesuaian soal bawaan (butir 10): menghapusnya hanya
        // mengembalikan soal bawaan asli untuk guru ini. Progres siswa
        // dan pengaturan aktif soal bawaan TIDAK ikut terhapus, karena
        // soal bawaannya tetap ada untuk guru dan kelas lain.
        $penyesuaianBawaan = !empty($soal->bawaan_kode);
        if (!$penyesuaianBawaan) {
            // Progres siswa dan pengaturan aktif soal ini ikut dibersihkan.
            LatihanSheetProgres::where('soal_kode', $kode)->delete();
            LatihanSheetSoalKelas::where('soal_kode', $kode)->delete();
        }
        $soal->delete();
        Audit::catat('latihan_sheet_hapus_soal', 'latihan_sheet_soal_gurus', $id,
            $penyesuaianBawaan
                ? 'Penyesuaian soal bawaan "' . $judul . '" dihapus, progres siswa dipertahankan'
                : 'Soal guru "' . $judul . '" dihapus');
        return redirect()->to(url('/app/latihan-sheet-guru?kelompok=' . LatihanSheetSoal::slugKelompok($soal->kelompok)))
            ->with('success', $penyesuaianBawaan
                ? 'Penyesuaian soal bawaan "' . $judul . '" dihapus. Soal bawaan asli kembali berlaku untuk Anda, progres siswa tetap aman.'
                : 'Soal "' . $judul . '" dihapus, termasuk progres siswa untuk soal itu.');
    }

    // ================= SISWA =================

    protected function siswaSaya(): Siswa
    {
        $siswa = auth()->user()->siswa;
        if (!$siswa) {
            abort(403, 'Akun siswa belum terhubung ke data siswa.');
        }
        return $siswa;
    }

    protected function menuAktif(Siswa $siswa): bool
    {
        return LatihanSheetPengaturan::menuAktif($siswa->kelas_id);
    }

    /** Halaman ramah siswa, bukan error, saat latihan belum diaktifkan guru. */
    protected function halamanBelumAktif(string $pesan = 'Latihan Sheet belum diaktifkan guru untuk kelasmu.')
    {
        return view('siswa.latihan-sheet-belum-aktif', ['pesan' => $pesan]);
    }

    public function siswaIndex()
    {
        if (!LatihanSheetPengaturan::tabelAda()) {
            return view('siswa.latihan-sheet', ['perluPembaruan' => true]);
        }
        $siswa = $this->siswaSaya();
        if (!$this->menuAktif($siswa)) {
            return $this->halamanBelumAktif();
        }
        $aktif = LatihanSheetPengaturan::soalAktifKode((int) $siswa->kelas_id);
        $progres = LatihanSheetProgres::where('siswa_id', $siswa->id)
            ->pluck('selesai', 'soal_kode')->all();
        $kelompoks = [];
        foreach (LatihanSheetSoal::kelompok() as $slug => $judul) {
            $soalKelompok = array_values(array_filter(
                LatihanSheetSoal::semua((int) $siswa->kelas_id),
                fn ($x) => LatihanSheetSoal::slugKelompok($x['kelompok']) === $slug
                    && in_array($x['kode'], $aktif, true)
            ));
            if (!$soalKelompok) continue;
            $kelompoks[] = [
                'slug' => $slug, 'judul' => $judul,
                'total' => count($soalKelompok),
                'selesai' => count(array_filter($soalKelompok, fn ($x) => !empty($progres[$x['kode']]))),
            ];
        }
        return view('siswa.latihan-sheet', [
            'perluPembaruan' => false, 'kelompoks' => $kelompoks,
        ]);
    }

    public function siswaKelompok(string $slug)
    {
        if (!LatihanSheetPengaturan::tabelAda()) {
            return view('siswa.latihan-sheet', ['perluPembaruan' => true]);
        }
        $siswa = $this->siswaSaya();
        if (!$this->menuAktif($siswa)) {
            return $this->halamanBelumAktif();
        }
        $judul = LatihanSheetSoal::kelompok()[$slug] ?? null;
        if (!$judul) {
            return $this->halamanBelumAktif('Kelompok latihan ini belum tersedia untuk kelasmu.');
        }
        $aktif = LatihanSheetPengaturan::soalAktifKode((int) $siswa->kelas_id);
        $soals = array_values(array_filter(
            LatihanSheetSoal::semua((int) $siswa->kelas_id),
            fn ($x) => LatihanSheetSoal::slugKelompok($x['kelompok']) === $slug
                && in_array($x['kode'], $aktif, true)
        ));
        if (!$soals) {
            return $this->halamanBelumAktif('Kelompok latihan ini belum diaktifkan guru untuk kelasmu.');
        }
        $progres = LatihanSheetProgres::where('siswa_id', $siswa->id)
            ->pluck('selesai', 'soal_kode')->all();
        $selesai = count(array_filter($soals, fn ($x) => !empty($progres[$x['kode']])));
        return view('siswa.latihan-sheet-kelompok', [
            'judul' => $judul, 'soals' => $soals,
            'progres' => $progres, 'selesai' => $selesai,
        ]);
    }

    public function siswaSoal(string $kode)
    {
        if (!LatihanSheetPengaturan::tabelAda()) {
            return view('siswa.latihan-sheet', ['perluPembaruan' => true]);
        }
        $siswa = $this->siswaSaya();
        if (!$this->menuAktif($siswa)) {
            return $this->halamanBelumAktif();
        }
        $soal = LatihanSheetSoal::cari($kode, (int) $siswa->kelas_id);
        if (!$soal || !in_array($kode, LatihanSheetPengaturan::soalAktifKode((int) $siswa->kelas_id), true)) {
            return $this->halamanBelumAktif('Soal ini belum diaktifkan guru untuk kelasmu.');
        }
        $progres = LatihanSheetProgres::where('siswa_id', $siswa->id)
            ->where('soal_kode', $kode)->first();
        return view('siswa.latihan-sheet-soal', [
            'soal' => $soal,
            'selTarget' => LatihanSheetSoal::selTarget($soal),
            'progres' => $progres,
        ]);
    }

    public function siswaCek(Request $request, string $kode)
    {
        if (!LatihanSheetPengaturan::tabelAda()) {
            return response()->json(['benar' => false, 'pesan' => 'Latihan belum siap. Beri tahu gurumu.'], 503);
        }
        $siswa = $this->siswaSaya();
        if (!$this->menuAktif($siswa)) {
            return response()->json(['benar' => false, 'pesan' => 'Latihan Sheet belum diaktifkan guru untuk kelasmu.'], 403);
        }
        $soal = LatihanSheetSoal::cari($kode, (int) $siswa->kelas_id);
        if (!$soal || !in_array($kode, LatihanSheetPengaturan::soalAktifKode((int) $siswa->kelas_id), true)) {
            return response()->json(['benar' => false, 'pesan' => 'Soal ini belum diaktifkan guru untuk kelasmu.'], 404);
        }
        $request->validate([
            'rumus' => 'nullable|string|max:200',
            'rumus_sel' => 'nullable|array|max:120',
            'rumus_sel.*' => 'nullable|string|max:200',
        ]);

        $progres = LatihanSheetProgres::firstOrNew([
            'siswa_id' => $siswa->id, 'soal_kode' => $kode,
        ]);
        $progres->percobaan = (int) $progres->percobaan + 1;

        $tabel = LatihanSheetSoal::tabel($soal);
        if ($tabel) {
            // Soal tabel: cek tiap sel target, hasil + fungsi wajib kolomnya.
            $rumusSel = [];
            foreach (($request->input('rumus_sel') ?: []) as $sel => $rumus) {
                $rumusSel[strtoupper(trim((string) $sel))] = trim((string) $rumus);
            }
            $progres->jawaban_terakhir = json_encode($rumusSel);
            // Peta nilai siswa hanya sel data + isian (kunci isian tetap
            // wajib benar sendiri); jawaban sel target hitung tidak masuk
            // peta agar tidak bisa direferensikan jadi progres palsu (butir 8).
            $peta = LatihanSheetSoal::petaDataTabel($tabel);
            $selData = array_keys($peta);
            $hasilSel = [];
            $benarCount = 0;
            $semuaTarget = LatihanSheetSoal::selTargetSemua($soal);
            $selTargetHitung = array_values(array_map(
                fn ($t) => $t['sel'],
                array_filter($semuaTarget, fn ($t) => ($t['jenis'] ?? 'hitung') === 'hitung')
            ));
            foreach ($semuaTarget as $target) {
                $rumus = $rumusSel[$target['sel']] ?? '';
                $benarSel = false;
                $hasil = null;
                if (($target['jenis'] ?? 'hitung') === 'isian') {
                    $ketik = trim(str_replace(['.', ','], ['', '.'], $rumus));
                    $hasil = $rumus === '' ? null : (is_numeric($ketik) ? (float) $ketik : $rumus);
                    $benarSel = $hasil !== null && (is_numeric($target['jawaban']) && is_numeric($hasil)
                        ? abs((float) $hasil - (float) $target['jawaban']) < 0.01
                        : mb_strtolower(trim((string) $hasil)) === mb_strtolower(trim((string) $target['jawaban'])));
                } elseif ($rumus !== '' && str_starts_with($rumus, '=')
                    && !LatihanSheetRumus::mereferensikan($rumus, $selTargetHitung)
                    && LatihanSheetRumus::memakaiFungsi($rumus, $target['fungsi'])
                    && LatihanSheetRumus::fungsiMembungkusSelData($rumus, $target['fungsi'], $selData)) {
                    $hasil = LatihanSheetRumus::nilai($rumus, $peta);
                    if ($hasil !== null) {
                        $benarSel = is_numeric($target['jawaban']) && is_numeric($hasil)
                            ? abs((float) $hasil - (float) $target['jawaban']) < 0.01
                            : mb_strtolower(trim((string) $hasil)) === mb_strtolower(trim((string) $target['jawaban']));
                    }
                }
                if ($benarSel) $benarCount++;
                $hasilSel[$target['sel']] = ['benar' => $benarSel, 'hasil' => $hasil];
            }
            $benar = $benarCount === count($semuaTarget);
            if ($benar && !$progres->selesai) {
                $progres->selesai = true;
                $progres->selesai_at = now();
            }
            $progres->save();
            return response()->json([
                'benar' => $benar,
                'hasil_sel' => $hasilSel,
                'pesan' => $benar
                    ? 'Benar semua. Kerja bagus.'
                    : $benarCount . ' dari ' . count($semuaTarget) . ' sel benar. Sel bertanda silang periksa lagi.',
                'pembahasan' => $benar ? $soal['pembahasan'] : null,
            ]);
        }

        $rumus = trim((string) $request->input('rumus'));
        $progres->jawaban_terakhir = $rumus;

        if (!str_starts_with($rumus, '=')) {
            $progres->save();
            return response()->json(['benar' => false,
                'pesan' => 'Jawaban harus berupa rumus yang diawali tanda =. Contoh: =SUM(B2:B5).']);
        }
        if (!LatihanSheetRumus::memakaiFungsi($rumus, $soal['fungsi'])) {
            $progres->save();
            return response()->json(['benar' => false, 'pesan' => $soal['fungsi']
                ? 'Gunakan fungsi ' . $soal['fungsi'] . ' untuk soal ini.'
                : 'Gunakan alamat sel di rumusmu, jangan mengetik hasil akhirnya.']);
        }
        // Butir 8+28: rumus tidak boleh mereferensikan sel target sendiri,
        // dan fungsi wajib harus membungkus sel data, bukan angka manual.
        $selData = [];
        foreach ($soal['data'] as $i => $baris) $selData[] = 'B' . ($i + 2);
        if (LatihanSheetRumus::mereferensikan($rumus, [LatihanSheetSoal::selTarget($soal)])) {
            $progres->save();
            return response()->json(['benar' => false,
                'pesan' => 'Rumusmu mereferensikan sel target itu sendiri. Gunakan sel data pada tabel soal.']);
        }
        if (!LatihanSheetRumus::fungsiMembungkusSelData($rumus, $soal['fungsi'], $selData)) {
            $progres->save();
            return response()->json(['benar' => false,
                'pesan' => 'Fungsi ' . $soal['fungsi'] . ' harus membungkus sel data pada tabel, bukan angka ketikan manual.']);
        }
        $hasil = LatihanSheetRumus::nilai($rumus, LatihanSheetSoal::petaSel($soal));
        if ($hasil === null) {
            $progres->save();
            return response()->json(['benar' => false,
                'pesan' => 'Rumusmu belum bisa dihitung. Periksa tanda kurung dan alamat selnya.']);
        }
        $benar = is_numeric($soal['hasil']) && is_numeric($hasil)
            ? abs((float) $hasil - (float) $soal['hasil']) < 0.01
            : mb_strtolower(trim((string) $hasil)) === mb_strtolower(trim((string) $soal['hasil']));

        if ($benar && !$progres->selesai) {
            $progres->selesai = true;
            $progres->selesai_at = now();
        }
        $progres->save();

        return response()->json([
            'benar' => $benar,
            'hasil' => $hasil,
            'pesan' => $benar
                ? 'Benar. Kerja bagus.'
                : 'Hasil rumusmu ' . $this->formatHasil($hasil) . ', belum tepat. Coba periksa lagi.',
            'pembahasan' => $benar ? $soal['pembahasan'] : null,
        ]);
    }

    public function siswaPetunjuk(Request $request, string $kode)
    {
        if (!LatihanSheetPengaturan::tabelAda()) {
            return response()->json(['pesan' => 'Latihan belum siap.'], 503);
        }
        $siswa = $this->siswaSaya();
        if (!$this->menuAktif($siswa)) {
            return response()->json(['pesan' => 'Latihan Sheet belum diaktifkan guru untuk kelasmu.'], 403);
        }
        $soal = LatihanSheetSoal::cari($kode, (int) $siswa->kelas_id);
        if (!$soal || !in_array($kode, LatihanSheetPengaturan::soalAktifKode((int) $siswa->kelas_id), true)) {
            return response()->json(['pesan' => 'Soal ini belum diaktifkan guru untuk kelasmu.'], 404);
        }
        $progres = LatihanSheetProgres::firstOrNew([
            'siswa_id' => $siswa->id, 'soal_kode' => $kode,
        ]);
        $ke = min((int) $progres->petunjuk_dipakai + 1, count($soal['petunjuk']));
        $progres->petunjuk_dipakai = $ke;
        $progres->save();
        return response()->json([
            'petunjuk' => $soal['petunjuk'][$ke - 1],
            'ke' => $ke,
            'total' => count($soal['petunjuk']),
        ]);
    }

    protected function formatHasil(mixed $hasil): string
    {
        return is_numeric($hasil)
            ? number_format((float) $hasil, fmod((float) $hasil, 1.0) === 0.0 ? 0 : 2, ',', '.')
            : (string) $hasil;
    }
}
