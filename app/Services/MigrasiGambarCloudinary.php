<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Pindahkan gambar data URI (base64) lama di database ke Cloudinary.
 * Idempoten: nilai yang sudah URL dilewati. Nilai lama hanya diganti
 * setelah upload terkonfirmasi; gagal = data lama utuh (fallback aman).
 * Diproses bertahap per panggilan agar tidak timeout di Vercel.
 */
class MigrasiGambarCloudinary
{
    /** Sumber: [tabel, kolom, direktori, json?] */
    private const SUMBER = [
        ['settings', 'value', 'logo', false],
        ['users', 'avatar', 'avatars', false],
        ['artikels', 'gambar', 'artikels', true],
        ['materis', 'foto', 'materis', false],
        ['tugas', 'file_tugas', 'tugas', false],
    ];

    public static function sisa(): int
    {
        $total = 0;
        foreach (self::SUMBER as [$tabel, $kolom]) {
            if (Schema::hasTable($tabel) && Schema::hasColumn($tabel, $kolom)) {
                $total += DB::table($tabel)->where($kolom, 'like', 'data:image%')->count();
                if ($tabel === 'artikels') {
                    $total += DB::table($tabel)->where($kolom, 'like', '%data:image%')
                        ->where($kolom, 'not like', 'data:image%')->count();
                }
            }
        }

        return $total;
    }

    /** @return array{diproses:int,berhasil:int,gagal:int,sisa:int} */
    public static function jalankan(int $batas = 20, bool $dryRun = false): array
    {
        $hasil = ['diproses' => 0, 'berhasil' => 0, 'gagal' => 0, 'sisa' => self::sisa()];
        if ($dryRun || ! CloudinaryStorage::terkonfigurasi()) {
            return $hasil;
        }
        foreach (self::SUMBER as [$tabel, $kolom, $dir, $json]) {
            if ($hasil['diproses'] >= $batas || ! Schema::hasTable($tabel) || ! Schema::hasColumn($tabel, $kolom)) {
                continue;
            }
            $rows = DB::table($tabel)->select('id', $kolom)
                ->where($kolom, 'like', '%data:image%')
                ->limit($batas - $hasil['diproses'])->get();
            foreach ($rows as $row) {
                $lama = (string) $row->{$kolom};
                if ($json) {
                    $daftar = json_decode($lama, true);
                    if (! is_array($daftar)) {
                        continue;
                    }
                    $baru = [];
                    $okSemua = true;
                    foreach ($daftar as $item) {
                        if (is_string($item) && str_starts_with($item, 'data:image')) {
                            $url = self::uploadDataUri($item, $dir);
                            if ($url === null) {
                                $okSemua = false;
                                break;
                            }
                            $baru[] = $url;
                        } else {
                            $baru[] = $item;
                        }
                    }
                    $hasil['diproses']++;
                    if ($okSemua && DB::table($tabel)->where('id', $row->id)->where($kolom, $lama)
                        ->update([$kolom => json_encode($baru)])) {
                        $hasil['berhasil']++;
                    } else {
                        $hasil['gagal']++;
                    }
                } elseif (str_starts_with($lama, 'data:image')) {
                    $hasil['diproses']++;
                    $url = self::uploadDataUri($lama, $dir);
                    if ($url !== null && DB::table($tabel)->where('id', $row->id)->where($kolom, $lama)
                        ->update([$kolom => $url])) {
                        $hasil['berhasil']++;
                    } else {
                        $hasil['gagal']++;
                    }
                }
            }
        }
        $hasil['sisa'] = self::sisa();

        return $hasil;
    }

    public static function uploadDataUri(string $dataUri, string $directory): ?string
    {
        if (! preg_match('#^data:(image/[a-z0-9.+-]+);base64,(.+)$#s', $dataUri, $m)) {
            return null;
        }
        $bytes = base64_decode($m[2], true);

        return $bytes === false ? null : CloudinaryStorage::uploadBytes($bytes, $m[1], $directory);
    }
}
