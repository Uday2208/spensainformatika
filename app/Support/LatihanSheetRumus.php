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

    /** Hasil rumus (angka/teks) atau null bila rumus tidak bisa dinilai. */
    public static function nilai(string $rumus, array $petaSel): mixed
    {
        $rumus = trim($rumus);
        if ($rumus === '' || $rumus[0] !== '=') {
            return null;
        }
        $penilai = new self();
        $penilai->petaSel = $petaSel;
        $penilai->token = $penilai->tokenisasi(substr($rumus, 1));
        if ($penilai->token === null) {
            return null;
        }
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
        $atas = strtoupper($rumus);
        if ($fungsi) {
            return (bool) preg_match('/(^|[^A-Z])' . preg_quote(strtoupper($fungsi), '/') . '\s*\(/', $atas);
        }
        return (bool) preg_match('/[A-Z]+\d+/', $atas);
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
            if (str_contains('+-*/%(),:<>=$', $c)) {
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
        $nilai = [];
        for ($k = $kolomKe($a[1]); $k <= $kolomKe($b[1]); $k++) {
            for ($r = (int) $a[2]; $r <= (int) $b[2]; $r++) {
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
