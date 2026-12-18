<?php

namespace App\Support;

use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

/**
 * Backup logis database terenkripsi (audit butir 4).
 *
 * Isi backup sama seperti sebelumnya (JSON per baris, gzip), tetapi
 * file yang keluar server selalu terenkripsi dengan APP_KEY aplikasi
 * (Crypt::encryptString atas base64 gzip, ekstensi .json.gz.enc).
 * Membukanya: php artisan backup:buka <file.enc> di server/lokal yang
 * APP_KEY-nya sama (atau APP_PREVIOUS_KEYS memuat kunci lama).
 */
class BackupTerenkripsi
{
    public const TABEL_DIKECUALIKAN = ['sessions', 'cache', 'cache_locks', 'jobs', 'job_batches', 'failed_jobs', 'password_reset_tokens'];

    /** Tulis backup gzip (belum terenkripsi) ke $path. Kembalikan jumlah baris. */
    public static function tulisGzip(string $path): int
    {
        $gz = gzopen($path, 'wb9');
        if ($gz === false) {
            throw new \RuntimeException('Tidak bisa membuat file backup sementara.');
        }
        try {
            $tabel = DB::connection()->getDriverName() === 'sqlite'
                ? collect(DB::select("SELECT name FROM sqlite_master WHERE type='table'"))->pluck('name')
                : collect(DB::select('SHOW TABLES'))->map(fn ($r) => array_values((array) $r)[0]);
            $tabel = $tabel->reject(fn ($t) => in_array($t, self::TABEL_DIKECUALIKAN, true))->values();
            gzwrite($gz, json_encode(['dibuat_pada' => now()->toIso8601String(), 'tabel' => $tabel->all()], JSON_INVALID_UTF8_SUBSTITUTE) . "\n");
            $total = 0;
            foreach ($tabel as $t) {
                DB::table($t)->orderBy(DB::raw('1'))->chunk(500, function ($rows) use ($gz, $t, &$total) {
                    foreach ($rows as $row) {
                        gzwrite($gz, json_encode(['tabel' => $t, 'baris' => $row], JSON_INVALID_UTF8_SUBSTITUTE) . "\n");
                        $total++;
                    }
                });
            }
            return $total;
        } finally {
            gzclose($gz);
        }
    }

    /** Enkripsi file gzip menjadi file .enc; kembalikan path file .enc. */
    public static function enkripsiFile(string $pathGzip): string
    {
        $isi = file_get_contents($pathGzip);
        if ($isi === false) {
            throw new \RuntimeException('File backup sementara tidak terbaca.');
        }
        $pathEnc = $pathGzip . '.enc';
        if (file_put_contents($pathEnc, Crypt::encryptString(base64_encode($isi))) === false) {
            throw new \RuntimeException('Tidak bisa menulis file backup terenkripsi.');
        }
        return $pathEnc;
    }

    /** Dekripsi file .enc menjadi gzip di $pathKeluar. */
    public static function dekripsiFile(string $pathEnc, string $pathKeluar): void
    {
        $isi = file_get_contents($pathEnc);
        if ($isi === false) {
            throw new \RuntimeException('File backup terenkripsi tidak terbaca.');
        }
        $gzip = base64_decode(Crypt::decryptString(trim($isi)), true);
        if ($gzip === false || file_put_contents($pathKeluar, $gzip) === false) {
            throw new \RuntimeException('Hasil dekripsi backup tidak valid.');
        }
    }
}
