<?php

namespace App\Http\Controllers;

use App\Models\LatihanSheetPengaturan;
use App\Models\LatihanSheetProgres;
use App\Models\Siswa;
use App\Support\LatihanSheetRumus;
use App\Support\LatihanSheetSoal;
use App\Http\Controllers\Concerns\FormatHasilLatihan;
use Illuminate\Http\Request;

/**
 * Sisi siswa Latihan Sheet, diekstrak dari LatihanSheetController
 * (anti-slop tahap 14) tanpa mengubah perilaku/route/nama route.
 */
class LatihanSheetSiswaController extends Controller
{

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
        // Soal berikutnya dalam kelompok/tema yang sama (aktif untuk kelas).
        $aktif = LatihanSheetPengaturan::soalAktifKode((int) $siswa->kelas_id);
        $sekelompok = array_values(array_filter(
            LatihanSheetSoal::semua((int) $siswa->kelas_id),
            fn ($x) => $x['kelompok'] === $soal['kelompok'] && in_array($x['kode'], $aktif, true)
        ));
        $soalBerikutnya = null;
        foreach ($sekelompok as $i => $x) {
            if ($x['kode'] === $kode && isset($sekelompok[$i + 1])) {
                $soalBerikutnya = $sekelompok[$i + 1];
            }
        }
        return view('siswa.latihan-sheet-soal', [
            'soal' => $soal,
            'selTarget' => LatihanSheetSoal::selTarget($soal),
            'progres' => $progres,
            'soalBerikutnya' => $soalBerikutnya,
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
            // Isian Siswa bebas (tanpa kunci, termasuk soal lama yang
            // kuncinya terisi sebagian): ketikan siswa sendiri masuk
            // peta agar rumus Perhitungan yang merujuknya bisa dihitung
            // dan kunci Perhitungan dihitung dari isian itu. Isian bebas
            // tidak ada di selTargetSemua, jadi tidak dinilai/dihitung.
            $isianBebas = LatihanSheetSoal::kolomIsianBebas($tabel);
            foreach ($tabel['kolom'] as $ki => $kolom) {
                if (!isset($isianBebas[$ki])) continue;
                foreach ($tabel['baris'] as $bi => $baris) {
                    $sel = LatihanSheetSoal::hurufKolom($ki) . ($bi + 2);
                    $ketik = trim(str_replace(['.', ','], ['', '.'], (string) ($rumusSel[$sel] ?? '')));
                    if ($ketik !== '') $peta[$sel] = is_numeric($ketik) ? (float) $ketik : ($rumusSel[$sel] ?? '');
                }
            }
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
                    // Kunci Perhitungan yang merujuk isian bebas siswa
                    // dihitung dari rumus contoh guru + ketikan siswa.
                    $kunci = $target['jawaban'] ?? LatihanSheetRumus::nilai((string) ($target['rumus'] ?? ''), $peta);
                    if ($hasil !== null && $kunci !== null) {
                        $benarSel = is_numeric($kunci) && is_numeric($hasil)
                            ? abs((float) $hasil - (float) $kunci) < 0.01
                            : mb_strtolower(trim((string) $hasil)) === mb_strtolower(trim((string) $kunci));
                    }
                    // Kunci guru bisa lebih sempit dari kolom isian bebas
                    // (mis. kunci B2:E2, ulangan B2:F2): rumus siswa yang
                    // mencakup semua isian bebas tetap benar.
                    if (!$benarSel && $hasil !== null
                        && LatihanSheetSoal::rumusMencakupIsianBebas($tabel, $target, $rumus)) {
                        $benarSel = true;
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
                    ? ((int) $progres->petunjuk_dipakai > 0 ? 'Benar dengan petunjuk. Kerja bagus.' : 'Benar semua. Kerja bagus.')
                    : $benarCount . ' dari ' . count($semuaTarget) . ' sel benar. Sel bertanda silang periksa lagi.',
                'pembahasan' => $benar ? $soal['pembahasan'] : null,
                'benar_dengan_petunjuk' => $benar && (int) $progres->petunjuk_dipakai > 0,
                'petunjuk_dipakai' => (int) $progres->petunjuk_dipakai,
            ]);
        }

        $rumus = trim((string) $request->input('rumus'));
        $progres->jawaban_terakhir = $rumus;

        if (!str_starts_with($rumus, '=')) {
            $progres->save();
            return response()->json(['benar' => false,
                'pesan' => 'Jawaban harus berupa rumus yang diawali tanda =, ditulis memakai alamat sel pada tabel soal.']);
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
                ? ((int) $progres->petunjuk_dipakai > 0 ? 'Benar dengan petunjuk. Kerja bagus.' : 'Benar. Kerja bagus.')
                : 'Hasil rumusmu ' . $this->formatHasil($hasil) . ', belum tepat. Coba periksa lagi.',
            'pembahasan' => $benar ? $soal['pembahasan'] : null,
            'benar_dengan_petunjuk' => $benar && (int) $progres->petunjuk_dipakai > 0,
            'petunjuk_dipakai' => (int) $progres->petunjuk_dipakai,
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
        $petunjuk = LatihanSheetSoal::petunjukBertahap($soal);
        $ke = min((int) $progres->petunjuk_dipakai + 1, count($petunjuk));
        $progres->petunjuk_dipakai = $ke;
        $progres->save();
        return response()->json([
            'petunjuk' => $petunjuk[$ke - 1],
            'ke' => $ke,
            'total' => count($petunjuk),
            'petunjuk_dipakai' => $ke,
            'habis' => $ke >= count($petunjuk),
        ]);
    }

}
