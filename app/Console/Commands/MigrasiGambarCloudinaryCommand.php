<?php

namespace App\Console\Commands;

use App\Services\CloudinaryStorage;
use App\Services\MigrasiGambarCloudinary;
use Illuminate\Console\Command;

class MigrasiGambarCloudinaryCommand extends Command
{
    protected $signature = 'gambar:migrasi-cloudinary {--dry-run} {--batas=100}';

    protected $description = 'Pindahkan gambar base64 lama di database ke Cloudinary (idempoten, fallback aman)';

    public function handle(): int
    {
        if (! CloudinaryStorage::terkonfigurasi()) {
            $this->error('Cloudinary belum terkonfigurasi. Isi CLOUDINARY_CLOUD_NAME, CLOUDINARY_API_KEY, CLOUDINARY_API_SECRET di env (Vercel), lalu ulangi.');

            return self::FAILURE;
        }
        $hasil = MigrasiGambarCloudinary::jalankan(max(1, (int) $this->option('batas')), (bool) $this->option('dry-run'));
        $this->info("Diproses {$hasil['diproses']}, berhasil {$hasil['berhasil']}, gagal {$hasil['gagal']}, sisa base64 {$hasil['sisa']}.");

        return $hasil['gagal'] > 0 ? self::FAILURE : self::SUCCESS;
    }
}
