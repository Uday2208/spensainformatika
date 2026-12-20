<?php

namespace App\Support;

/**
 * Export rekap presensi PDF A4 landscape berkop sekolah.
 * Format tabel: No | NISN | Nama | BULAN (nama bulan di atas tanggal
 * presensi yang kecil) | REKAP H S I D A di kanan.
 * Kolom tanggal = hari aktif (hari yang benar-benar ada presensi).
 */
class ExportPdfPresensi extends ExportPdfSiswa
{
    private const LEBAR = 841.89;   // A4 landscape
    private const TINGGI = 595.28;
    private const MARGIN = 36;
    private const KOLOM_TETAP = 244; // No 26 + NISN 68 + Nama 150
    private const KOLOM_REKAP = 110; // H S I D A, masing-masing 22
    private const MAKS_TANGGAL = 48; // tanggal per halaman agar tetap terbaca

    /**
     * @param array $rows  [['no','nisn','nama','status'=>['Y-m-d'=>'H'|'S'|'I'|'D'|'A'], 'total'=>['H'=>n,'S'=>n,'I'=>n,'D'=>n,'A'=>n]], ...]
     * @param array $bulan [['label'=>'Januari 2027','tanggal'=>['2027-01-05', ...]], ...] hari aktif per bulan
     * $subjudul diterima demi kompatibilitas pemanggil, tidak ditampilkan.
     */
    public static function buatPresensi(string $judul, string $subjudul, array $rows, array $bulan, string $namaGuru = '', string $jabatan = 'Guru Mata Pelajaran'): string
    {
        // Kelompokkan bulan ke halaman: semua bulan tampil berdampingan
        // dalam satu tabel, pindah halaman hanya bila tanggal terlalu padat.
        $setBulan = [];
        $set = [];
        $jumlah = 0;
        foreach ($bulan as $b) {
            $n = count($b['tanggal'] ?? []);
            if ($set && $jumlah + $n > self::MAKS_TANGGAL) {
                $setBulan[] = $set;
                $set = [];
                $jumlah = 0;
            }
            $set[] = $b;
            $jumlah += $n;
        }
        if ($set || !$setBulan) $setBulan[] = $set;

        $pages = [];
        // 22 baris per halaman menyisakan ruang tanda tangan di kanan bawah
        // halaman terakhir tanpa menimpa tabel.
        $chunks = array_chunk($rows, 22) ?: [[]];
        $totalHalaman = count($setBulan) * count($chunks);
        $nomorHalaman = 0;
        foreach ($setBulan as $si => $set) {
            foreach ($chunks as $ci => $chunk) {
                $nomorHalaman++;
                $pages[] = self::halamanPresensi(
                    $judul,
                    $set,
                    $chunk,
                    $si === 0 && $ci === 0,
                    $nomorHalaman === $totalHalaman,
                    $namaGuru,
                    $jabatan
                );
            }
        }

        return self::rakitPdf($pages);
    }

