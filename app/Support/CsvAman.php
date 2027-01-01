<?php

namespace App\Support;

/**
 * Netralisasi CSV injection (audit butir 35): sel yang diawali
 * =, +, -, @ (atau tab/CR lalu karakter itu) bisa dijalankan sebagai
 * rumus oleh Excel/LibreOffice. Awalan berbahaya diberi apostrof
 * sehingga tampil sebagai teks biasa. Angka murni tidak diubah.
 */
class CsvAman
{
    public static function sel($nilai)
    {
        if (! is_string($nilai) || $nilai === '') {
            return $nilai;
        }
        $cek = ltrim($nilai, " \t\r\n");
        // Placeholder '-' dan angka negatif murni bukan rumus.
        if (preg_match('/^[=+\-@]\S/', $cek) && ! is_numeric($cek)) {
            return "'".$nilai;
        }

        return $nilai;
    }

    /** @param array<int,mixed> $baris */
    public static function baris(array $baris): array
    {
        return array_map(fn ($v) => self::sel($v), $baris);
    }
}
