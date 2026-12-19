<?php

namespace App\Support;

/**
 * Penilai rumus Latihan Sheet yang aman: hanya fungsi dasar kelas 7
 * (SUM, AVERAGE, MAX, MIN, COUNT, COUNTIF, IF), alamat sel, rentang,
 * dan hitungan + - * / % kurung. Tidak menjalankan kode apa pun.
 */
class LatihanSheetRumus
{
    private array $token = [];
    private int $pos = 0;
    private array $petaSel = [];

    /** Samakan spasi tak terlihat dari keyboard HP (NBSP, zero-width, dll). */
    public static function normalisasi(string $rumus): string
    {
        $rumus = str_replace(
            ["\u{00A0}", "\u{2000}", "\u{2001}", "\u{2002}", "\u{2003}", "\u{2004}",
             "\u{2005}", "\u{2006}", "\u{2007}", "\u{2008}", "\u{2009}", "\u{200A}",
             "\u{202F}", "\u{205F}", "\u{3000}", "\t"],
            ' ', $rumus);
        return str_replace(["\u{200B}", "\u{200C}", "\u{200D}", "\u{FEFF}"], '', $rumus);
    }

    /** Hasil rumus (angka/teks) atau null bila rumus tidak bisa dinilai. */
    public static function nilai(string $rumus, array $petaSel): mixed
    {
        $rumus = trim(self::normalisasi($rumus));
        if ($rumus === '' || $rumus[0] !== '=') {
            return null;
        }
        $penilai = new self();
        $penilai->petaSel = $petaSel;
        $token = $penilai->tokenisasi(substr($rumus, 1));
        if ($token === null) {
            return null;
        }
        $penilai->token = $token;
        try {
            $hasil = $penilai->parsePerbandingan();
            if ($penilai->pos !== count($penilai->token)) {
                return null;
            }
            return $hasil;
        } catch (\Throwable $e) {
            return null;
        }
    }

    /** Rumus memakai fungsi yang diminta soal (atau alamat sel bila tanpa fungsi wajib). */
    public static function memakaiFungsi(string $rumus, ?string $fungsi): bool
    {
        $atas = strtoupper(self::normalisasi($rumus));
        if ($fungsi) {
            return (bool) preg_match('/(^|[^A-Z])' . preg_quote(strtoupper($fungsi), '/') . '\s*\(/', $atas);
        }
        return (bool) preg_match('/[A-Z]+\d+/', $atas);
    }

    /** Batas sel satu rentang: tabel soal maks 8 kolom x 15 baris. */
    public const MAKS_SEL_RENTANG = 1000;

    /** Koordinat alamat sel: [kolom (1=A), baris] atau null bila tidak valid. */
    private static function koordinatSel(string $sel): ?array
    {
        if (!preg_match('/^([A-Z]{1,3})(\d{1,7})$/', strtoupper(trim($sel)), $m)) {
            return null;
        }
        $kolom = 0;
        foreach (str_split($m[1]) as $c) {
            $kolom = $kolom * 26 + (ord($c) - 64);
        }
        return [$kolom, (int) $m[2]];
    }

    /**
     * Semua referensi sel/rentang dalam rumus (di luar teks kutip):
     * [['sel' => 'B2'], ['rentang' => ['B2', 'B5']], ...]
     */
    public static function referensi(string $rumus): array
    {
        $tanpaTeks = preg_replace('/"[^"]*"/', '""', self::normalisasi($rumus));
        $hasil = [];
        if (preg_match_all('/(?<![A-Z0-9])\$?([A-Z]{1,3})\$?(\d{1,7})(?::\$?([A-Z]{1,3})\$?(\d{1,7}))?(?![0-9])/',
            strtoupper($tanpaTeks), $semua, PREG_SET_ORDER)) {
            foreach ($semua as $m) {
                $hasil[] = !empty($m[3])
                    ? ['rentang' => [$m[1] . $m[2], $m[3] . $m[4]]]
                    : ['sel' => $m[1] . $m[2]];
            }
        }
        return $hasil;
    }

