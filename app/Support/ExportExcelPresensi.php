<?php

namespace App\Support;

/**
 * Export rekap presensi Excel (.xlsx), format sama Unduh PDF (keputusan
 * Wahyu 20 Des 2026, menggantikan Cetak Resmi): kop, judul, tabel tanggal
 * hari aktif (hadir = centang), rekap H S I D A, tanda tangan. Kelas: satu
 * lembar per kelas. Wali: satu lembar per bulan + rekapan. Manual zip XML
 * tanpa library, seperti ExportPdfPresensi.
 */
class ExportExcelPresensi
{
    // Indeks gaya sel (cellXfs di stylesXml).
    private const G_KOP = 1;

    private const G_KOP_SEKOLAH = 2;

    private const G_ALAMAT = 3;

    private const G_JUDUL = 4;

    private const G_JUDUL_BESAR = 5;

    private const G_HEADER = 6;

    private const G_TENGAH = 7;

    private const G_KIRI = 8;

    private const G_REKAP = 9;

    private const G_NISN = 10;

    private const G_TTD = 11;

    private const G_TTD_NAMA = 12;

    private const G_KOSONG = 13;

    private const G_GARIS_KOP = 14;

    /** Sama seperti ExportPdfPresensi::buatPresensiSemuaKelas, bentuk Excel. */
    public static function buatPresensiSemuaKelas(array $kelasList, string $namaGuru): string
    {
        if (! $kelasList) {
            $kelasList = [['nama_kelas' => '-', 'rows' => [], 'bulan' => []]];
        }
        $sheets = [];
        foreach ($kelasList as $kelas) {
            $sheets[] = self::lembarKelasMapel(
                'Rekap Presensi Kelas '.($kelas['nama_kelas'] ?? '-'),
                $kelas['nama_kelas'] ?? 'Kelas',
                $kelas['rows'] ?? [],
                array_values($kelas['bulan'] ?? []),
                $namaGuru
            );
        }

        return self::rakitXlsx($sheets);
    }

    /** Sama seperti ExportPdfPresensi::buatPresensiWaliBulanan, bentuk Excel. */
    public static function buatPresensiWaliBulanan(string $judul, array $rows, array $bulan, string $namaWali): string
    {
        $bulan = array_values(array_filter($bulan, fn ($b) => ! empty($b['tanggal'])));
        $sheets = [];
        foreach ($bulan as $i => $b) {
            $sheets[] = self::lembarBulanWali($judul, $b, $rows, $i === 0);
        }
        $sheets[] = self::lembarRekapanWali($judul, $rows, $bulan, $namaWali, $sheets === []);

        return self::rakitXlsx($sheets);
    }

    /** Satu lembar satu kelas: kop ringkas, judul 11pt, semua tanggal, tanda tangan guru mapel. */
    private static function lembarKelasMapel(string $judul, string $namaKelas, array $rows, array $bulan, string $namaGuru): array
    {
        $tanggal = [];
        foreach ($bulan as $b) {
            foreach ($b['tanggal'] ?? [] as $t) {
                $tanggal[] = $t;
            }
        }
        $totalKolom = 3 + count($tanggal) + 5;
        $sheet = self::lembarBaru($namaKelas, array_merge([5, 13, 28], array_fill(0, count($tanggal), 4.2), array_fill(0, 5, 5)));
        $r = self::kopDanJudul($sheet, $judul, $totalKolom, true, false);

        // Header tiga baris seperti PDF: BULAN/REKAP, nama bulan, tanggal.
        foreach ([1 => 'No', 2 => 'NISN', 3 => 'Nama Siswa'] as $c => $teks) {
            self::gabung($sheet, $r, $c, $r + 2, $c);
            self::isi($sheet, $r, $c, $teks, self::G_HEADER);
        }
        if ($tanggal) {
            self::gabung($sheet, $r, 4, $r, 3 + count($tanggal));
            self::isi($sheet, $r, 4, 'BULAN', self::G_HEADER);
        }
        self::gabung($sheet, $r, $totalKolom - 4, $r + 1, $totalKolom);
        self::isi($sheet, $r, $totalKolom - 4, 'REKAP', self::G_HEADER);
        $c = 4;
        foreach ($bulan as $b) {
            $n = count($b['tanggal'] ?? []);
            if (! $n) {
                continue;
            }
            self::gabung($sheet, $r + 1, $c, $r + 1, $c + $n - 1);
            self::isi($sheet, $r + 1, $c, ExportPdfPresensi::labelBulan($b), self::G_HEADER);
            $c += $n;
        }
        foreach ($tanggal as $i => $t) {
            self::isi($sheet, $r + 2, 4 + $i, (int) substr($t, 8, 2), self::G_HEADER);
        }
        foreach (['H', 'S', 'I', 'D', 'A'] as $i => $k) {
            self::isi($sheet, $r + 2, $totalKolom - 4 + $i, $k, self::G_HEADER);
        }
        $sheet['beku'] = 'D'.($r + 3);
        $r += 3;

        if (! $rows) {
            self::gabung($sheet, $r, 1, $r, $totalKolom);
            self::isi($sheet, $r, 1, 'Belum ada data presensi.', self::G_KOSONG);
            $r++;
        }
        foreach ($rows as $row) {
            self::barisSiswa($sheet, $r, $row, $tanggal, $row['total'] ?? []);
            $r++;
        }
        self::tandaTangan($sheet, $r + 1, $totalKolom, $namaGuru, 'Guru Mata Pelajaran');

        return $sheet;
    }

