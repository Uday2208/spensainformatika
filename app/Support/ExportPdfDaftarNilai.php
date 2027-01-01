<?php

namespace App\Support;

/**
 * Export Daftar Nilai PDF A4 landscape berkop sekolah, format contoh
 * Daftar Nilai: No | NISN | Nama | FORMATIF (TP per Lingkup Materi)
 * | SUMATIF LINGKUP MATERI | SUMATIF AKHIR SEMESTER.
 */
class ExportPdfDaftarNilai extends ExportPdfSiswa
{
    private const LEBAR = 841.89;

    private const TINGGI = 595.28;

    private const MARGIN = 36;

    /**
     * @param  array  $lingkups  [['id','nama','tps'=>[['id','label'],...]], ...]
     * @param  array  $rows  [['no','nisn','nama','formatif'=>[tpId=>nilai],
     *                       'sumatif'=>[babId=>nilai],'sas'=>nilai], ...]
     */
    public static function buatDaftarNilai(string $namaKelas, string $periodeLabel, string $namaGuru, array $lingkups, array $rows): string
    {
        $chunks = array_chunk($rows, 24) ?: [[]];
        $pages = [];
        foreach ($chunks as $i => $chunk) {
            $pages[] = self::halamanDaftarNilai($namaKelas, $periodeLabel, $namaGuru, $lingkups, $chunk, $i === 0, $i === count($chunks) - 1);
        }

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

    private static function halamanDaftarNilai(string $namaKelas, string $periodeLabel, string $namaGuru, array $lingkups, array $rows, bool $kop, bool $terakhir): string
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
        $c .= self::teksTengahL('DAFTAR NILAI', $y, 13, true);
        $y -= 15;
        $c .= self::teks('KELAS : '.$namaKelas, self::MARGIN, 320, $y, 10, false, false, false);
        $c .= self::teks('PERIODE : '.$periodeLabel, 330, $kanan, $y, 10, false, false, false);
        $y -= 14;
        $c .= self::teks('MATA PELAJARAN : Informatika', self::MARGIN, 320, $y, 10, false, false, false);
        $y -= 10;

        // Geometri kolom nilai.
        $jumlahTp = 0;
        foreach ($lingkups as $lm) {
            $jumlahTp += max(1, count($lm['tps'] ?? []));
        }
        $jumlahNilai = $jumlahTp + count($lingkups) + 1; // TP + LM sumatif + SAS
        $tetap = 24 + 62 + 130;
        $lebarNilai = max(20.0, min(34.0, ($kanan - self::MARGIN - $tetap) / max(1, $jumlahNilai)));
        $fontNilai = $lebarNilai < 26 ? 6.5 : 8;

        $x = [self::MARGIN, self::MARGIN + 24, self::MARGIN + 86, self::MARGIN + $tetap];
        $xTp = []; // [babId][tpId] => [x1,x2]
        $cursor = self::MARGIN + $tetap;
        foreach ($lingkups as $lm) {
            $tps = $lm['tps'] ?? [];
            if (! $tps) {
                $xTp[$lm['id']][0] = [$cursor, $cursor + $lebarNilai];
                $cursor += $lebarNilai;
            }
            foreach ($tps as $tp) {
                $xTp[$lm['id']][$tp['id']] = [$cursor, $cursor + $lebarNilai];
                $cursor += $lebarNilai;
            }
        }
        $xFormatifAkhir = $cursor;
        $xLm = [];
        foreach ($lingkups as $lm) {
            $xLm[$lm['id']] = [$cursor, $cursor + $lebarNilai];
            $cursor += $lebarNilai;
        }
        $xSas = [$cursor, $cursor + $lebarNilai];
        $tabelKanan = $cursor + $lebarNilai;

        // Header tiga baris.
        $h1 = 16;
        $h2 = 22;
        $h3 = 14;
        $yTop = $y;
        $c .= '0.09 0.23 0.39 rg '.self::MARGIN.' '.($yTop - $h1 - $h2 - $h3).' '.($tabelKanan - self::MARGIN).' '.($h1 + $h2 + $h3)." re f 0 g\n";
        foreach (['No', 'NISN', 'Nama Siswa'] as $i => $h) {
            $c .= self::teks($h, $x[$i], $x[$i + 1], $yTop - 30, 8.5, true, true, true);
        }
        if ($lingkups) {
            $c .= self::teks('FORMATIF', self::MARGIN + $tetap, $xFormatifAkhir, $yTop - 11, 8.5, true, true, true);
            $c .= self::teks('SUMATIF LINGKUP MATERI', $xFormatifAkhir, $xSas[0], $yTop - 11, 7.5, true, true, true);
        }
        $c .= self::teks('SUMATIF', $xSas[0], $xSas[1], $yTop - 11, 6.5, true, true, true);
        $c .= self::teks('AKHIR', $xSas[0], $xSas[1], $yTop - 21, 6.5, true, true, true);
        $c .= self::teks('SEMESTER', $xSas[0], $xSas[1], $yTop - 31, 6.5, true, true, true);
        foreach ($lingkups as $lm) {
            $tps = $lm['tps'] ?? [];
            $kolom = $tps ? $xTp[$lm['id']] : [0 => $xTp[$lm['id']][0]];
            $x1 = min(array_column($kolom, 0));
            $x2 = max(array_column($kolom, 1));
            $c .= self::teks($lm['nama'], $x1, $x2, $yTop - $h1 - 14, 6.5, true, true, true);
            if ($tps) {
                foreach ($tps as $tp) {
                    [$tx1, $tx2] = $xTp[$lm['id']][$tp['id']];
                    $c .= self::teks($tp['label'], $tx1, $tx2, $yTop - $h1 - $h2 - 10, 6.5, true, true, true);
                }
            } else {
                [$tx1, $tx2] = $xTp[$lm['id']][0];
                $c .= self::teks('-', $tx1, $tx2, $yTop - $h1 - $h2 - 10, 6.5, true, true, true);
            }
            [$lx1, $lx2] = $xLm[$lm['id']];
            $c .= self::teks($lm['nama'], $lx1, $lx2, $yTop - $h1 - 14, 6.5, true, true, true);
        }
        // Garis header.
        $yBawahHeader = $yTop - $h1 - $h2 - $h3;
        $c .= '0.5 w '.self::MARGIN." $yTop m $tabelKanan $yTop l S\n";
        $c .= self::MARGIN.' '.($yTop - $h1)." m $tabelKanan ".($yTop - $h1)." l S\n";
        $c .= self::MARGIN.' '.($yTop - $h1 - $h2)." m $tabelKanan ".($yTop - $h1 - $h2)." l S\n";
        $c .= self::MARGIN." $yBawahHeader m $tabelKanan $yBawahHeader l S\n";
        $semuaX = array_merge($x, [$xFormatifAkhir, $xSas[0], $tabelKanan]);
        foreach ($xTp as $kolom) {
            foreach ($kolom as $pair) {
                $semuaX[] = $pair[0];
            }
        }
        foreach ($xLm as $pair) {
            $semuaX[] = $pair[0];
        }
        foreach (array_unique($semuaX) as $xx) {
            $c .= "$xx $yTop m $xx $yBawahHeader l S\n";
        }

        $y = $yBawahHeader;
        foreach ($rows as $r) {
            $h = 15;
            $c .= '0.5 w '.self::MARGIN.' '.($y - $h).' '.($tabelKanan - self::MARGIN)." $h re S\n";
            foreach (array_unique($semuaX) as $xx) {
                $c .= "$xx $y m $xx ".($y - $h)." l S\n";
            }
            $c .= self::teks((string) $r['no'], $x[0], $x[1], $y - 11, 8, false, true, false);
            $c .= self::teks((string) $r['nisn'], $x[1], $x[2], $y - 11, 7.5, false, true, false);
            $c .= self::teks((string) $r['nama'], $x[2], $x[3], $y - 11, 8, false, false, false);
            foreach ($lingkups as $lm) {
                foreach (($lm['tps'] ?? []) as $tp) {
                    [$tx1, $tx2] = $xTp[$lm['id']][$tp['id']];
                    $v = $r['formatif'][$tp['id']] ?? null;
                    if ($v !== null) {
                        $c .= self::teks(self::angka($v), $tx1, $tx2, $y - 11, $fontNilai, false, true, false);
                    }
                }
                [$lx1, $lx2] = $xLm[$lm['id']];
                $v = $r['sumatif'][$lm['id']] ?? null;
                if ($v !== null) {
                    $c .= self::teks(self::angka($v), $lx1, $lx2, $y - 11, $fontNilai, false, true, false);
                }
            }
            if (($r['sas'] ?? null) !== null) {
                $c .= self::teks(self::angka($r['sas']), $xSas[0], $xSas[1], $y - 11, $fontNilai, true, true, false);
            }
            $y -= $h;
        }

        if ($terakhir) {
            $kiri = $kanan - 220;
            $c .= self::teks('Guru Mata Pelajaran,', $kiri, $kanan, 96, 10, false, true, false);
            $c .= self::teks(trim($namaGuru) !== '' ? trim($namaGuru) : '-', $kiri, $kanan, 42, 10, true, true, false);
        }

        return $c;
    }

    private static function angka($v): string
    {
        $f = (float) $v;

        return rtrim(rtrim(number_format($f, 2, ',', '.'), '0'), ',');
    }

    private static function teksTengahL(string $t, float $y, float $size, bool $bold): string
    {
        return self::teks($t, self::MARGIN, self::LEBAR - self::MARGIN, $y, $size, $bold, true, false);
    }
}
