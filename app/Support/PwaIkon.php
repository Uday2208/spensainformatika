<?php

namespace App\Support;

/**
 * Ikon PWA logo SMP Negeri 1 Sumedang, tertanam agar tetap jalan
 * di runtime tanpa GD. Data base64 di app/Support/data/ agar file
 * kode tidak membengkak (anti-slop tahap 18); dibuat dari logo
 * resmi pengaturan aplikasi.
 */
class PwaIkon
{
    public static function png(int $size): ?string
    {
        if (!in_array($size, [192, 512], true)) {
            return null;
        }
        $data = @file_get_contents(__DIR__ . "/data/pwa-ikon-$size.b64.txt");

        return $data === false ? null : base64_decode(trim($data));
    }
}