    /** Rumus mereferensikan salah satu sel terlarang (langsung atau lewat rentang)? */
    public static function mereferensikan(string $rumus, array $selTerlarang): bool
    {
        $terlarang = [];
        foreach ($selTerlarang as $sel) {
            $k = self::koordinatSel((string) $sel);
            if ($k) $terlarang[] = $k;
        }
        if (!$terlarang) return false;
        foreach (self::referensi($rumus) as $ref) {
            if (isset($ref['sel'])) {
                $k = self::koordinatSel($ref['sel']);
                if ($k && in_array($k, $terlarang, true)) return true;
                continue;
            }
            $a = self::koordinatSel($ref['rentang'][0]);
            $b = self::koordinatSel($ref['rentang'][1]);
            if (!$a || !$b) continue;
            foreach ($terlarang as [$kolom, $baris]) {
                if ($kolom >= min($a[0], $b[0]) && $kolom <= max($a[0], $b[0])
                    && $baris >= min($a[1], $b[1]) && $baris <= max($a[1], $b[1])) {
                    return true;
                }
            }
        }
        return false;
    }

    /**
     * Fungsi wajib benar-benar membungkus sel data soal, bukan angka
     * ketikan manual: =SUM(B2:B5) lolos, =SUM(5000,7000) tidak.
     * Tanpa fungsi wajib tidak ada syarat tambahan di sini.
     */
    public static function fungsiMembungkusSelData(string $rumus, ?string $fungsi, array $selData): bool
    {
        if (!$fungsi) return true;
        $tanpaTeks = preg_replace('/"[^"]*"/', '""', strtoupper(self::normalisasi($rumus)));
        if (!preg_match_all('/(?<![A-Z])' . preg_quote(strtoupper($fungsi), '/') . '\s*\(/',
            $tanpaTeks, $semua, PREG_OFFSET_CAPTURE)) {
            return false;
        }
        foreach ($semua[0] as [$cocok, $posisi]) {
            // Ambil isi kurung fungsi ini (kurung bersarang dihitung).
            $mulai = $posisi + strlen($cocok);
            $kedalaman = 1;
            $i = $mulai;
            $n = strlen($tanpaTeks);
            while ($i < $n && $kedalaman > 0) {
                if ($tanpaTeks[$i] === '(') $kedalaman++;
                elseif ($tanpaTeks[$i] === ')') $kedalaman--;
                $i++;
            }
            $isi = substr($tanpaTeks, $mulai, max(0, $i - $mulai - 1));
            if (self::mereferensikan('=' . $isi, $selData)) {
                return true;
            }
        }
        return false;
    }

    private function tokenisasi(string $s): ?array
    {
        $token = [];
        $i = 0;
        $n = strlen($s);
        while ($i < $n) {
            $c = $s[$i];
            if (ctype_space($c)) { $i++; continue; }
            if ($c === '"') {
                $akhir = strpos($s, '"', $i + 1);
                if ($akhir === false) return null;
                $token[] = ['teks', substr($s, $i + 1, $akhir - $i - 1)];
                $i = $akhir + 1; continue;
            }
            if (preg_match('/\G\d+(?:[.,]\d+)?/', $s, $m, 0, $i)) {
                $token[] = ['angka', (float) str_replace(',', '.', $m[0])];
                $i += strlen($m[0]); continue;
            }
            if (preg_match('/\G[A-Za-z]+[0-9]+(?::[A-Za-z]+[0-9]+)?/', $s, $m, 0, $i)) {
                $token[] = ['sel', strtoupper($m[0])];
                $i += strlen($m[0]); continue;
            }
            if (preg_match('/\G[A-Za-z]+/', $s, $m, 0, $i)) {
                $token[] = ['fungsi', strtoupper($m[0])];
                $i += strlen($m[0]); continue;
            }
            $dua = substr($s, $i, 2);
            if (in_array($dua, ['>=', '<=', '<>', '!='], true)) {
                $token[] = ['op', $dua === '!=' ? '<>' : $dua];
                $i += 2; continue;
            }
            if (str_contains('+-*/%(),:<>=$;', $c)) {
                if ($c === ';') $c = ',';
                if ($c !== '$') $token[] = ['op', $c];
                $i++; continue;
            }
            return null;
        }
        return $token;
    }