    /** Satu lembar satu bulan wali: kop hanya lembar pertama, seperti PDF. */
    private static function lembarBulanWali(string $judul, array $bulan, array $rows, bool $kop): array
    {
        $tanggal = $bulan['tanggal'];
        $totalKolom = 3 + count($tanggal) + 5;
        $label = ExportPdfPresensi::labelBulan($bulan);
        $sheet = self::lembarBaru(ucwords(strtolower($label)), array_merge([6, 14, 30], array_fill(0, count($tanggal), 4.6), array_fill(0, 5, 6)));
        $r = self::kopDanJudul($sheet, $judul.' — '.$label, $totalKolom, $kop, true);

        foreach ([1 => 'No', 2 => 'NISN', 3 => 'Nama Siswa'] as $c => $teks) {
            self::gabung($sheet, $r, $c, $r + 1, $c);
            self::isi($sheet, $r, $c, $teks, self::G_HEADER);
        }
        self::gabung($sheet, $r, 4, $r, 3 + count($tanggal));
        self::isi($sheet, $r, 4, 'TANGGAL', self::G_HEADER);
        self::gabung($sheet, $r, $totalKolom - 4, $r, $totalKolom);
        self::isi($sheet, $r, $totalKolom - 4, 'REKAP BULAN INI', self::G_HEADER);
        foreach ($tanggal as $i => $t) {
            self::isi($sheet, $r + 1, 4 + $i, (int) substr($t, 8, 2), self::G_HEADER);
        }
        foreach (['H', 'S', 'I', 'D', 'A'] as $i => $k) {
            self::isi($sheet, $r + 1, $totalKolom - 4 + $i, $k, self::G_HEADER);
        }
        $sheet['beku'] = 'D'.($r + 2);
        $r += 2;

        if (! $rows) {
            self::gabung($sheet, $r, 1, $r, $totalKolom);
            self::isi($sheet, $r, 1, 'Belum ada data siswa.', self::G_KOSONG);
        }
        foreach ($rows as $row) {
            self::barisSiswa($sheet, $r, $row, $tanggal, ExportPdfPresensi::jumlahStatus($row, $tanggal));
            $r++;
        }

        return $sheet;
    }

