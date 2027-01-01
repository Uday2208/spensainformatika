<?php

namespace App\Support;

/** Evaluator rumus sheet: fungsi Kelas 7 + Kelas 8 (SUMIF COUNTIF AVERAGEIF MEDIAN LARGE SMALL AND OR NOT VLOOKUP INDEX MATCH COUNTA), rentang, perbandingan, aritmetika dasar. */
class RumusSheet
{
    public static function nilai(string $rumus, array $tabel): mixed
    {
        $rumus = trim($rumus);
        if (! str_starts_with($rumus, '=')) {
            throw new \InvalidArgumentException('Rumus diawali =');
        }

        return self::expr(substr($rumus, 1), $tabel);
    }

    private static function sel(string $a, array $t): mixed
    {
        if (! preg_match('/^([A-Z]+)(\d+)$/i', $a, $m)) {
            return null;
        }
        $c = 0;
        foreach (str_split(strtoupper($m[1])) as $ch) {
            $c = $c * 26 + (ord($ch) - 64);
        }

        return $t[(int) $m[2] - 1][$c - 1] ?? null;
    }

    private static function expr(string $e, array $t): mixed
    {
        $e = trim($e);
        $isFn = preg_match('/^(SUM|AVERAGE|MAX|MIN|COUNT|COUNTA|IF|SUMIF|COUNTIF|AVERAGEIF|MEDIAN|LARGE|SMALL|AND|OR|NOT|VLOOKUP|INDEX|MATCH|SQRT|ABS|ROUND|POWER|MOD|INT|PRODUCT)\(/i', $e, $fm);
        if ($isFn) { // panggilan fungsi utuh hanya bila kurung pertamanya menutup di akhir
            $depth = 0;
            $dalam = false;
            $utuh = false;
            for ($k = strpos($e, '('); $k < strlen($e); $k++) {
                if ($e[$k] === '"') {
                    $dalam = ! $dalam;
                }
                if (! $dalam) {
                    if ($e[$k] === '(') {
                        $depth++;
                    }if ($e[$k] === ')') {
                        $depth--;
                        if (! $depth) {
                            $utuh = $k === strlen($e) - 1;
                            break;
                        }
                    }
                }
            }
            $isFn = $utuh;
        }
        if ($isFn && preg_match('/^(SUM|AVERAGE|MAX|MIN|COUNT|COUNTA|IF|SUMIF|COUNTIF|AVERAGEIF|MEDIAN|LARGE|SMALL|AND|OR|NOT|VLOOKUP|INDEX|MATCH|SQRT|ABS|ROUND|POWER|MOD|INT|PRODUCT)\((.*)\)$/is', $e, $m)) {
            $fn = strtoupper($m[1]);
            $args = self::pisah($m[2]);
            if ($fn === 'IF') {
                if (count($args) < 2) {
                    throw new \InvalidArgumentException('IF butuh syarat dan hasil');
                }
                if (! self::expr($args[0], $t) && count($args) < 3) {
                    return false;
                }
                $v = self::expr($args[self::expr($args[0], $t) ? 1 : 2], $t);

                return $v;
            }
            if (in_array($fn, ['SQRT', 'ABS', 'INT'], true)) {
                $x = (float) self::expr($args[0] ?? '', $t);
                if ($fn === 'SQRT') {
                    if ($x < 0) {
                        throw new \InvalidArgumentException('SQRT negatif');
                    }

                    return sqrt($x);
                }

                return $fn === 'ABS' ? abs($x) : floor($x);
            }
            if ($fn === 'ROUND') {
                $d = isset($args[1]) ? (int) self::expr($args[1], $t) : 0;

                return round((float) self::expr($args[0] ?? '', $t), $d);
            }
            if ($fn === 'POWER') {
                return (float) self::expr($args[0] ?? '', $t) ** (float) self::expr($args[1] ?? '', $t);
            }
            if ($fn === 'MOD') {
                $b = (float) self::expr($args[1] ?? '', $t);
                if ($b == 0) {
                    throw new \InvalidArgumentException('MOD dibagi nol');
                }
                $a = (float) self::expr($args[0] ?? '', $t);

                return $a - $b * floor($a / $b);
            }

            if (in_array($fn, ['SUMIF', 'COUNTIF', 'AVERAGEIF'], true)) {
                $rows = self::rentang($args[0] ?? '', $t);
                if ($rows === null || ! isset($args[1])) {
                    throw new \InvalidArgumentException($fn.' belum lengkap');
                }
                $crit = self::expr($args[1], $t);
                $sumRows = isset($args[2]) ? self::rentang($args[2], $t) : $rows;
                $total = 0.0;
                $jumlah = 0;
                $jumlahAngka = 0;
                foreach ($rows as $i => $row) {
                    foreach ($row as $j => $v) {
                        if (self::cocok($v, $crit)) {
                            $jumlah++;
                            $sv = $sumRows[$i][$j] ?? null;
                            if (is_numeric($sv)) {
                                $total += (float) $sv;
                                $jumlahAngka++;
                            }
                        }
                    }
                }
                if ($fn === 'COUNTIF') {
                    return $jumlah;
                }
                if ($fn === 'AVERAGEIF') {
                    if (! $jumlahAngka) {
                        throw new \InvalidArgumentException('Tidak ada data yang cocok');
                    }

                    return $total / $jumlahAngka;
                }

                return $total;
            }
            if ($fn === 'COUNTA') {
                $n = 0;
                foreach ($args as $a) {
                    $rows = self::rentang($a, $t);
                    if ($rows !== null) {
                        foreach ($rows as $row) {
                            foreach ($row as $v) {
                                if ($v !== null && $v !== '') {
                                    $n++;
                                }
                            }
                        }
                    } elseif (trim($a) !== '') {
                        if (preg_match('/^\$?[A-Z]+\$?\d+$/i', trim($a))) {
                            $v = self::sel(str_replace('$', '', trim($a)), $t);
                            if ($v !== null && $v !== '') {
                                $n++;
                            }
                        } else {
                            $n++;
                        }
                    }
                }

                return $n;
            }
            if ($fn === 'AND' || $fn === 'OR') {
                $bs = [];
                foreach ($args as $a) {
                    $rows = self::rentang($a, $t);
                    if ($rows !== null) {
                        foreach ($rows as $row) {
                            foreach ($row as $v) {
                                if (is_bool($v) || is_numeric($v)) {
                                    $bs[] = (bool) $v;
                                }
                            }
                        }
                    } else {
                        $bs[] = (bool) self::expr($a, $t);
                    }
                }
                if (! $bs) {
                    throw new \InvalidArgumentException($fn.' butuh syarat');
                }

                return $fn === 'AND' ? ! in_array(false, $bs, true) : in_array(true, $bs, true);
            }
            if ($fn === 'NOT') {
                return ! self::expr($args[0] ?? '', $t);
            }
            if ($fn === 'VLOOKUP') {
                $cari = self::expr($args[0] ?? '', $t);
                $rows = self::rentang($args[1] ?? '', $t);
                $kolom = (int) round((float) self::expr($args[2] ?? '1', $t));
                if ($rows === null || $kolom < 1) {
                    throw new \InvalidArgumentException('VLOOKUP belum lengkap');
                }
                $persis = ! (isset($args[3]) && preg_match('/^(true|1)$/i', trim($args[3])));
                if ($persis) {
                    foreach ($rows as $row) {
                        if (strcasecmp(trim((string) ($row[0] ?? '')), trim((string) $cari)) === 0) {
                            return $row[$kolom - 1] ?? null;
                        }
                    }
                    throw new \InvalidArgumentException('#N/A');
                }
                $terbaik = null;
                foreach ($rows as $row) {
                    if (is_numeric($row[0] ?? null) && is_numeric($cari) && (float) $row[0] <= (float) $cari) {
                        $terbaik = $row;
                    }
                }
                if ($terbaik === null) {
                    throw new \InvalidArgumentException('#N/A');
                }

                return $terbaik[$kolom - 1] ?? null;
            }
            if ($fn === 'INDEX') {
                $rows = self::rentang($args[0] ?? '', $t);
                $r = (int) round((float) self::expr($args[1] ?? '1', $t));
                $c = isset($args[2]) ? (int) round((float) self::expr($args[2], $t)) : 1;
                if ($rows === null || ! isset($rows[$r - 1])) {
                    throw new \InvalidArgumentException('#REF!');
                }

                return $rows[$r - 1][$c - 1] ?? null;
            }
            if ($fn === 'MATCH') {
                $cari = self::expr($args[0] ?? '', $t);
                $rows = self::rentang($args[1] ?? '', $t);
                if ($rows === null) {
                    throw new \InvalidArgumentException('MATCH butuh rentang');
                }
                $datar = [];
                foreach ($rows as $row) {
                    foreach ($row as $v) {
                        $datar[] = $v;
                    }
                }
                if (isset($args[2]) && preg_match('/^(1|true)$/i', trim($args[2]))) {
                    $terbaik = -1;
                    foreach ($datar as $i => $v) {
                        if (is_numeric($v) && is_numeric($cari) && (float) $v <= (float) $cari) {
                            $terbaik = $i;
                        }
                    }
                    if ($terbaik < 0) {
                        throw new \InvalidArgumentException('#N/A');
                    }

                    return $terbaik + 1;
                }
                foreach ($datar as $i => $v) {
                    if (strcasecmp(trim((string) $v), trim((string) $cari)) === 0) {
                        return $i + 1;
                    }
                }
                throw new \InvalidArgumentException('#N/A');
            }
            if ($fn === 'LARGE' || $fn === 'SMALL') {
                $rows = self::rentang($args[0] ?? '', $t);
                $vs = [];
                if ($rows !== null) {
                    foreach ($rows as $row) {
                        foreach ($row as $v) {
                            if (is_numeric($v)) {
                                $vs[] = (float) $v;
                            }
                        }
                    }
                } else {
                    $v = self::expr($args[0] ?? '', $t);
                    if (is_numeric($v)) {
                        $vs[] = (float) $v;
                    }
                }
                sort($vs);
                if ($fn === 'LARGE') {
                    $vs = array_reverse($vs);
                }
                $k = (int) round((float) self::expr($args[1] ?? '1', $t));
                if ($k < 1 || $k > count($vs)) {
                    throw new \InvalidArgumentException('#NUM!');
                }

                return $vs[$k - 1];
            }
            $vals = [];
            foreach ($args as $a) {
                $a = trim($a);
                if (preg_match('/^([A-Z]+\d+):([A-Z]+\d+)$/i', $a, $r)) {
                    preg_match('/^([A-Z]+)(\d+)$/i', $r[1], $x);
                    preg_match('/^([A-Z]+)(\d+)$/i', $r[2], $y);
                    $keKolom = function ($h) {
                        $c = 0;
                        foreach (str_split(strtoupper($h)) as $ch) {
                            $c = $c * 26 + (ord($ch) - 64);
                        }

                        return $c - 1;
                    };
                    $c1 = $keKolom($x[1]);
                    $c2 = $keKolom($y[1]);
                    for ($c = min($c1, $c2); $c <= max($c1, $c2); $c++) {
                        for ($row = min((int) $x[2], (int) $y[2]); $row <= max((int) $x[2], (int) $y[2]); $row++) {
                            $v = $t[$row - 1][$c] ?? null;
                            if (is_numeric($v)) {
                                $vals[] = (float) $v;
                            }
                        }
                    }
                } else {
                    $v = self::expr($a, $t);
                    if (is_numeric($v)) {
                        $vals[] = (float) $v;
                    }
                }
            }
            if (! $vals && $fn !== 'COUNT') {
                throw new \InvalidArgumentException('Rentang kosong');
            }
            if ($fn === 'MEDIAN') {
                sort($vals);
                $tengah = intdiv(count($vals), 2);

                return count($vals) % 2 ? $vals[$tengah] : ($vals[$tengah - 1] + $vals[$tengah]) / 2;
            }

            return match ($fn) {
                'SUM' => array_sum($vals),'AVERAGE' => array_sum($vals) / count($vals),'MAX' => max($vals),'MIN' => min($vals),'COUNT' => count($vals),'PRODUCT' => array_product($vals)
            };
        }
        if (preg_match('/^"([^"]*)"$/s', $e, $m)) {
            return $m[1];
        }
        if (preg_match('/^true$/i', $e)) {
            return true;
        }
        if (preg_match('/^false$/i', $e)) {
            return false;
        }
        if (preg_match('/^(.+?)(>=|<=|<>|>|<|=)(.+)$/s', $e, $m) && ! preg_match('/^\$?[A-Z]+\$?\d+$/i', $e)) {
            $l = self::expr($m[1], $t);
            $r = self::expr($m[3], $t);
            $sama = (is_numeric($l) && is_numeric($r)) ? (float) $l === (float) $r
              : strcasecmp(trim((string) $l), trim((string) $r)) === 0;

            return match ($m[2]) {
                '>' => $l > $r,'<' => $l < $r,'>=' => $l >= $r,'<=' => $l <= $r,'<>' => ! $sama,'=' => $sama
            };
        }
        if (preg_match('/^\$?[A-Z]+\$?\d+$/i', $e)) {
            $v = self::sel(str_replace('$', '', $e), $t);
            if (is_string($v) && preg_match('/^-?[0-9]+([.,][0-9]+)?%$/', trim($v))) {
                return (float) str_replace(',', '.', rtrim(trim($v), '%')) / 100;
            }

            return is_numeric($v) ? (float) $v : $v;
        }
        if (is_numeric(str_replace(',', '.', $e))) {
            return (float) str_replace(',', '.', $e);
        }

        // Aritmetika antar sel/angka/fungsi, mis. =B2*C2, =(B2+B3)/2, =SUM(B2:B6)*2.
        if (preg_match('/[+\-*\/^]/', $e)) {
            // Ganti panggilan fungsi (kurung seimbang) dengan nilainya dulu.
            $e2 = '';
            $i = 0;
            $n = strlen($e);
            $dalam = false;
            while ($i < $n) {
                $ch = $e[$i];
                if ($ch === '"') {
                    $dalam = ! $dalam;
                }
                if (! $dalam && preg_match('/\G(SUM|AVERAGE|MAX|MIN|COUNT|COUNTA|IF|SUMIF|COUNTIF|AVERAGEIF|MEDIAN|LARGE|SMALL|AND|OR|NOT|VLOOKUP|INDEX|MATCH|SQRT|ABS|ROUND|POWER|MOD|INT|PRODUCT)\(/i', $e, $fm, 0, $i)) {
                    $depth = 0;
                    $j = $i + strlen($fm[0]) - 1;
                    for (; $j < $n; $j++) {
                        if ($e[$j] === '(') {
                            $depth++;
                        }if ($e[$j] === ')') {
                            $depth--;
                            if (! $depth) {
                                break;
                            }
                        }
                    }
                    if ($j >= $n) {
                        throw new \InvalidArgumentException('Kurung belum ditutup');
                    }
                    $v = self::expr(substr($e, $i, $j - $i + 1), $t);
                    $e2 .= is_bool($v) ? ($v ? '1' : '0') : (is_numeric($v) ? (string) (float) $v : '0');
                    $i = $j + 1;

                    continue;
                }
                $e2 .= $ch;
                $i++;
            }
            $e = $e2;
            $ganti = preg_replace_callback('/\$?([A-Z]+)\$?(\d+)/i', function ($m) use ($t) {
                $v = self::sel($m[1].$m[2], $t);

                return is_numeric($v) ? (string) (float) $v : '0';
            }, $e);
            $ganti = str_replace(',', '.', $ganti);
            if (preg_match('/^[0-9+\-*\/^().%\s]+$/', $ganti)) {
                $token = [];
                $i = 0;
                $n = strlen($ganti);
                while ($i < $n) {
                    $ch = $ganti[$i];
                    if (ctype_space($ch)) {
                        $i++;

                        continue;
                    }
                    if (ctype_digit($ch) || $ch === '.') {
                        $j = $i;
                        while ($j < $n && (ctype_digit($ganti[$j]) || $ganti[$j] === '.')) {
                            $j++;
                        }
                        $v = (float) substr($ganti, $i, $j - $i);
                        $i = $j;
                        if ($i < $n && $ganti[$i] === '%') {
                            $v /= 100;
                            $i++;
                        }
                        $token[] = $v;

                        continue;
                    }
                    if (str_contains('+-*/^()', $ch)) {
                        $token[] = $ch;
                        $i++;

                        continue;
                    }
                    throw new \InvalidArgumentException('Rumus belum bisa dibaca');
                }
                $pos = 0;
                $primer = function () use (&$pos, $token, &$tambah, &$primer) {
                    $tk = $token[$pos++] ?? null;
                    if ($tk === '(') {
                        $v = $tambah();
                        if (($token[$pos++] ?? null) !== ')') {
                            throw new \InvalidArgumentException('Kurung belum ditutup');
                        }

                        return $v;
                    }
                    if ($tk === '-') {
                        return -$primer();
                    }
                    if ($tk === '+') {
                        return $primer();
                    }
                    if (! is_numeric($tk)) {
                        throw new \InvalidArgumentException('Rumus belum lengkap');
                    }

                    return (float) $tk;
                };
                $pangkat = function () use (&$pos, $token, $primer) {
                    $v = $primer();
                    while (($token[$pos] ?? null) === '^') {
                        $pos++;
                        $v = $v ** $primer();
                    }

                    return $v;
                };
                $kali = function () use (&$pos, $token, $pangkat) {
                    $v = $pangkat();
                    while (in_array($token[$pos] ?? null, ['*', '/'], true)) {
                        $op = $token[$pos++];
                        $r = $pangkat();
                        if ($op === '/' && $r == 0) {
                            throw new \InvalidArgumentException('Tidak bisa membagi dengan nol');
                        }
                        $v = $op === '*' ? $v * $r : $v / $r;
                    }

                    return $v;
                };
                $tambah = function () use (&$pos, $token, $kali) {
                    $v = $kali();
                    while (in_array($token[$pos] ?? null, ['+', '-'], true)) {
                        $op = $token[$pos++];
                        $r = $kali();
                        $v = $op === '+' ? $v + $r : $v - $r;
                    }

                    return $v;
                };
                $hasil = $tambah();
                if ($pos < count($token)) {
                    throw new \InvalidArgumentException('Rumus belum lengkap');
                }

                return $hasil;
            }
        }
        throw new \InvalidArgumentException('Rumus belum bisa dibaca');
    }

