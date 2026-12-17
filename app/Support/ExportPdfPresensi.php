<?php

namespace App\Support;

/**
 * Export rekap presensi PDF A4 landscape berkop sekolah.
 * Kolom tanggal = hari aktif (hari yang benar-benar ada presensi),
 * dikelompokkan per bulan; kolom terakhir total H/S/I/A.
 */
class ExportPdfPresensi extends ExportPdfSiswa
{
    private const LEBAR = 841.89;   // A4 landscape
    private const TINGGI = 595.28;
    private const MARGIN = 36;
    private const KOLOM_TETAP = 300; // No + NISN + Nama
    private const KOLOM_TOTAL = 118; // H S I A

    /**
     * @param array $rows  [['no','nisn','nama','status'=>['Y-m-d'=>'H'|'S'|'I'|'D'|'A'], 'total'=>['H'=>n,'S'=>n,'I'=>n,'A'=>n]], ...]
     * @param array $bulan [['label'=>'Januari 2027','tanggal'=>['2027-01-05', ...]], ...] hari aktif per bulan
     */
    public static function buatPresensi(string $judul, string $subjudul, array $rows, array $bulan): string
    {
        // Satu halaman per bulan (hari aktif bulan itu); total keseluruhan
        // tampil di halaman terakhir. Tanpa data: satu halaman kosong berkop.
        $halamanBulan = $bulan ?: [['label' => '', 'tanggal' => []]];
        $pages = [];
        $perPage = 22;
        $chunks = array_chunk($rows, $perPage) ?: [[]];
        foreach ($halamanBulan as $bi => $b) {
            $terakhir = $bi === count($halamanBulan) - 1;
            foreach ($chunks as $ci => $chunk) {
                $pages[] = self::halamanPresensi($judul, $subjudul, $b, $chunk, $bi === 0 && $ci === 0, $terakhir);
            }
        }

        $objects = [];
        $objects[1] = '<< /Type /Catalog /Pages 2 0 R >>';
        $kids = [];
        foreach ($pages as $i => $_) $kids[] = (7 + $i * 2) . ' 0 R';
        $objects[2] = '<< /Type /Pages /Kids [' . implode(' ', $kids) . '] /Count ' . count($pages) . ' >>';
        $objects[3] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>';
        $objects[4] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>';
        $objects[5] = self::gambar(self::LOGO_KIRI, 411, 420);
        $objects[6] = self::gambar(self::LOGO_KANAN, 412, 420);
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

    private static function halamanPresensi(string $judul, string $subjudul, array $bulan, array $rows, bool $kop, bool $tampilTotal): string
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
        $y -= 16;
        if ($subjudul !== '') {
            $c .= self::teksTengahL($subjudul, $y, 10, false);
            $y -= 16;
        }
        if (($bulan['label'] ?? '') !== '') {
            $c .= self::teksTengahL('Bulan ' . $bulan['label'], $y, 11, true);
            $y -= 8;
        }
        $y -= 10;

        $tanggal = $bulan['tanggal'] ?? [];
        $lebarTanggal = ($kanan - ($tampilTotal ? self::KOLOM_TOTAL : 0)) - (self::MARGIN + self::KOLOM_TETAP);
        $wTgl = $tanggal ? max(13, $lebarTanggal / count($tanggal)) : 0;

        // Batas kolom: No | NISN | Nama | tanggal... | H S I A
        $x = [self::MARGIN, self::MARGIN + 30, self::MARGIN + 105, self::MARGIN + self::KOLOM_TETAP];
        foreach ($tanggal as $i => $_) $x[] = $x[3] + $wTgl * ($i + 1);
        if ($tampilTotal) {
            $xt = $kanan - self::KOLOM_TOTAL;
            foreach ([30, 59, 88] as $d) $x[] = $xt + $d;
            $x[] = $kanan;
        }
        $headers = ['No', 'NISN', 'Nama Siswa'];
        foreach ($tanggal as $t) $headers[] = (string) (int) substr($t, 8, 2);
        if ($tampilTotal) $headers = array_merge($headers, ['H', 'S', 'I', 'A']);

        $tinggiHeader = 20;
        $c .= "0.09 0.23 0.39 rg " . self::MARGIN . " " . ($y - $tinggiHeader) . " " . ($kanan - self::MARGIN) . " $tinggiHeader re f 0 g\n";
        foreach ($headers as $i => $h) {
            $c .= self::teks($h, $x[$i], $x[$i + 1], $y - 14, 9, true, true, true);
        }
        $y -= $tinggiHeader;

        if (!$rows) {
            $c .= self::teks('Belum ada data presensi.', self::MARGIN, $kanan, $y - 16, 10, false, true, false);
            return $c;
        }
        foreach ($rows as $r) {
            $h = 16;
            $c .= "0.5 w " . self::MARGIN . " " . ($y - $h) . " " . ($kanan - self::MARGIN) . " $h re S\n";
            foreach ($x as $xx) $c .= "$xx $y m $xx " . ($y - $h) . " l S\n";
            $vals = [(string) $r['no'], (string) $r['nisn'], (string) $r['nama']];
            foreach ($tanggal as $t) $vals[] = $r['status'][$t] ?? '-';
            if ($tampilTotal) {
                foreach (['H', 'S', 'I', 'A'] as $k) $vals[] = (string) ($r['total'][$k] ?? 0);
            }
            foreach ($vals as $i => $val) {
                $c .= self::teks($val, $x[$i], $x[$i + 1], $y - 12, 8.5, $i >= count($vals) - ($tampilTotal ? 4 : 0) && $tampilTotal, $i !== 2, false);
            }
            $y -= $h;
        }
        $c .= self::teks('H = Hadir, S = Sakit, I = Izin, D = Dispen, A = Alpha, - = tidak ada presensi pada hari itu. Total H/S/I/A dihitung dari hari yang ada presensinya.',
            self::MARGIN, $kanan, $y - 16, 8, false, false, false);
        return $c;
    }

    private static function teksTengahL(string $t, float $y, float $size, bool $bold): string
    {
        return self::teks($t, self::MARGIN, self::LEBAR - self::MARGIN, $y, $size, $bold, true, false);
    }
}
