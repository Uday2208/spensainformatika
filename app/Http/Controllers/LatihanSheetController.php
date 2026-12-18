<?php

namespace App\Http\Controllers;

use App\Models\Kelas;
use App\Models\LatihanSheetPengaturan;
use App\Models\LatihanSheetProgres;
use App\Models\LatihanSheetKelompokKelas;
use App\Models\LatihanSheetSoalKelas;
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

    // ================= GURU =================

    public function guruIndex(Request $request)
    {
        if (!LatihanSheetPengaturan::tabelAda()) {
            return view('guru.latihan-sheet', ['perluPembaruan' => true]);
        }
        $kelasGuru = $this->kelasGuru();
        $kelasId = $request->filled('kelas_id') ? (int) $request->input('kelas_id') : ($kelasGuru->first()->id ?? null);
        if ($kelasId) {
            $this->assertKelasAmpuan($kelasId);
        }
        $kelas = $kelasId ? Kelas::find($kelasId) : null;
        $menuAktif = $kelasId ? LatihanSheetPengaturan::menuAktif($kelasId) : false;
        $soalAktif = $kelasId ? LatihanSheetPengaturan::soalAktifKode($kelasId) : [];
        $soals = LatihanSheetSoal::semua();

        $siswas = collect();
        $progres = [];
        if ($kelasId) {
            $siswas = Siswa::with('user')->where('kelas_id', $kelasId)->get()
                ->sortBy(fn ($s) => mb_strtolower($s->user->name ?? ''))->values();
            foreach (LatihanSheetProgres::whereIn('siswa_id', $siswas->pluck('id'))->get() as $p) {
                $progres[$p->siswa_id][$p->soal_kode] = $p;
            }
        }

        return view('guru.latihan-sheet', [
            'perluPembaruan' => false,
            'kelasGuru' => $kelasGuru, 'kelas' => $kelas, 'kelasId' => $kelasId,
            'menuAktif' => $menuAktif, 'soalAktif' => $soalAktif, 'soals' => $soals,
            'kelompokNonaktif' => $kelasId ? LatihanSheetPengaturan::kelompokNonaktif($kelasId) : [],
            'siswas' => $siswas, 'progres' => $progres,
        ]);
    }

    public function guruToggleMenu(Request $request)
    {
        if (!LatihanSheetPengaturan::tabelAda()) {
            return $this->perluPembaruan();
        }
        $request->validate(['kelas_id' => 'required|integer', 'aktif' => 'required|boolean']);
        $kelasId = (int) $request->input('kelas_id');
        $this->assertKelasAmpuan($kelasId);
        $aktif = $request->boolean('aktif');
        LatihanSheetPengaturan::updateOrCreate(
            ['kelas_id' => $kelasId],
            ['guru_id' => auth()->id(), 'aktif' => $aktif]
        );
        Audit::catat('latihan_sheet_menu', 'latihan_sheet_pengaturans', $kelasId,
            'Menu Latihan Sheet kelas ' . $kelasId . ' ' . ($aktif ? 'diaktifkan' : 'dinonaktifkan'));
        return back()->with('success', $aktif
            ? 'Menu Latihan Sheet aktif untuk kelas ini. Siswa melihat menu Latihan di HP.'
            : 'Menu Latihan Sheet nonaktif untuk kelas ini. Menu Latihan hilang dari HP siswa.');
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
        if (!LatihanSheetSoal::cari($request->input('soal_kode'))) {
            abort(404, 'Soal tidak ditemukan.');
        }
        LatihanSheetSoalKelas::updateOrCreate(
            ['kelas_id' => $kelasId, 'soal_kode' => $request->input('soal_kode')],
            ['aktif' => $request->boolean('aktif')]
        );
        return back()->with('success', 'Pengaturan soal diperbarui.');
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
        LatihanSheetKelompokKelas::updateOrCreate(
            ['kelas_id' => $kelasId, 'kelompok' => $request->input('kelompok')],
            ['aktif' => $request->boolean('aktif')]
        );
        return back()->with('success', 'Pengaturan kelompok diperbarui.');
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

    protected function assertMenuAktif(Siswa $siswa): void
    {
        if (!LatihanSheetPengaturan::menuAktif($siswa->kelas_id)) {
            abort(403, 'Latihan Sheet belum diaktifkan guru untuk kelasmu.');
        }
    }

    public function siswaIndex()
    {
        if (!LatihanSheetPengaturan::tabelAda()) {
            return view('siswa.latihan-sheet', ['perluPembaruan' => true]);
        }
        $siswa = $this->siswaSaya();
        $this->assertMenuAktif($siswa);
        $aktif = LatihanSheetPengaturan::soalAktifKode((int) $siswa->kelas_id);
        $progres = LatihanSheetProgres::where('siswa_id', $siswa->id)
            ->pluck('selesai', 'soal_kode')->all();
        $kelompoks = [];
        foreach (LatihanSheetSoal::kelompok() as $slug => $judul) {
            $soalKelompok = array_values(array_filter(
                LatihanSheetSoal::semua(),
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
        $this->assertMenuAktif($siswa);
        $judul = LatihanSheetSoal::kelompok()[$slug] ?? null;
        if (!$judul) {
            abort(404, 'Kelompok tidak ditemukan.');
        }
        $aktif = LatihanSheetPengaturan::soalAktifKode((int) $siswa->kelas_id);
        $soals = array_values(array_filter(
            LatihanSheetSoal::semua(),
            fn ($x) => LatihanSheetSoal::slugKelompok($x['kelompok']) === $slug
                && in_array($x['kode'], $aktif, true)
        ));
        if (!$soals) {
            abort(404, 'Kelompok ini belum diaktifkan guru untuk kelasmu.');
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
        $this->assertMenuAktif($siswa);
        $soal = LatihanSheetSoal::cari($kode);
        if (!$soal || !in_array($kode, LatihanSheetPengaturan::soalAktifKode((int) $siswa->kelas_id), true)) {
            abort(404, 'Soal tidak tersedia untuk kelasmu.');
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
        $this->assertMenuAktif($siswa);
        $soal = LatihanSheetSoal::cari($kode);
        if (!$soal || !in_array($kode, LatihanSheetPengaturan::soalAktifKode((int) $siswa->kelas_id), true)) {
            abort(404, 'Soal tidak tersedia untuk kelasmu.');
        }
        $request->validate(['rumus' => 'required|string|max:200']);
        $rumus = trim($request->input('rumus'));

        $progres = LatihanSheetProgres::firstOrNew([
            'siswa_id' => $siswa->id, 'soal_kode' => $kode,
        ]);
        $progres->percobaan = (int) $progres->percobaan + 1;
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
        $this->assertMenuAktif($siswa);
        $soal = LatihanSheetSoal::cari($kode);
        if (!$soal || !in_array($kode, LatihanSheetPengaturan::soalAktifKode((int) $siswa->kelas_id), true)) {
            abort(404, 'Soal tidak tersedia untuk kelasmu.');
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