    private static function rakitPdf(array $pages): string
    {
        $objects = [];
        $objects[1] = '<< /Type /Catalog /Pages 2 0 R >>';
        $kids = [];
        foreach ($pages as $i => $_) $kids[] = (7 + $i * 2) . ' 0 R';
        $objects[2] = '<< /Type /Pages /Kids [' . implode(' ', $kids) . '] /Count ' . count($pages) . ' >>';
        $objects[3] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>';
        $objects[4] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>';
        $objects[5] = self::gambar(self::logo('logo-kiri'), 411, 420);
        $objects[6] = self::gambar(self::logo('logo-kanan'), 412, 420);
        foreach ($pages as $i => $stream) {
            $pageObj = 7 + $i * 2;
            $objects[$pageObj] = '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 ' . self::LEBAR . ' ' . self::TINGGI . '] '
                . '/Resources << /Font << /F1 3 0 R /F2 4 0 R >> /XObject << /LogoKiri 5 0 R /LogoKanan 6 0 R >> >> '
                . '/Contents ' . ($pageObj + 1) . ' 0 R >>';
            $objects[$pageObj + 1] = self::stream($stream);
        }

        $pdf = "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n";
        $offsets = [];
        ksort($objects);
        foreach ($objects as $num => $body) {
            $offsets[$num] = strlen($pdf);
            $pdf .= $num . " 0 obj\n" . $body . "\nendobj\n";
        }
        $xref = strlen($pdf);
        $count = max(array_keys($objects)) + 1;
        $pdf .= "xref\n0 $count\n0000000000 65535 f \n";
        for ($i = 1; $i < $count; $i++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$i]);
        }
        return $pdf . "trailer\n<< /Size $count /Root 1 0 R >>\nstartxref\n$xref\n%%EOF";
    }

    /**
     * Laporan presensi wali kelas (keputusan Wahyu 20 Des 2026):
     * satu lembar penuh per bulan berisi seluruh siswa kelas (32 anak),
     * lembar terakhir rekapan jumlah H/S/I/D/A tiap bulan per siswa,
     * paling bawah blok tanda tangan nama wali kelas.
     * Format presensi kelas/mapel (buatPresensi) tidak diubah.
     */
    public static function buatPresensiWaliBulanan(string $judul, array $rows, array $bulan, string $namaWali): string
    {
        $bulan = array_values(array_filter($bulan, fn ($b) => !empty($b['tanggal'])));
        $pages = [];
        foreach ($bulan as $i => $b) {
            $pages[] = self::halamanBulanWali($judul, $b, $rows, $i === 0);
        }
        $pages[] = self::halamanRekapanWali($judul, $rows, $bulan, $namaWali, $pages === []);

        return self::rakitPdf($pages);
    }

    private static function labelBulan(array $b): string
    {
        return strtr(strtoupper($b['label'] ?? ''), [
            'JANUARY' => 'JANUARI', 'FEBRUARY' => 'FEBRUARI', 'MARCH' => 'MARET',
            'APRIL' => 'APRIL', 'MAY' => 'MEI', 'JUNE' => 'JUNI', 'JULY' => 'JULI',
            'AUGUST' => 'AGUSTUS', 'SEPTEMBER' => 'SEPTEMBER', 'OCTOBER' => 'OKTOBER',
            'NOVEMBER' => 'NOVEMBER', 'DECEMBER' => 'DESEMBER',
        ]);
    }

    /** Kop sekolah + judul; mengembalikan [stream, y di bawah judul]. */
    private static function kopDanJudul(string $judul, bool $kop): array
    {
        $kanan = self::LEBAR - self::MARGIN;
        $c = '';
        $y = self::TINGGI - 36;
        if ($kop) {
            $c .= "q 62.6 0 0 64 " . self::MARGIN . " " . ($y - 64) . " cm /LogoKiri Do Q\n";
            $c .= "q 62.8 0 0 64 " . ($kanan - 62.8) . " " . ($y - 64) . " cm /LogoKanan Do Q\n";
            $c .= self::teksTengahL('PEMERINTAH KABUPATEN SUMEDANG', $y - 14, 13, true);
            $c .= self::teksTengahL('DINAS PENDIDIKAN', $y - 30, 13, true);
            $c .= self::teksTengahL('SMP NEGERI 1 SUMEDANG', $y - 48, 16, true);
            $c .= self::teksTengahL('Jalan Kebonkol No. 18 Kelurahan Regolwetan Kecamatan Sumedang Selatan 45311', $y - 63, 9.5, false);
            $c .= "1.6 w " . self::MARGIN . " " . ($y - 74) . " m $kanan " . ($y - 74) . " l S\n";
            $c .= "0.5 w " . self::MARGIN . " " . ($y - 76.5) . " m $kanan " . ($y - 76.5) . " l S\n";
            $y -= 98;
        }
        $c .= self::teksTengahL(strtoupper($judul), $y, 13, true);

        return [$c, $y - 14];
    }

    /** Jumlah H/S/I/D/A seorang siswa pada tanggal-tanggal tertentu. */
    private static function jumlahStatus(array $row, array $tanggal): array
    {
        $total = ['H' => 0, 'S' => 0, 'I' => 0, 'D' => 0, 'A' => 0];
        foreach ($tanggal as $t) {
            $st = $row['status'][$t] ?? null;
            if (isset($total[$st])) $total[$st]++;
        }

        return $total;
    }

    /** Satu lembar penuh satu bulan: seluruh siswa, tanggal hari aktif bulan itu, rekap bulan itu. */
    private static function halamanBulanWali(string $judul, array $bulan, array $rows, bool $kop): string
    {
        $kanan = self::LEBAR - self::MARGIN;
        [$c, $y] = self::kopDanJudul($judul . ' — ' . self::labelBulan($bulan), $kop);
        $tanggal = $bulan['tanggal'];
        $xTanggal = self::MARGIN + self::KOLOM_TETAP;
        $xRekap = $kanan - self::KOLOM_REKAP;
        $wTgl = ($xRekap - $xTanggal) / max(1, count($tanggal));
        $fontTgl = $wTgl >= 16 ? 8 : ($wTgl >= 11 ? 7 : 6);

        $x = [self::MARGIN, self::MARGIN + 26, self::MARGIN + 94, $xTanggal];
        foreach ($tanggal as $i => $_) $x[] = $xTanggal + $wTgl * ($i + 1);
        foreach ([22, 44, 66, 88] as $d) $x[] = $xRekap + $d;
        $x[] = $kanan;

        $h1 = 15; $h2 = 14;
        $tinggiHeader = $h1 + $h2;
        $c .= "0.09 0.23 0.39 rg " . self::MARGIN . " " . ($y - $tinggiHeader) . " " . ($kanan - self::MARGIN) . " $tinggiHeader re f 0 g\n";
        $c .= self::teks('No', $x[0], $x[1], $y - $h1 - 10, 8.5, true, true, true);
        $c .= self::teks('NISN', $x[1], $x[2], $y - $h1 - 10, 8.5, true, true, true);
        $c .= self::teks('Nama Siswa', $x[2], $x[3], $y - $h1 - 10, 8.5, true, true, true);
        $c .= self::teks('TANGGAL', $xTanggal, $xRekap, $y - 11, 9, true, true, true);
        $c .= self::teks('REKAP BULAN INI', $xRekap, $kanan, $y - 11, 8, true, true, true);
        foreach ($tanggal as $i => $t) {
            $c .= self::teks((string) (int) substr($t, 8, 2), $x[3 + $i], $x[4 + $i], $y - $h1 - 10, $fontTgl, true, true, true);
        }
        foreach (['H', 'S', 'I', 'D', 'A'] as $i => $k) {
            $c .= self::teks($k, $xRekap + 22 * $i, $xRekap + 22 * ($i + 1), $y - $h1 - 10, 8.5, true, true, true);
        }
        $c .= "1 1 1 RG 0.5 w " . self::MARGIN . " " . ($y - $h1) . " m $kanan " . ($y - $h1) . " l S 0 G\n";
        $y -= $tinggiHeader;

        if (!$rows) {
            return $c . self::teks('Belum ada data siswa.', self::MARGIN, $kanan, $y - 16, 10, false, true, false);
        }
        // Tinggi baris menyesuaikan agar seluruh siswa muat satu lembar.
        $h = min(13.5, ($y - 40) / count($rows));
        $font = $h >= 12.5 ? 8 : 7.5;
        foreach ($rows as $r) {
            $c .= "0.5 w " . self::MARGIN . " " . ($y - $h) . " " . ($kanan - self::MARGIN) . " $h re S\n";
            foreach ($x as $xx) $c .= "$xx $y m $xx " . ($y - $h) . " l S\n";
            $total = self::jumlahStatus($r, $tanggal);
            $vals = [(string) $r['no'], (string) $r['nisn'], (string) $r['nama']];
            foreach ($tanggal as $t) $vals[] = $r['status'][$t] ?? '-';
            foreach (['H', 'S', 'I', 'D', 'A'] as $k) $vals[] = (string) $total[$k];
            foreach ($vals as $i => $val) {
                $isRekap = $i >= count($vals) - 5;
                $isTanggal = $i >= 3 && !$isRekap;
                if ($isTanggal && $val === 'H') {
                    $cx = ($x[$i] + $x[$i + 1]) / 2;
                    $c .= "1.1 w " . ($cx - 3) . " " . ($y - $h * 0.55) . " m " . ($cx - 1) . " " . ($y - $h * 0.75)
                        . " l " . ($cx + 3.5) . " " . ($y - $h * 0.25) . " l S 0.5 w\n";
                    continue;
                }
                $c .= self::teks($val, $x[$i], $x[$i + 1], $y - $h + 3.5, $isTanggal ? $fontTgl + 0.5 : $font, $isRekap, $i !== 2, false);
            }
            $y -= $h;
        }

        return $c;
    }

    /** Lembar terakhir: rekapan jumlah H/S/I/D/A tiap bulan per siswa + tanda tangan wali kelas. */
    private static function halamanRekapanWali(string $judul, array $rows, array $bulan, string $namaWali, bool $kop): string
    {
        $kanan = self::LEBAR - self::MARGIN;
        [$c, $y] = self::kopDanJudul($judul . ' — REKAPAN JUMLAH TIAP BULAN', $kop);
        $nBulan = count($bulan);
        // Tiap bulan lima kolom kecil H S I D A; bila bulan terlalu banyak,
        // satu kolom ringkas "H/S/I/D/A" per bulan agar tetap terbaca.
        $ringkas = $nBulan > 6;
        $xBulan = self::MARGIN + self::KOLOM_TETAP;
        $xTotal = $kanan - self::KOLOM_REKAP;
        $wBulan = $nBulan ? ($xTotal - $xBulan) / $nBulan : 0;
        $wSub = $ringkas ? $wBulan : $wBulan / 5;

        $x = [self::MARGIN, self::MARGIN + 26, self::MARGIN + 94, $xBulan];
        for ($i = 0; $i < $nBulan * ($ringkas ? 1 : 5); $i++) $x[] = $xBulan + $wSub * ($i + 1);
        foreach ([22, 44, 66, 88] as $d) $x[] = $xTotal + $d;
        $x[] = $kanan;

        $h1 = 15; $h2 = 14;
        $tinggiHeader = $h1 + $h2;
        $c .= "0.09 0.23 0.39 rg " . self::MARGIN . " " . ($y - $tinggiHeader) . " " . ($kanan - self::MARGIN) . " $tinggiHeader re f 0 g\n";
        $c .= self::teks('No', $x[0], $x[1], $y - $h1 - 10, 8.5, true, true, true);
        $c .= self::teks('NISN', $x[1], $x[2], $y - $h1 - 10, 8.5, true, true, true);
        $c .= self::teks('Nama Siswa', $x[2], $x[3], $y - $h1 - 10, 8.5, true, true, true);
        if ($ringkas) $c .= self::teks('JUMLAH TIAP BULAN' . ($ringkas ? ' (H/S/I/D/A)' : ''), $xBulan, $xTotal, $y - 11, 9, true, true, true);
        $c .= self::teks('TOTAL', $xTotal, $kanan, $y - 11, 9, true, true, true);
        foreach ($bulan as $bi => $b) {
            $label = self::labelBulan($b);
            if ($ringkas) {
                $c .= self::teks($label, $xBulan + $wBulan * $bi, $xBulan + $wBulan * ($bi + 1), $y - $h1 - 10, 6.5, true, true, true);
            } else {
                // Nama bulan di baris atas menggantikan judul kelompok bila sempit.
                $c .= self::teks($label, $xBulan + $wBulan * $bi, $xBulan + $wBulan * ($bi + 1), $y - 11, $wBulan >= 75 ? 8 : 6.5, true, true, true);
                foreach (['H', 'S', 'I', 'D', 'A'] as $i => $k) {
                    $xx = $xBulan + $wBulan * $bi + $wSub * $i;
                    $c .= self::teks($k, $xx, $xx + $wSub, $y - $h1 - 10, 7.5, true, true, true);
                }
            }
        }
        foreach (['H', 'S', 'I', 'D', 'A'] as $i => $k) {
            $c .= self::teks($k, $xTotal + 22 * $i, $xTotal + 22 * ($i + 1), $y - $h1 - 10, 8.5, true, true, true);
        }
        $c .= "1 1 1 RG 0.5 w " . self::MARGIN . " " . ($y - $h1) . " m $kanan " . ($y - $h1) . " l S 0 G\n";
        $y -= $tinggiHeader;

        if (!$rows) {
            $c .= self::teks('Belum ada data presensi.', self::MARGIN, $kanan, $y - 16, 10, false, true, false);

            return $c . self::tandaTangan($namaWali, 'Wali Kelas');
        }
        // Sisakan ruang tanda tangan di paling bawah lembar terakhir.
        $h = min(12.5, ($y - 150) / (count($rows) + 1));
        $font = $h >= 11.5 ? 8 : 7.5;
        $jumlahKelas = [];
        $gambarBaris = function (array $vals, bool $tebal) use (&$c, &$y, $x, $h, $font, $kanan) {
            $c .= "0.5 w " . self::MARGIN . " " . ($y - $h) . " " . ($kanan - self::MARGIN) . " $h re S\n";
            foreach ($x as $xx) $c .= "$xx $y m $xx " . ($y - $h) . " l S\n";
            foreach ($vals as $i => $val) {
                $c .= self::teks((string) $val, $x[$i], $x[$i + 1], $y - $h + 3.5, strlen((string) $val) >= 4 && $i >= 3 ? 6.5 : $font, $tebal || $i >= count($vals) - 5, $i !== 2, false);
            }
            $y -= $h;
        };
        foreach ($rows as $r) {
            $vals = [(string) $r['no'], (string) $r['nisn'], (string) $r['nama']];
            $totalSemua = ['H' => 0, 'S' => 0, 'I' => 0, 'D' => 0, 'A' => 0];
            foreach ($bulan as $bi => $b) {
                $total = self::jumlahStatus($r, $b['tanggal']);
                foreach ($total as $k => $v) {
                    $totalSemua[$k] += $v;
                    $jumlahKelas[$bi][$k] = ($jumlahKelas[$bi][$k] ?? 0) + $v;
                }
                if ($ringkas) {
                    $vals[] = implode('/', $total);
                } else {
                    foreach (['H', 'S', 'I', 'D', 'A'] as $k) $vals[] = (string) $total[$k];
                }
            }
            foreach (['H', 'S', 'I', 'D', 'A'] as $k) $vals[] = (string) $totalSemua[$k];
            $gambarBaris($vals, false);
        }
        // Baris jumlah seluruh kelas.
        $vals = ['', '', 'JUMLAH KELAS'];
        $totalKelas = ['H' => 0, 'S' => 0, 'I' => 0, 'D' => 0, 'A' => 0];
        foreach ($bulan as $bi => $b) {
            $total = $jumlahKelas[$bi] ?? ['H' => 0, 'S' => 0, 'I' => 0, 'D' => 0, 'A' => 0];
            foreach ($total as $k => $v) $totalKelas[$k] += $v;
            if ($ringkas) {
                $vals[] = implode('/', $total);
            } else {
                foreach (['H', 'S', 'I', 'D', 'A'] as $k) $vals[] = (string) $total[$k];
            }
        }
        foreach (['H', 'S', 'I', 'D', 'A'] as $k) $vals[] = (string) $totalKelas[$k];
        $gambarBaris($vals, true);

        return $c . self::tandaTangan($namaWali, 'Wali Kelas');
    }

    private static function halamanPresensi(string $judul, array $setBulan, array $rows, bool $kop, bool $terakhir, string $namaGuru, string $jabatan): string
    {
        $kanan = self::LEBAR - self::MARGIN;
        $c = '';
        $y = self::TINGGI - 36;
        if ($kop) {
            $c .= "q 62.6 0 0 64 " . self::MARGIN . " " . ($y - 64) . " cm /LogoKiri Do Q\n";
            $c .= "q 62.8 0 0 64 " . ($kanan - 62.8) . " " . ($y - 64) . " cm /LogoKanan Do Q\n";
            $c .= self::teksTengahL('PEMERINTAH KABUPATEN SUMEDANG', $y - 14, 13, true);
            $c .= self::teksTengahL('DINAS PENDIDIKAN', $y - 30, 13, true);
            $c .= self::teksTengahL('SMP NEGERI 1 SUMEDANG', $y - 48, 16, true);
            $c .= self::teksTengahL('Jalan Kebonkol No. 18 Kelurahan Regolwetan Kecamatan Sumedang Selatan 45311', $y - 63, 9.5, false);
            $c .= "1.6 w " . self::MARGIN . " " . ($y - 74) . " m $kanan " . ($y - 74) . " l S\n";
            $c .= "0.5 w " . self::MARGIN . " " . ($y - 76.5) . " m $kanan " . ($y - 76.5) . " l S\n";
            $y -= 98;
        }
        $c .= self::teksTengahL(strtoupper($judul), $y, 13, true);
        $y -= 14;

        // Semua tanggal hari aktif dari bulan-bulan di halaman ini.
        $tanggal = [];
        foreach ($setBulan as $b) {
            foreach ($b['tanggal'] ?? [] as $t) $tanggal[] = $t;
        }
        $xTanggal = self::MARGIN + self::KOLOM_TETAP;
        $xRekap = $kanan - self::KOLOM_REKAP;
        $wTgl = $tanggal ? ($xRekap - $xTanggal) / count($tanggal) : 0;
        $fontTgl = $wTgl >= 16 ? 8 : ($wTgl >= 11 ? 7 : 6);

        // Batas kolom: No | NISN | Nama | tanggal... | H S I D A
        $x = [self::MARGIN, self::MARGIN + 26, self::MARGIN + 94, $xTanggal];
        foreach ($tanggal as $i => $_) $x[] = $xTanggal + $wTgl * ($i + 1);
        foreach ([22, 44, 66, 88] as $d) $x[] = $xRekap + $d;
        $x[] = $kanan;

        // Header tiga baris: BULAN/REKAP, nama bulan, tanggal kecil.
        $h1 = 15; $h2 = 15; $h3 = 14;
        $tinggiHeader = $h1 + $h2 + $h3;
        $c .= "0.09 0.23 0.39 rg " . self::MARGIN . " " . ($y - $tinggiHeader) . " " . ($kanan - self::MARGIN) . " $tinggiHeader re f 0 g\n";
        $c .= self::teks('No', $x[0], $x[1], $y - $h1 - $h2 - 10, 8.5, true, true, true);
        $c .= self::teks('NISN', $x[1], $x[2], $y - $h1 - $h2 - 10, 8.5, true, true, true);
        $c .= self::teks('Nama Siswa', $x[2], $x[3], $y - $h1 - $h2 - 10, 8.5, true, true, true);
        if ($tanggal) $c .= self::teks('BULAN', $xTanggal, $xRekap, $y - 11, 9, true, true, true);
        $c .= self::teks('REKAP', $xRekap, $kanan, $y - 11, 9, true, true, true);
        // Baris 2: nama bulan membentang selebar tanggalnya
        $xi = $xTanggal;
        foreach ($setBulan as $b) {
            $n = count($b['tanggal'] ?? []);
            if (!$n) continue;
            // Nama bulan selalu Bahasa Indonesia, apa pun locale pemanggil.
            $label = strtr(strtoupper($b['label'] ?? ''), [
                'JANUARY' => 'JANUARI', 'FEBRUARY' => 'FEBRUARI', 'MARCH' => 'MARET',
                'APRIL' => 'APRIL', 'MAY' => 'MEI', 'JUNE' => 'JUNI', 'JULY' => 'JULI',
                'AUGUST' => 'AGUSTUS', 'SEPTEMBER' => 'SEPTEMBER', 'OCTOBER' => 'OKTOBER',
                'NOVEMBER' => 'NOVEMBER', 'DECEMBER' => 'DESEMBER',
            ]);
            $c .= self::teks($label, $xi, $xi + $wTgl * $n, $y - $h1 - 11, $wTgl * $n >= 70 ? 8.5 : 7, true, true, true);
            $xi += $wTgl * $n;
        }
        // Baris 3: tanggal kecil + H S I D A
        foreach ($tanggal as $i => $t) {
            $c .= self::teks((string) (int) substr($t, 8, 2), $x[3 + $i], $x[4 + $i], $y - $h1 - $h2 - 10, $fontTgl, true, true, true);
        }
        foreach (['H', 'S', 'I', 'D', 'A'] as $i => $k) {
            $c .= self::teks($k, $xRekap + 22 * $i, $xRekap + 22 * ($i + 1), $y - $h1 - $h2 - 10, 8.5, true, true, true);
        }
        $c .= "1 1 1 RG 0.5 w " . self::MARGIN . " " . ($y - $h1) . " m $kanan " . ($y - $h1) . " l S\n";
        $c .= "$xTanggal " . ($y - $h1 - $h2) . " m $xRekap " . ($y - $h1 - $h2) . " l S\n";
        $c .= "0 G 0.5 w\n";
        $y -= $tinggiHeader;

        if (!$rows) {
            $c .= self::teks('Belum ada data presensi.', self::MARGIN, $kanan, $y - 16, 10, false, true, false);
            if ($terakhir) $c .= self::tandaTangan($namaGuru, $jabatan);
            return $c;
        }
        $pemisahBulan = [];
        $akum = 0;
        foreach ($setBulan as $b) {
            $akum += count($b['tanggal'] ?? []);
            if ($akum > 0 && $akum < count($tanggal)) $pemisahBulan[] = $xTanggal + $wTgl * $akum;
        }
        foreach ($rows as $r) {
            $h = 13.5;
            $c .= "0.5 w " . self::MARGIN . " " . ($y - $h) . " " . ($kanan - self::MARGIN) . " $h re S\n";
            foreach ($x as $xx) $c .= "$xx $y m $xx " . ($y - $h) . " l S\n";
            foreach ($pemisahBulan as $xx) {
                $c .= "0.85 0.1 0.1 RG 1.6 w $xx $y m $xx " . ($y - $h) . " l S 0 G 0.5 w\n";
            }
            $vals = [(string) $r['no'], (string) $r['nisn'], (string) $r['nama']];
            foreach ($tanggal as $t) $vals[] = $r['status'][$t] ?? '-';
            foreach (['H', 'S', 'I', 'D', 'A'] as $k) $vals[] = (string) ($r['total'][$k] ?? 0);
            foreach ($vals as $i => $val) {
                $isRekap = $i >= count($vals) - 5;
                $isTanggal = $i >= 3 && !$isRekap;
                if ($isTanggal && $val === 'H') {
                    // Hadir = centang, digambar garis vektor (√ tidak ada di Helvetica WinAnsi).
                    $cx = ($x[$i] + $x[$i + 1]) / 2;
                    $c .= "1.1 w " . ($cx - 3) . " " . ($y - 7.5) . " m " . ($cx - 1) . " " . ($y - 10)
                        . " l " . ($cx + 3.5) . " " . ($y - 3.5) . " l S 0.5 w\n";
                    continue;
                }
                $c .= self::teks($val, $x[$i], $x[$i + 1], $y - 10, $isTanggal ? $fontTgl + 0.5 : 8, $isRekap, $i !== 2, false);
            }
            $y -= $h;
        }
        if ($terakhir) $c .= self::tandaTangan($namaGuru, $jabatan);
        return $c;
    }

    /** Blok tanda tangan di kanan bawah halaman terakhir. */
    private static function tandaTangan(string $namaGuru, string $jabatan): string
    {
        $kanan = self::LEBAR - self::MARGIN;
        $kiri = $kanan - 220;
        $nama = trim($namaGuru) !== '' ? trim($namaGuru) : '-';
        $c = self::teks($jabatan . ',', $kiri, $kanan, 96, 10, false, true, false);
        // Ruang kosong di antara jabatan dan nama untuk tanda tangan basah.
        $c .= self::teks($nama, $kiri, $kanan, 42, 10, true, true, false);
        return $c;
    }

    private static function teksTengahL(string $t, float $y, float $size, bool $bold): string
    {
        return self::teks($t, self::MARGIN, self::LEBAR - self::MARGIN, $y, $size, $bold, true, false);
    }
}
