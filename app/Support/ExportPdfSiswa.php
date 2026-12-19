<?php

namespace App\Support;

/** Export daftar siswa PDF berkop sekolah, tanpa library tambahan. */
class ExportPdfSiswa
{
    /** Logo kop tertanam; data base64 di app/Support/data/ (anti-slop tahap 18). */
    protected static function logo(string $nama): string
    {
        return trim((string) @file_get_contents(__DIR__ . "/data/$nama.b64.txt"));
    }

    public static function buat(string $namaKelas, iterable $siswas): string
    {
        $rows = [];
        $no = 0;
        foreach ($siswas as $s) {
            $rows[] = [(string) ++$no, (string) ($s->nisn ?? ''), (string) ($s->user->name ?? ''),
                (string) ($s->jenis_kelamin ?? ''), (string) ($s->ttl ?? '')];
        }

        $pages = [];
        $perPage = 34;
        foreach (array_chunk($rows, $perPage) ?: [[]] as $i => $chunk) {
            $pages[] = self::halaman($namaKelas, $chunk, $i === 0);
        }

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
            $contentObj = $pageObj + 1;
            $objects[$pageObj] = '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595.28 841.89] '
                . '/Resources << /Font << /F1 3 0 R /F2 4 0 R >> /XObject << /LogoKiri 5 0 R /LogoKanan 6 0 R >> >> '
                . '/Contents ' . $contentObj . ' 0 R >>';
            $objects[$contentObj] = self::stream($stream);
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

    protected static function halaman(string $namaKelas, array $rows, bool $kop): string
    {
        $c = '';
        $y = 806;
        if ($kop) {
            $c .= "q 62.6 0 0 64 42 728 cm /LogoKiri Do Q\n";
            $c .= "q 62.8 0 0 64 490.5 728 cm /LogoKanan Do Q\n";
            $c .= self::teksTengah('PEMERINTAH KABUPATEN SUMEDANG', 782, 13, true);
            $c .= self::teksTengah('DINAS PENDIDIKAN', 766, 13, true);
            $c .= self::teksTengah('SMP NEGERI 1 SUMEDANG', 748, 16, true);
            $c .= self::teksTengah('Jalan Kebonkol No. 18 Kelurahan Regolwetan Kecamatan Sumedang Selatan 45311', 733, 9.5, false);
            $c .= "1.6 w 36 722 m 559 722 l S\n0.5 w 36 719.5 m 559 719.5 l S\n";
            $y = 694;
        }
        $c .= self::teksTengah('DAFTAR SISWA KELAS ' . strtoupper($namaKelas), $y, 13, true);
        $y -= 26;

        $x = [36, 68, 150, 340, 378, 559];
        $headers = ['No', 'NISN', 'Nama Siswa', 'J/K', 'Tempat Tanggal Lahir'];
        $c .= "0.09 0.23 0.39 rg 36 " . ($y - 20) . " 523 20 re f 0 g\n";
        foreach ($headers as $i => $h) {
            $c .= self::teks($h, $x[$i], $x[$i + 1], $y - 14, 10, true, true, true);
        }
        $y -= 20;
        foreach ($rows as $r) {
            $c .= "0.5 w 36 " . ($y - 18) . " 523 18 re S\n";
            foreach ($x as $xx) $c .= "$xx $y m $xx " . ($y - 18) . " l S\n";
            foreach ($r as $i => $val) {
                $c .= self::teks($val, $x[$i], $x[$i + 1], $y - 13, 9.5, false, $i !== 2 && $i !== 4, false);
            }
            $y -= 18;
        }
        return $c;
    }

    protected static function teksTengah(string $t, float $y, float $size, bool $bold): string
    {
        return self::teks($t, 36, 559, $y, $size, $bold, true, false);
    }

    protected static function teks(string $t, float $x1, float $x2, float $y, float $size, bool $bold, bool $center, bool $white): string
    {
        $t = self::potong($t, ($x2 - $x1 - 8) / ($size * 0.52));
        $w = strlen($t) * $size * 0.52;
        $x = $center ? $x1 + max(2, (($x2 - $x1) - $w) / 2) : $x1 + 5;
        $color = $white ? '1 1 1 rg' : '0 g';
        return "BT /" . ($bold ? 'F2' : 'F1') . " $size Tf $color $x $y Td (" . self::escape($t) . ") Tj ET\n";
    }

    protected static function potong(string $t, float $max): string
    {
        return mb_strlen($t) > $max ? mb_substr($t, 0, max(1, (int) $max - 1)) . '…' : $t;
    }

    protected static function escape(string $t): string
    {
        $t = mb_convert_encoding($t, 'Windows-1252', 'UTF-8');
        return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $t);
    }

    protected static function gambar(string $b64, int $w, int $h): string
    {
        $jpg = base64_decode($b64);
        return "<< /Type /XObject /Subtype /Image /Width $w /Height $h /ColorSpace /DeviceRGB "
            . '/BitsPerComponent 8 /Filter /DCTDecode /Length ' . strlen($jpg) . " >>\nstream\n" . $jpg . "\nendstream";
    }

    protected static function stream(string $s): string
    {
        $z = gzcompress($s);
        return '<< /Length ' . strlen($z) . " /Filter /FlateDecode >>\nstream\n" . $z . "\nendstream";
    }
}
