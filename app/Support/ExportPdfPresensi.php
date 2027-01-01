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

    /**
     * Laporan presensi guru mata pelajaran (keputusan Wahyu 20 Des 2026):
     * satu lembar penuh per kelas, font kecil, margin dimaksimalkan,
     * judul disesuaikan (tidak terlalu besar), tanda tangan + nama guru
     * mata pelajaran di bawah tiap lembar.
     *
     * @param  array  $kelasList  [['nama_kelas'=>string,'rows'=>array,'bulan'=>array], ...]
     *                            rows/bulan sama bentuknya dengan laporan wali bulanan.
     */
    public static function buatPresensiSemuaKelas(array $kelasList, string $namaGuru): string
    {
        if (! $kelasList) {
            $kelasList = [['nama_kelas' => '-', 'rows' => [], 'bulan' => []]];
        }
        $pages = [];
        foreach ($kelasList as $kelas) {
            $pages[] = self::halamanKelasMapel(
                'Rekap Presensi Kelas '.($kelas['nama_kelas'] ?? '-'),
                $kelas['rows'] ?? [],
                array_values($kelas['bulan'] ?? []),
                $namaGuru
            );
        }

        return self::rakitPdf($pages);
    }

    /** Satu lembar penuh satu kelas: seluruh siswa + semua tanggal hari aktif kelas itu. */
    private static function halamanKelasMapel(string $judul, array $rows, array $bulan, string $namaGuru): string
    {
        $margin = 24; // margin dimaksimalkan agar tabel selebar mungkin
        $kanan = self::LEBAR - $margin;
        $lebar = $kanan - $margin;

        // Kop ringkas + judul 11pt (tidak terlalu besar).
        $y = self::TINGGI - $margin;
        $c = "q 44 0 0 45 $margin ".($y - 45)." cm /LogoKiri Do Q\n";
        $c .= 'q 44.2 0 0 45 '.($kanan - 44.2).' '.($y - 45)." cm /LogoKanan Do Q\n";
        $c .= self::teksTengahL('PEMERINTAH KABUPATEN SUMEDANG', $y - 11, 11, true, $margin);
        $c .= self::teksTengahL('DINAS PENDIDIKAN', $y - 23, 11, true, $margin);
        $c .= self::teksTengahL('SMP NEGERI 1 SUMEDANG', $y - 37, 13, true, $margin);
        $c .= self::teksTengahL('Jalan Kebonkol No. 18 Kelurahan Regolwetan Kecamatan Sumedang Selatan 45311', $y - 48, 8, false, $margin);
        $c .= "1.4 w $margin ".($y - 54)." m $kanan ".($y - 54)." l S\n";
        $c .= "0.5 w $margin ".($y - 56.5)." m $kanan ".($y - 56.5)." l S\n";
        $y -= 70;
        $c .= self::teksTengahL(strtoupper($judul), $y, 11, true, $margin);
        $y -= 10;

        $tanggal = [];
        foreach ($bulan as $b) {
            foreach ($b['tanggal'] ?? [] as $t) {
                $tanggal[] = $t;
            }
        }
        // Kolom tetap ramping: No 22 + NISN 62 + Nama 138; rekap 5 x 18.
        $xTanggal = $margin + 222;
        $xRekap = $kanan - 90;
        $wTgl = $tanggal ? ($xRekap - $xTanggal) / count($tanggal) : 0;
        $fontTgl = $wTgl >= 14 ? 7.5 : ($wTgl >= 10 ? 6.5 : ($wTgl >= 7 ? 6 : 4.5));

        $x = [$margin, $margin + 22, $margin + 84, $xTanggal];
        foreach ($tanggal as $i => $_) {
            $x[] = $xTanggal + $wTgl * ($i + 1);
        }
        foreach ([18, 36, 54, 72] as $d) {
            $x[] = $xRekap + $d;
        }
        $x[] = $kanan;

        // Header tiga baris ringkas: BULAN/REKAP, nama bulan, tanggal kecil.
        $h1 = 11;
        $h2 = 11;
        $h3 = 11;
        $tinggiHeader = $h1 + $h2 + $h3;
        $c .= "0.09 0.23 0.39 rg $margin ".($y - $tinggiHeader)." $lebar $tinggiHeader re f 0 g\n";
        $c .= self::teks('No', $x[0], $x[1], $y - $h1 - $h2 - 8, 7.5, true, true, true);
        $c .= self::teks('NISN', $x[1], $x[2], $y - $h1 - $h2 - 8, 7.5, true, true, true);
        $c .= self::teks('Nama Siswa', $x[2], $x[3], $y - $h1 - $h2 - 8, 7.5, true, true, true);
        if ($tanggal) {
            $c .= self::teks('BULAN', $xTanggal, $xRekap, $y - 8.5, 7.5, true, true, true);
        }
        $c .= self::teks('REKAP', $xRekap, $kanan, $y - 8.5, 7.5, true, true, true);
        $xi = $xTanggal;
        foreach ($bulan as $b) {
            $n = count($b['tanggal'] ?? []);
            if (! $n) {
                continue;
            }
            $label = self::labelBulan($b);
            $c .= self::teks($label, $xi, $xi + $wTgl * $n, $y - $h1 - 8.5, $wTgl * $n >= 70 ? 7.5 : ($wTgl * $n >= 45 ? 6.5 : 5.5), true, true, true);
            $xi += $wTgl * $n;
        }
        foreach ($tanggal as $i => $t) {
            $c .= self::teks((string) (int) substr($t, 8, 2), $x[3 + $i] - 4, $x[4 + $i] + 4, $y - $h1 - $h2 - 8, $fontTgl, true, true, true);
        }
        foreach (['H', 'S', 'I', 'D', 'A'] as $i => $k) {
            $c .= self::teks($k, $xRekap + 18 * $i, $xRekap + 18 * ($i + 1), $y - $h1 - $h2 - 8, 7.5, true, true, true);
        }
        $c .= "1 1 1 RG 0.5 w $margin ".($y - $h1)." m $kanan ".($y - $h1)." l S\n";
        $c .= "$xTanggal ".($y - $h1 - $h2)." m $xRekap ".($y - $h1 - $h2)." l S\n";
        $c .= "0 G 0.5 w\n";
        $y -= $tinggiHeader;

        if (! $rows) {
            $c .= self::teks('Belum ada data presensi.', $margin, $kanan, $y - 14, 9, false, true, false);

            return $c.self::tandaTangan($namaGuru, 'Guru Mata Pelajaran', $margin, 58, 26);
        }
        $pemisahBulan = [];
        $akum = 0;
        foreach ($bulan as $b) {
            $akum += count($b['tanggal'] ?? []);
            if ($akum > 0 && $akum < count($tanggal)) {
                $pemisahBulan[] = $xTanggal + $wTgl * $akum;
            }
        }
        // Tinggi baris menyesuaikan agar seluruh siswa satu kelas muat
        // satu lembar, menyisakan ruang tanda tangan di bawah.
        $h = min(11.5, ($y - 76) / count($rows));
        $font = $h >= 10.5 ? 7.5 : 7;
        foreach ($rows as $r) {
            $c .= "0.5 w $margin ".($y - $h)." $lebar $h re S\n";
            foreach ($x as $xx) {
                $c .= "$xx $y m $xx ".($y - $h)." l S\n";
            }
            foreach ($pemisahBulan as $xx) {
                $c .= "0.85 0.1 0.1 RG 1.4 w $xx $y m $xx ".($y - $h)." l S 0 G 0.5 w\n";
            }
            $vals = [(string) $r['no'], (string) $r['nisn'], (string) $r['nama']];
            foreach ($tanggal as $t) {
                $vals[] = $r['status'][$t] ?? '-';
            }
            foreach (['H', 'S', 'I', 'D', 'A'] as $k) {
                $vals[] = (string) ($r['total'][$k] ?? 0);
            }
            foreach ($vals as $i => $val) {
                $isRekap = $i >= count($vals) - 5;
                $isTanggal = $i >= 3 && ! $isRekap;
                if ($isTanggal && $val === 'H') {
                    // Hadir = centang vektor, diskalakan ke tinggi baris.
                    $cx = ($x[$i] + $x[$i + 1]) / 2;
                    $s = min(3, $wTgl / 2.4);
                    $c .= '1 w '.($cx - $s).' '.($y - $h * 0.55).' m '.($cx - $s * 0.3).' '.($y - $h * 0.78)
                        .' l '.($cx + $s * 1.15).' '.($y - $h * 0.22)." l S 0.5 w\n";

                    continue;
                }
                $fontVal = $isTanggal ? $fontTgl + 0.5 : ($i === 2 && strlen($val) > 26 ? 6.5 : $font);
                $c .= self::teks($val, $x[$i] - ($isTanggal ? 4 : 0), $x[$i + 1] + ($isTanggal ? 4 : 0), $y - $h + 3, $fontVal, $isRekap, $i !== 2, false);
            }
            $y -= $h;
        }

        return $c.self::tandaTangan($namaGuru, 'Guru Mata Pelajaran', $margin, 58, 26);
    }

    private static function rakitPdf(array $pages): string
    {
        $objects = [];
        $objects[1] = '<< /Type /Catalog /Pages 2 0 R >>';
        $kids = [];
        foreach ($pages as $i => $_) {
            $kids[] = (7 + $i * 2).' 0 R';
        }
        $objects[2] = '<< /Type /Pages /Kids ['.implode(' ', $kids).'] /Count '.count($pages).' >>';
        $objects[3] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>';
        $objects[4] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>';
        $objects[5] = self::gambar(self::logo('logo-kiri'), 411, 420);
        $objects[6] = self::gambar(self::logo('logo-kanan'), 412, 420);
        foreach ($pages as $i => $stream) {
            $pageObj = 7 + $i * 2;
            $objects[$pageObj] = '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 '.self::LEBAR.' '.self::TINGGI.'] '
                .'/Resources << /Font << /F1 3 0 R /F2 4 0 R >> /XObject << /LogoKiri 5 0 R /LogoKanan 6 0 R >> >> '
                .'/Contents '.($pageObj + 1).' 0 R >>';
            $objects[$pageObj + 1] = self::stream($stream);
        }

        $pdf = "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n";
        $offsets = [];
        ksort($objects);
        foreach ($objects as $num => $body) {
            $offsets[$num] = strlen($pdf);
            $pdf .= $num." 0 obj\n".$body."\nendobj\n";
        }
        $xref = strlen($pdf);
        $count = max(array_keys($objects)) + 1;
        $pdf .= "xref\n0 $count\n0000000000 65535 f \n";
        for ($i = 1; $i < $count; $i++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$i]);
        }

        return $pdf."trailer\n<< /Size $count /Root 1 0 R >>\nstartxref\n$xref\n%%EOF";
    }

    /**
     * Laporan presensi wali kelas (keputusan Wahyu 20 Des 2026):
     * satu lembar penuh per bulan berisi seluruh siswa kelas (32 anak),
     * lembar terakhir rekapan jumlah H/S/I/D/A tiap bulan per siswa,
     * paling bawah blok tanda tangan nama wali kelas.
     * Format presensi mapel ada di buatPresensiSemuaKelas.
     */
    public static function buatPresensiWaliBulanan(string $judul, array $rows, array $bulan, string $namaWali): string
    {
        $bulan = array_values(array_filter($bulan, fn ($b) => ! empty($b['tanggal'])));
        $pages = [];
        foreach ($bulan as $i => $b) {
            $pages[] = self::halamanBulanWali($judul, $b, $rows, $i === 0);
        }
        $pages[] = self::halamanRekapanWali($judul, $rows, $bulan, $namaWali, $pages === []);

        return self::rakitPdf($pages);
    }

    public static function labelBulan(array $b): string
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
            $c .= 'q 62.6 0 0 64 '.self::MARGIN.' '.($y - 64)." cm /LogoKiri Do Q\n";
            $c .= 'q 62.8 0 0 64 '.($kanan - 62.8).' '.($y - 64)." cm /LogoKanan Do Q\n";
            $c .= self::teksTengahL('PEMERINTAH KABUPATEN SUMEDANG', $y - 14, 13, true);
            $c .= self::teksTengahL('DINAS PENDIDIKAN', $y - 30, 13, true);
            $c .= self::teksTengahL('SMP NEGERI 1 SUMEDANG', $y - 48, 16, true);
            $c .= self::teksTengahL('Jalan Kebonkol No. 18 Kelurahan Regolwetan Kecamatan Sumedang Selatan 45311', $y - 63, 9.5, false);
            $c .= '1.6 w '.self::MARGIN.' '.($y - 74)." m $kanan ".($y - 74)." l S\n";
            $c .= '0.5 w '.self::MARGIN.' '.($y - 76.5)." m $kanan ".($y - 76.5)." l S\n";
            $y -= 98;
        }
        $c .= self::teksTengahL(strtoupper($judul), $y, 13, true);

        return [$c, $y - 14];
    }

    /** Jumlah H/S/I/D/A seorang siswa pada tanggal-tanggal tertentu. */
    public static function jumlahStatus(array $row, array $tanggal): array
    {
        $total = ['H' => 0, 'S' => 0, 'I' => 0, 'D' => 0, 'A' => 0];
        foreach ($tanggal as $t) {
            $st = $row['status'][$t] ?? null;
            if (isset($total[$st])) {
                $total[$st]++;
            }
        }

        return $total;
    }

    /** Satu lembar penuh satu bulan: seluruh siswa, tanggal hari aktif bulan itu, rekap bulan itu. */
    private static function halamanBulanWali(string $judul, array $bulan, array $rows, bool $kop): string
    {
        $kanan = self::LEBAR - self::MARGIN;
        [$c, $y] = self::kopDanJudul($judul.' — '.self::labelBulan($bulan), $kop);
        $tanggal = $bulan['tanggal'];
        $xTanggal = self::MARGIN + self::KOLOM_TETAP;
        $xRekap = $kanan - self::KOLOM_REKAP;
        $wTgl = ($xRekap - $xTanggal) / max(1, count($tanggal));
        $fontTgl = $wTgl >= 16 ? 8 : ($wTgl >= 11 ? 7 : 6);

        $x = [self::MARGIN, self::MARGIN + 26, self::MARGIN + 94, $xTanggal];
        foreach ($tanggal as $i => $_) {
            $x[] = $xTanggal + $wTgl * ($i + 1);
        }
        foreach ([22, 44, 66, 88] as $d) {
            $x[] = $xRekap + $d;
        }
        $x[] = $kanan;

        $h1 = 15;
        $h2 = 14;
        $tinggiHeader = $h1 + $h2;
        $c .= '0.09 0.23 0.39 rg '.self::MARGIN.' '.($y - $tinggiHeader).' '.($kanan - self::MARGIN)." $tinggiHeader re f 0 g\n";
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
        $c .= '1 1 1 RG 0.5 w '.self::MARGIN.' '.($y - $h1)." m $kanan ".($y - $h1)." l S 0 G\n";
        $y -= $tinggiHeader;

        if (! $rows) {
            return $c.self::teks('Belum ada data siswa.', self::MARGIN, $kanan, $y - 16, 10, false, true, false);
        }
        // Tinggi baris menyesuaikan agar seluruh siswa muat satu lembar.
        $h = min(13.5, ($y - 40) / count($rows));
        $font = $h >= 12.5 ? 8 : 7.5;
        foreach ($rows as $r) {
            $c .= '0.5 w '.self::MARGIN.' '.($y - $h).' '.($kanan - self::MARGIN)." $h re S\n";
            foreach ($x as $xx) {
                $c .= "$xx $y m $xx ".($y - $h)." l S\n";
            }
            $total = self::jumlahStatus($r, $tanggal);
            $vals = [(string) $r['no'], (string) $r['nisn'], (string) $r['nama']];
            foreach ($tanggal as $t) {
                $vals[] = $r['status'][$t] ?? '-';
            }
            foreach (['H', 'S', 'I', 'D', 'A'] as $k) {
                $vals[] = (string) $total[$k];
            }
            foreach ($vals as $i => $val) {
                $isRekap = $i >= count($vals) - 5;
                $isTanggal = $i >= 3 && ! $isRekap;
                if ($isTanggal && $val === 'H') {
                    $cx = ($x[$i] + $x[$i + 1]) / 2;
                    $c .= '1.1 w '.($cx - 3).' '.($y - $h * 0.55).' m '.($cx - 1).' '.($y - $h * 0.75)
                        .' l '.($cx + 3.5).' '.($y - $h * 0.25)." l S 0.5 w\n";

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
        [$c, $y] = self::kopDanJudul($judul.' — REKAPAN JUMLAH TIAP BULAN', $kop);
        $nBulan = count($bulan);
        // Tiap bulan lima kolom kecil H S I D A; bila bulan terlalu banyak,
        // satu kolom ringkas "H/S/I/D/A" per bulan agar tetap terbaca.
        $ringkas = $nBulan > 6;
        $xBulan = self::MARGIN + self::KOLOM_TETAP;
        $xTotal = $kanan - self::KOLOM_REKAP;
        $wBulan = $nBulan ? ($xTotal - $xBulan) / $nBulan : 0;
        $wSub = $ringkas ? $wBulan : $wBulan / 5;

        $x = [self::MARGIN, self::MARGIN + 26, self::MARGIN + 94, $xBulan];
        for ($i = 0; $i < $nBulan * ($ringkas ? 1 : 5); $i++) {
            $x[] = $xBulan + $wSub * ($i + 1);
        }
        foreach ([22, 44, 66, 88] as $d) {
            $x[] = $xTotal + $d;
        }
        $x[] = $kanan;

        $h1 = 15;
        $h2 = 14;
        $tinggiHeader = $h1 + $h2;
        $c .= '0.09 0.23 0.39 rg '.self::MARGIN.' '.($y - $tinggiHeader).' '.($kanan - self::MARGIN)." $tinggiHeader re f 0 g\n";
        $c .= self::teks('No', $x[0], $x[1], $y - $h1 - 10, 8.5, true, true, true);
        $c .= self::teks('NISN', $x[1], $x[2], $y - $h1 - 10, 8.5, true, true, true);
        $c .= self::teks('Nama Siswa', $x[2], $x[3], $y - $h1 - 10, 8.5, true, true, true);
        if ($ringkas) {
            $c .= self::teks('JUMLAH TIAP BULAN'.($ringkas ? ' (H/S/I/D/A)' : ''), $xBulan, $xTotal, $y - 11, 9, true, true, true);
        }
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
        $c .= '1 1 1 RG 0.5 w '.self::MARGIN.' '.($y - $h1)." m $kanan ".($y - $h1)." l S 0 G\n";
        $y -= $tinggiHeader;

        if (! $rows) {
            $c .= self::teks('Belum ada data presensi.', self::MARGIN, $kanan, $y - 16, 10, false, true, false);

            return $c.self::tandaTangan($namaWali, 'Wali Kelas');
        }
        // Sisakan ruang tanda tangan di paling bawah lembar terakhir.
        $h = min(12.5, ($y - 150) / (count($rows) + 1));
        $font = $h >= 11.5 ? 8 : 7.5;
        $jumlahKelas = [];
        $gambarBaris = function (array $vals, bool $tebal) use (&$c, &$y, $x, $h, $font, $kanan) {
            $c .= '0.5 w '.self::MARGIN.' '.($y - $h).' '.($kanan - self::MARGIN)." $h re S\n";
            foreach ($x as $xx) {
                $c .= "$xx $y m $xx ".($y - $h)." l S\n";
            }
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
                    foreach (['H', 'S', 'I', 'D', 'A'] as $k) {
                        $vals[] = (string) $total[$k];
                    }
                }
            }
            foreach (['H', 'S', 'I', 'D', 'A'] as $k) {
                $vals[] = (string) $totalSemua[$k];
            }
            $gambarBaris($vals, false);
        }
        // Baris jumlah seluruh kelas.
        $vals = ['', '', 'JUMLAH KELAS'];
        $totalKelas = ['H' => 0, 'S' => 0, 'I' => 0, 'D' => 0, 'A' => 0];
        foreach ($bulan as $bi => $b) {
            $total = $jumlahKelas[$bi] ?? ['H' => 0, 'S' => 0, 'I' => 0, 'D' => 0, 'A' => 0];
            foreach ($total as $k => $v) {
                $totalKelas[$k] += $v;
            }
            if ($ringkas) {
                $vals[] = implode('/', $total);
            } else {
                foreach (['H', 'S', 'I', 'D', 'A'] as $k) {
                    $vals[] = (string) $total[$k];
                }
            }
        }
        foreach (['H', 'S', 'I', 'D', 'A'] as $k) {
            $vals[] = (string) $totalKelas[$k];
        }
        $gambarBaris($vals, true);

        return $c.self::tandaTangan($namaWali, 'Wali Kelas');
    }

    /** Blok tanda tangan di kanan bawah halaman terakhir. */
    private static function tandaTangan(string $namaGuru, string $jabatan, float $margin = self::MARGIN, float $yJabatan = 96, float $yNama = 42): string
    {
        $kanan = self::LEBAR - $margin;
        $kiri = $kanan - 220;
        $nama = trim($namaGuru) !== '' ? trim($namaGuru) : '-';
        $c = self::teks($jabatan.',', $kiri, $kanan, $yJabatan, 9.5, false, true, false);
        // Ruang kosong di antara jabatan dan nama untuk tanda tangan basah.
        $c .= self::teks($nama, $kiri, $kanan, $yNama, 9.5, true, true, false);

        return $c;
    }

    private static function teksTengahL(string $t, float $y, float $size, bool $bold, float $margin = self::MARGIN): string
    {
        return self::teks($t, $margin, self::LEBAR - $margin, $y, $size, $bold, true, false);
    }
}