    private static function rentang(string $a, array $t): ?array
    {
        if (! preg_match('/^\$?([A-Z]+)\$?(\d+):\$?([A-Z]+)\$?(\d+)$/i', trim($a), $r)) {
            return null;
        }
        $kolom = function ($huruf) {
            $c = 0;
            foreach (str_split(strtoupper($huruf)) as $ch) {
                $c = $c * 26 + (ord($ch) - 64);
            }

            return $c - 1;
        };
        $c1 = $kolom($r[1]);
        $c2 = $kolom($r[3]);
        $rows = [];
        for ($row = min((int) $r[2], (int) $r[4]); $row <= max((int) $r[2], (int) $r[4]); $row++) {
            $baris = [];
            for ($c = min($c1, $c2); $c <= max($c1, $c2); $c++) {
                $baris[] = $t[$row - 1][$c] ?? null;
            }
            $rows[] = $baris;
        }

        return $rows;
    }

    private static function cocok($v, $crit): bool
    {
        if ($v === null || $v === '') {
            return $crit === '' || $crit === null;
        }
        if (is_string($crit) && preg_match('/[*?]/', $crit) && ! preg_match('/^(>=|<=|<>|>|<|=)/', $crit)) {
            $pola = '/^'.str_replace(['\*', '\?'], ['.*', '.'], preg_quote($crit, '/')).'$/i';

            return (bool) preg_match($pola, (string) $v);
        }
        if (is_string($crit) && preg_match('/^(>=|<=|<>|>|<|=)(.+)$/', $crit, $m)) {
            $kanan = is_numeric($m[2]) ? (float) $m[2] : $m[2];

            return match ($m[1]) {
                '>' => $v > $kanan,'<' => $v < $kanan,'>=' => $v >= $kanan,'<=' => $v <= $kanan,
                '<>' => strcasecmp((string) $v, (string) $kanan) !== 0,'=' => strcasecmp((string) $v, (string) $kanan) === 0
            };
        }
        if (is_numeric($v) && is_numeric($crit)) {
            return abs((float) $v - (float) $crit) < 0.000001;
        }

        return strcasecmp(trim((string) $v), trim((string) $crit)) === 0;
    }