    private function lihat(): ?array
    {
        return $this->token[$this->pos] ?? null;
    }

    private function ambil(): ?array
    {
        return $this->token[$this->pos++] ?? null;
    }

    private function harapOp(string $op): void
    {
        $t = $this->ambil();
        if (!$t || $t[0] !== 'op' || $t[1] !== $op) {
            throw new \RuntimeException('token tidak sesuai');
        }
    }

    private function parsePerbandingan(): mixed
    {
        $kiri = $this->parseTambah();
        $t = $this->lihat();
        if ($t && $t[0] === 'op' && in_array($t[1], ['>=', '<=', '<>', '>', '<', '='], true)) {
            $this->ambil();
            $kanan = $this->parseTambah();
            return match ($t[1]) {
                '>=' => $kiri >= $kanan,
                '<=' => $kiri <= $kanan,
                '<>' => $kiri != $kanan,
                '>' => $kiri > $kanan,
                '<' => $kiri < $kanan,
                default => $kiri == $kanan,
            };
        }
        return $kiri;
    }

    private function parseTambah(): mixed
    {
        $nilai = $this->parseKali();
        while (($t = $this->lihat()) && $t[0] === 'op' && in_array($t[1], ['+', '-'], true)) {
            $this->ambil();
            $kanan = $this->parseKali();
            $nilai = $t[1] === '+' ? $nilai + $kanan : $nilai - $kanan;
        }
        return $nilai;
    }

    private function parseKali(): mixed
    {
        $nilai = $this->parsePersen();
        while (($t = $this->lihat()) && $t[0] === 'op' && in_array($t[1], ['*', '/'], true)) {
            $this->ambil();
            $kanan = $this->parsePersen();
            if ($t[1] === '/' && (float) $kanan === 0.0) {
                throw new \RuntimeException('bagi nol');
            }
            $nilai = $t[1] === '*' ? $nilai * $kanan : $nilai / $kanan;
        }
        return $nilai;
    }

    private function parsePersen(): mixed
    {
        $nilai = $this->parseAtom();
        while (($t = $this->lihat()) && $t[0] === 'op' && $t[1] === '%') {
            $this->ambil();
            $nilai = $nilai / 100;
        }
        return $nilai;
    }

    private function parseAtom(): mixed
    {
        $t = $this->ambil();
        if (!$t) throw new \RuntimeException('rumus kosong');
        if ($t[0] === 'op' && $t[1] === '-') return -$this->parseAtom();
        if ($t[0] === 'op' && $t[1] === '+') return $this->parseAtom();
        if ($t[0] === 'op' && $t[1] === '(') {
            $nilai = $this->parsePerbandingan();
            $this->harapOp(')');
            return $nilai;
        }
        if ($t[0] === 'angka' || $t[0] === 'teks') return $t[1];
        if ($t[0] === 'sel') {
            if (str_contains($t[1], ':')) throw new \RuntimeException('rentang di luar fungsi');
            if (!array_key_exists($t[1], $this->petaSel)) throw new \RuntimeException('sel tidak ada');
            return $this->petaSel[$t[1]];
        }
        if ($t[0] === 'fungsi') {
            return $this->parseFungsi($t[1]);
        }
        throw new \RuntimeException('token tidak dikenal');
    }