    /** Lembar terakhir wali: rekapan jumlah tiap bulan + JUMLAH KELAS + tanda tangan wali. */
    private static function lembarRekapanWali(string $judul, array $rows, array $bulan, string $namaWali, bool $kop): array
    {
        $nBulan = count($bulan);
        $ringkas = $nBulan > 6; // sama seperti PDF: bulan banyak = satu kolom H/S/I/D/A
        $kolomBulan = $nBulan * ($ringkas ? 1 : 5);
        $totalKolom = 3 + $kolomBulan + 5;
        $lebar = array_merge([6, 14, 30], array_fill(0, $kolomBulan, $ringkas ? 13 : 4.6), array_fill(0, 5, 6));
        $sheet = self::lembarBaru('Rekapan', $lebar);
        $r = self::kopDanJudul($sheet, $judul.' — REKAPAN JUMLAH TIAP BULAN', $totalKolom, $kop, true);

        foreach ([1 => 'No', 2 => 'NISN', 3 => 'Nama Siswa'] as $c => $teks) {
            self::gabung($sheet, $r, $c, $r + 1, $c);
            self::isi($sheet, $r, $c, $teks, self::G_HEADER);
        }
        if ($ringkas && $nBulan) {
            self::gabung($sheet, $r, 4, $r, 3 + $kolomBulan);
            self::isi($sheet, $r, 4, 'JUMLAH TIAP BULAN (H/S/I/D/A)', self::G_HEADER);
        }
        self::gabung($sheet, $r, $totalKolom - 4, $r, $totalKolom);
        self::isi($sheet, $r, $totalKolom - 4, 'TOTAL', self::G_HEADER);
        foreach ($bulan as $bi => $b) {
            $label = ExportPdfPresensi::labelBulan($b);
            if ($ringkas) {
                self::isi($sheet, $r + 1, 4 + $bi, $label, self::G_HEADER);
            } else {
                self::gabung($sheet, $r, 4 + $bi * 5, $r, 8 + $bi * 5);
                self::isi($sheet, $r, 4 + $bi * 5, $label, self::G_HEADER);
                foreach (['H', 'S', 'I', 'D', 'A'] as $i => $k) {
                    self::isi($sheet, $r + 1, 4 + $bi * 5 + $i, $k, self::G_HEADER);
                }
            }
        }
        foreach (['H', 'S', 'I', 'D', 'A'] as $i => $k) {
            self::isi($sheet, $r + 1, $totalKolom - 4 + $i, $k, self::G_HEADER);
        }
        $sheet['beku'] = 'D'.($r + 2);
        $r += 2;

        if (! $rows) {
            self::gabung($sheet, $r, 1, $r, $totalKolom);
            self::isi($sheet, $r, 1, 'Belum ada data presensi.', self::G_KOSONG);
            self::tandaTangan($sheet, $r + 2, $totalKolom, $namaWali, 'Wali Kelas');

            return $sheet;
        }
        $jumlahKelas = [];
        foreach ($rows as $row) {
            $vals = self::valsRekapan($row, $bulan, $ringkas, $jumlahKelas);
            self::barisNilai($sheet, $r, $vals, false);
            $r++;
        }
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
                    $vals[] = $total[$k];
                }
            }
        }
        foreach (['H', 'S', 'I', 'D', 'A'] as $k) {
            $vals[] = $totalKelas[$k];
        }
        self::barisNilai($sheet, $r, $vals, true);
        self::tandaTangan($sheet, $r + 2, $totalKolom, $namaWali, 'Wali Kelas');

        return $sheet;
    }

    /** Nilai satu baris rekapan; sekaligus mengakumulasi jumlah kelas per bulan. */
    private static function valsRekapan(array $row, array $bulan, bool $ringkas, array &$jumlahKelas): array
    {
        $vals = [(int) $row['no'], (string) $row['nisn'], (string) $row['nama']];
        $totalSemua = ['H' => 0, 'S' => 0, 'I' => 0, 'D' => 0, 'A' => 0];
        foreach ($bulan as $bi => $b) {
            $total = ExportPdfPresensi::jumlahStatus($row, $b['tanggal']);
            foreach ($total as $k => $v) {
                $totalSemua[$k] += $v;
                $jumlahKelas[$bi][$k] = ($jumlahKelas[$bi][$k] ?? 0) + $v;
            }
            if ($ringkas) {
                $vals[] = implode('/', $total);
            } else {
                foreach (['H', 'S', 'I', 'D', 'A'] as $k) {
                    $vals[] = $total[$k];
                }
            }
        }
        foreach (['H', 'S', 'I', 'D', 'A'] as $k) {
            $vals[] = $totalSemua[$k];
        }

        return $vals;
    }

    /** Baris siswa: No | NISN | Nama | centang/huruf per tanggal | rekap H S I D A. */
    private static function barisSiswa(array &$sheet, int $r, array $row, array $tanggal, array $total): void
    {
        $vals = [(int) $row['no'], (string) $row['nisn'], (string) $row['nama']];
        foreach ($tanggal as $t) {
            $st = $row['status'][$t] ?? '-';
            $vals[] = $st === 'H' ? '✓' : $st;
        }
        foreach (['H', 'S', 'I', 'D', 'A'] as $k) {
            $vals[] = (int) ($total[$k] ?? 0);
        }
        self::barisNilai($sheet, $r, $vals, false);
    }

    private static function barisNilai(array &$sheet, int $r, array $vals, bool $tebal): void
    {
        foreach ($vals as $i => $val) {
            $gaya = $i === 1 ? self::G_NISN
                : ($i === 2 ? self::G_KIRI
                : ($tebal || $i >= count($vals) - 5 ? self::G_REKAP : self::G_TENGAH));
            self::isi($sheet, $r, $i + 1, $val, $gaya);
        }
    }

    /** Kop sekolah + judul di tengah; mengembalikan baris awal tabel. */
    private static function kopDanJudul(array &$sheet, string $judul, int $totalKolom, bool $kop, bool $judulBesar): int
    {
        $r = 1;
        if ($kop) {
            foreach ([
                ['PEMERINTAH KABUPATEN SUMEDANG', self::G_KOP],
                ['DINAS PENDIDIKAN', self::G_KOP],
                ['SMP NEGERI 1 SUMEDANG', self::G_KOP_SEKOLAH],
                ['Jalan Kebonkol No. 18 Kelurahan Regolwetan Kecamatan Sumedang Selatan 45311', self::G_ALAMAT],
            ] as [$teks, $gaya]) {
                self::gabung($sheet, $r, 1, $r, $totalKolom);
                self::isi($sheet, $r, 1, $teks, $gaya);
                $r++;
            }
            self::gabung($sheet, $r, 1, $r, $totalKolom);
            self::isi($sheet, $r, 1, '', self::G_GARIS_KOP);
            $sheet['tinggi'][$r] = 6;
            $r++;
        }
        self::gabung($sheet, $r, 1, $r, $totalKolom);
        self::isi($sheet, $r, 1, strtoupper($judul), $judulBesar ? self::G_JUDUL_BESAR : self::G_JUDUL);

        return $r + 1;
    }

    /** Blok tanda tangan kanan bawah: jabatan, ruang kosong, nama tebal. */
    private static function tandaTangan(array &$sheet, int $r, int $totalKolom, string $nama, string $jabatan): void
    {
        $mulai = max(4, $totalKolom - 6);
        self::gabung($sheet, $r, $mulai, $r, $totalKolom);
        self::isi($sheet, $r, $mulai, $jabatan.',', self::G_TTD);
        self::gabung($sheet, $r + 4, $mulai, $r + 4, $totalKolom);
        self::isi($sheet, $r + 4, $mulai, trim($nama) !== '' ? trim($nama) : '-', self::G_TTD_NAMA);
    }

    private static function lembarBaru(string $nama, array $lebar): array
    {
        return ['nama' => $nama, 'lebar' => $lebar, 'sel' => [], 'gabung' => [], 'tinggi' => [], 'beku' => null];
    }

    private static function isi(array &$sheet, int $r, int $c, $nilai, int $gaya): void
    {
        $sheet['sel'][$r][$c] = [$nilai, $gaya];
    }

    private static function gabung(array &$sheet, int $r1, int $c1, int $r2, int $c2): void
    {
        if ($r1 !== $r2 || $c1 !== $c2) {
            $sheet['gabung'][] = [$r1, $c1, $r2, $c2];
        }
    }

    /** Rakit .xlsx (zip XML) dari daftar lembar. */
    private static function rakitXlsx(array $sheets): string
    {
        $namaDipakai = [];
        foreach ($sheets as &$sheet) {
            $sheet['nama'] = self::namaSheet($sheet['nama'], $namaDipakai);
        }
        unset($sheet);

        $tmp = tempnam(sys_get_temp_dir(), 'presensi-xlsx-');
        $zip = new \ZipArchive;
        $zip->open($tmp, \ZipArchive::OVERWRITE);
        $zip->addFromString('[Content_Types].xml', self::contentTypesXml(count($sheets)));
        $zip->addFromString('_rels/.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>');
        $zip->addFromString('xl/workbook.xml', self::workbookXml($sheets));
        $zip->addFromString('xl/_rels/workbook.xml.rels', self::workbookRelsXml(count($sheets)));
        $zip->addFromString('xl/styles.xml', self::stylesXml());
        foreach ($sheets as $i => $sheet) {
            $zip->addFromString('xl/worksheets/sheet'.($i + 1).'.xml', self::sheetXml($sheet));
        }
        $zip->close();
        $isi = (string) file_get_contents($tmp);
        unlink($tmp);

        return $isi;
    }

    private static function namaSheet(string $nama, array &$dipakai): string
    {
        $nama = trim(str_replace(['[', ']', ':', '*', '?', '/', '\\'], ' ', $nama));
        $nama = $nama !== '' ? mb_substr($nama, 0, 31) : 'Lembar';
        $dasar = $nama;
        $n = 2;
        while (isset($dipakai[mb_strtolower($nama)])) {
            $akhiran = ' ('.$n++.')';
            $nama = mb_substr($dasar, 0, 31 - strlen($akhiran)).$akhiran;
        }
        $dipakai[mb_strtolower($nama)] = true;

        return $nama;
    }

    private static function sheetXml(array $sheet): string
    {
        $tertutup = [];
        foreach ($sheet['gabung'] as [$r1, $c1, $r2, $c2]) {
            for ($r = $r1; $r <= $r2; $r++) {
                for ($c = $c1; $c <= $c2; $c++) {
                    if ($r !== $r1 || $c !== $c1) {
                        $tertutup[$r][$c] = true;
                    }
                }
            }
        }
        $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .'<sheetPr><pageSetUpPr fitToPage="1"/></sheetPr>';
        if ($sheet['beku']) {
            [$kolomBeku, $barisBeku] = self::pecahAlamat($sheet['beku']);
            $xml .= '<sheetViews><sheetView workbookViewId="0">'
                .'<pane xSplit="'.$kolomBeku.'" ySplit="'.$barisBeku.'" topLeftCell="'.$sheet['beku'].'" activePane="bottomRight" state="frozen"/>'
                .'</sheetView></sheetViews>';
        }
        $xml .= '<cols>';
        foreach ($sheet['lebar'] as $i => $lebar) {
            $xml .= '<col min="'.($i + 1).'" max="'.($i + 1).'" width="'.$lebar.'" customWidth="1"/>';
        }
        $xml .= '</cols><sheetData>';
        ksort($sheet['sel']);
        foreach ($sheet['sel'] as $r => $baris) {
            $xml .= '<row r="'.$r.'"'.(isset($sheet['tinggi'][$r]) ? ' ht="'.$sheet['tinggi'][$r].'" customHeight="1"' : '').'>';
            ksort($baris);
            foreach ($baris as $c => [$nilai, $gaya]) {
                if (isset($tertutup[$r][$c])) {
                    continue;
                }
                $alamat = self::hurufKolom($c).$r;
                if (is_int($nilai) || is_float($nilai)) {
                    $xml .= '<c r="'.$alamat.'" s="'.$gaya.'"><v>'.$nilai.'</v></c>';
                } else {
                    $xml .= '<c r="'.$alamat.'" s="'.$gaya.'" t="inlineStr"><is><t xml:space="preserve">'
                        .htmlspecialchars((string) $nilai, ENT_XML1, 'UTF-8').'</t></is></c>';
                }
            }
            $xml .= '</row>';
        }
        $xml .= '</sheetData>';
        if ($sheet['gabung']) {
            $xml .= '<mergeCells count="'.count($sheet['gabung']).'">';
            foreach ($sheet['gabung'] as [$r1, $c1, $r2, $c2]) {
                $xml .= '<mergeCell ref="'.self::hurufKolom($c1).$r1.':'.self::hurufKolom($c2).$r2.'"/>';
            }
            $xml .= '</mergeCells>';
        }
        // Cetak satu lembar A4 landscape seperti PDF, margin kecil.
        $xml .= '<printOptions horizontalCentered="1"/>'
            .'<pageMargins left="0.25" right="0.25" top="0.35" bottom="0.35" header="0.2" footer="0.2"/>'
            .'<pageSetup paperSize="9" orientation="landscape" fitToWidth="1" fitToHeight="1"/>'
            .'</worksheet>';

        return $xml;
    }

    private static function pecahAlamat(string $alamat): array
    {
        preg_match('/^([A-Z]+)(\d+)$/', $alamat, $m);
        $kolom = 0;
        foreach (str_split($m[1]) as $huruf) {
            $kolom = $kolom * 26 + (ord($huruf) - 64);
        }

        return [$kolom - 1, (int) $m[2] - 1];
    }

    private static function hurufKolom(int $c): string
    {
        $huruf = '';
        while ($c > 0) {
            $sisa = ($c - 1) % 26;
            $huruf = chr(65 + $sisa).$huruf;
            $c = intdiv($c - 1, 26);
        }

        return $huruf;
    }

    private static function contentTypesXml(int $jumlahSheet): string
    {
        $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            .'<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            .'<Default Extension="xml" ContentType="application/xml"/>'
            .'<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            .'<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>';
        for ($i = 1; $i <= $jumlahSheet; $i++) {
            $xml .= '<Override PartName="/xl/worksheets/sheet'.$i.'.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>';
        }

        return $xml.'</Types>';
    }

    private static function workbookXml(array $sheets): string
    {
        $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" '
            .'xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets>';
        foreach ($sheets as $i => $sheet) {
            $xml .= '<sheet name="'.htmlspecialchars($sheet['nama'], ENT_XML1 | ENT_QUOTES, 'UTF-8')
                .'" sheetId="'.($i + 1).'" r:id="rId'.($i + 1).'"/>';
        }

        return $xml.'</sheets></workbook>';
    }

    private static function workbookRelsXml(int $jumlahSheet): string
    {
        $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">';
        for ($i = 1; $i <= $jumlahSheet; $i++) {
            $xml .= '<Relationship Id="rId'.$i.'" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet'.$i.'.xml"/>';
        }
        $xml .= '<Relationship Id="rId'.($jumlahSheet + 1).'" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>';

        return $xml.'</Relationships>';
    }

    private static function stylesXml(): string
    {
        $font = fn (string $isi) => '<font>'.$isi.'<name val="Calibri"/></font>';
        $fonts = [$font('<sz val="11"/>'), $font('<b/><sz val="11"/>'), $font('<b/><sz val="13"/>'),
            $font('<sz val="8"/>'), $font('<b/><sz val="9"/><color rgb="FFFFFFFF"/>'), $font('<sz val="9"/>'),
            $font('<b/><sz val="9"/>'), $font('<i/><sz val="10"/>'), $font('<sz val="10"/>'), $font('<b/><sz val="10"/>')];
        $fills = [
            '<fill><patternFill patternType="none"/></fill>',
            '<fill><patternFill patternType="gray125"/></fill>',
            // Warna header sama PDF presensi (0.09 0.23 0.39).
            '<fill><patternFill patternType="solid"><fgColor rgb="FF173A63"/><bgColor rgb="FF173A63"/></patternFill></fill>',
        ];
        $tipis = '<border><left style="thin"/><right style="thin"/><top style="thin"/><bottom style="thin"/></border>';
        $borders = [
            '<border><left/><right/><top/><bottom/><diagonal/></border>',
            $tipis,
            '<border><left/><right/><top/><bottom style="double"/><diagonal/></border>',
        ];
        // [font, fill, border, numFmt, alignment]
        $tengah = 'horizontal="center" vertical="center"';
        $xf = [[0, 0, 0, 0, ''], [1, 0, 0, 0, $tengah], [2, 0, 0, 0, $tengah], [3, 0, 0, 0, $tengah],
            [1, 0, 0, 0, $tengah.' wrapText="1"'], [2, 0, 0, 0, $tengah.' wrapText="1"'],
            [4, 2, 1, 0, $tengah.' wrapText="1"'], [5, 0, 1, 0, $tengah],
            [5, 0, 1, 0, 'horizontal="left" vertical="center"'], [6, 0, 1, 0, $tengah],
            [5, 0, 1, 49, $tengah], // NISN teks, nol depan utuh
            [8, 0, 0, 0, $tengah], [9, 0, 0, 0, $tengah], [7, 0, 0, 0, $tengah], [0, 0, 2, 0, '']];
        $cellXfs = '';
        foreach ($xf as [$f, $fill, $border, $numFmt, $align]) {
            $cellXfs .= '<xf numFmtId="'.$numFmt.'" fontId="'.$f.'" fillId="'.$fill.'" borderId="'.$border.'" xfId="0"'
                .($numFmt ? ' applyNumberFormat="1"' : '').' applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1">'
                .'<alignment '.$align.'/></xf>';
        }

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .'<fonts count="'.count($fonts).'">'.implode('', $fonts).'</fonts>'
            .'<fills count="'.count($fills).'">'.implode('', $fills).'</fills>'
            .'<borders count="'.count($borders).'">'.implode('', $borders).'</borders>'
            .'<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            .'<cellXfs count="'.count($xf).'">'.$cellXfs.'</cellXfs>'
            .'<cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles>'
            .'</styleSheet>';
    }
}
