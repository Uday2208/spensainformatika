<?php

namespace App\Console\Commands;

use App\Support\BackupTerenkripsi;
use Illuminate\Console\Command;

class BukaBackupDatabase extends Command
{
    protected $signature = 'backup:buka {file : File .json.gz.enc hasil backup} {--keluar= : Path file .json.gz hasil dekripsi}';

    protected $description = 'Dekripsi backup database .json.gz.enc menjadi .json.gz (butuh APP_KEY yang sama)';

    public function handle(): int
    {
        $file = (string) $this->argument('file');
        if (! is_file($file)) {
            $this->error("File tidak ditemukan: {$file}");

            return self::FAILURE;
        }
        $keluar = (string) ($this->option('keluar') ?: preg_replace('/\\.enc$/', '', $file));
        try {
            BackupTerenkripsi::dekripsiFile($file, $keluar);
        } catch (\Throwable $e) {
            $this->error('Dekripsi gagal. Pastikan APP_KEY sama dengan saat backup dibuat (atau kunci lama ada di APP_PREVIOUS_KEYS).');

            return self::FAILURE;
        }
        $this->info("Backup terbuka: {$keluar}");

        return self::SUCCESS;
    }
}
