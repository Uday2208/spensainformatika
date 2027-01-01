<?php

namespace App\Console\Commands;

use App\Support\BackupTerenkripsi;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class BackupDatabase extends Command
{
    protected $signature = 'backup:database {--simpan=30 : Hari retensi file backup}';

    protected $description = 'Backup logis database terenkripsi ke storage/app/backups (.json.gz.enc), prune lama';

    public function handle(): int
    {
        Storage::makeDirectory('backups');
        $pathGzip = Storage::path('backups/backup-'.now()->format('Ymd-His').'.json.gz');
        $total = BackupTerenkripsi::tulisGzip($pathGzip);
        $pathEnc = BackupTerenkripsi::enkripsiFile($pathGzip);
        @unlink($pathGzip);
        foreach (Storage::files('backups') as $f) {
            if (Storage::lastModified($f) < now()->subDays((int) $this->option('simpan'))->timestamp) {
                Storage::delete($f);
            }
        }
        $this->info("Backup terenkripsi selesai: {$pathEnc} ({$total} baris)");

        return self::SUCCESS;
    }
}