    private static function pisah(string $s): array
    {
        // Ada ; di tingkat atas => koma adalah desimal (ROUND(3,14;2)).
        $adaTitikKoma = false;
        $dalam0 = false;
        $depth0 = 0;
        foreach (str_split($s) as $ch) {
            if ($ch === '"') {
                $dalam0 = ! $dalam0;
            }
            if (! $dalam0) {
                if ($ch === '(') {
                    $depth0++;
                } if ($ch === ')') {
                    $depth0--;
                }
                if ($ch === ';' && $depth0 === 0) {
                    $adaTitikKoma = true;
                }
            }
        }
        $out = [];
        $buf = '';
        $dalam = false;
        $depth = 0;
        foreach (str_split($s) as $ch) {
            if ($ch === '"') {
                $dalam = ! $dalam;
            }
            if (! $dalam) {
                if ($ch === '(') {
                    $depth++;
                } if ($ch === ')') {
                    $depth--;
                }
                if ($depth === 0 && ($ch === ';' || ($ch === ',' && ! $adaTitikKoma))) {
                    $out[] = $buf;
                    $buf = '';

                    continue;
                }
            }
            $buf .= $ch;
        }
        $out[] = $buf;

        return $out;
    }

    public static function benar(string $rumusSiswa, $soal): bool
    {
        if ($soal->pemeriksaan === 'wajib_fungsi' && ! preg_match('/\b'.preg_quote($soal->fungsi, '/').'\s*\(/i', $rumusSiswa)) {
            return false;
        }
        try {
            $a = self::nilai($rumusSiswa, $soal->tabel);
            $b = self::nilai($soal->rumus_diharapkan, $soal->tabel);
        } catch (\Throwable) {
            return false;
        }
        if (is_numeric($a) && is_numeric($b)) {
            return abs((float) $a - (float) $b) < 0.01;
        }

        return strcasecmp(trim((string) $a), trim((string) $b)) === 0;
    }
}