    private function nilaiRentang(string $rentang): array
    {
        [$awal, $akhir] = explode(':', $rentang);
        preg_match('/^([A-Z]+)(\d+)$/', $awal, $a);
        preg_match('/^([A-Z]+)(\d+)$/', $akhir, $b);
        if (!$a || !$b) throw new \RuntimeException('rentang tidak valid');
        // Rentang persegi: tegak (B2:B5), mendatar (B2:D2), atau blok (B2:D5).
        $kolomKe = fn (string $huruf) => array_reduce(str_split($huruf),
            fn ($n, $c) => $n * 26 + (ord($c) - 64), 0);
        $hurufKe = function (int $n) {
            $h = '';
            while ($n > 0) { $n--; $h = chr(65 + $n % 26) . $h; $n = intdiv($n, 26); }
            return $h;
        };
        // Batas rentang (butir 9): tolak sebelum menghitung agar rentang
        // raksasa tidak membebani CPU. Tabel soal jauh di bawah batas ini.
        $kolomAwal = min($kolomKe($a[1]), $kolomKe($b[1]));
        $kolomAkhir = max($kolomKe($a[1]), $kolomKe($b[1]));
        $barisAwal = min((int) $a[2], (int) $b[2]);
        $barisAkhir = max((int) $a[2], (int) $b[2]);
        if (strlen($a[1]) > 3 || strlen($b[1]) > 3
            || $kolomAkhir - $kolomAwal >= self::MAKS_SEL_RENTANG
            || $barisAkhir - $barisAwal >= self::MAKS_SEL_RENTANG
            || ($kolomAkhir - $kolomAwal + 1) * ($barisAkhir - $barisAwal + 1) > self::MAKS_SEL_RENTANG) {
            throw new \RuntimeException('rentang terlalu besar');
        }
        $nilai = [];
        for ($k = $kolomAwal; $k <= $kolomAkhir; $k++) {
            for ($r = $barisAwal; $r <= $barisAkhir; $r++) {
                $sel = $hurufKe($k) . $r;
                if (array_key_exists($sel, $this->petaSel) && is_numeric($this->petaSel[$sel])) {
                    $nilai[] = (float) $this->petaSel[$sel];
                }
            }
        }
        return $nilai;
    }

    private function parseFungsi(string $nama): mixed
    {
        $this->harapOp('(');
        if ($nama === 'IF') {
            $syarat = $this->parsePerbandingan();
            $this->harapOp(',');
            $benar = $this->parsePerbandingan();
            $salah = '';
            $t = $this->lihat();
            if ($t && $t[0] === 'op' && $t[1] === ',') {
                $this->ambil();
                $salah = $this->parsePerbandingan();
            }
            $this->harapOp(')');
            return $syarat ? $benar : $salah;
        }
        if (in_array($nama, ['SUM', 'AVERAGE', 'MAX', 'MIN', 'COUNT'], true)) {
            $angka = [];
            while (true) {
                $t = $this->lihat();
                if ($t && $t[0] === 'sel' && str_contains($t[1], ':')) {
                    $this->ambil();
                    $angka = array_merge($angka, $this->nilaiRentang($t[1]));
                } else {
                    $v = $this->parsePerbandingan();
                    if (is_numeric($v)) $angka[] = (float) $v;
                }
                $t = $this->lihat();
                if ($t && $t[0] === 'op' && $t[1] === ',') { $this->ambil(); continue; }
                break;
            }
            $this->harapOp(')');
            if ($nama === 'COUNT') return count($angka);
            if (!$angka) throw new \RuntimeException('tidak ada angka');
            return match ($nama) {
                'SUM' => array_sum($angka),
                'AVERAGE' => array_sum($angka) / count($angka),
                'MAX' => max($angka),
                'MIN' => min($angka),
            };
        }
        if ($nama === 'COUNTIF') {
            $t = $this->ambil();
            if (!$t || $t[0] !== 'sel' || !str_contains($t[1], ':')) {
                throw new \RuntimeException('COUNTIF butuh rentang');
            }
            $angka = $this->nilaiRentang($t[1]);
            $this->harapOp(',');
            $kriteria = $this->parsePerbandingan();
            $this->harapOp(')');
            if (is_string($kriteria) && preg_match('/^(>=|<=|<>|>|<|=)\s*(-?\d+(?:[.,]\d+)?)$/', trim($kriteria), $m)) {
                $batas = (float) str_replace(',', '.', $m[2]);
                $op = $m[1];
            } elseif (is_numeric($kriteria)) {
                $batas = (float) $kriteria;
                $op = '=';
            } else {
                throw new \RuntimeException('kriteria COUNTIF tidak valid');
            }
            $jumlah = 0;
            foreach ($angka as $v) {
                $cocok = match ($op) {
                    '>=' => $v >= $batas, '<=' => $v <= $batas, '<>' => $v != $batas,
                    '>' => $v > $batas, '<' => $v < $batas, default => $v == $batas,
                };
                if ($cocok) $jumlah++;
            }
            return $jumlah;
        }
        throw new \RuntimeException('fungsi tidak dikenal');
    }
}
