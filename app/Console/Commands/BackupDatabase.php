<?php
namespace App\Console\Commands;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class BackupDatabase extends Command
{
    protected $signature = 'backup:database {--simpan=30 : Hari retensi file backup}';
    protected $description = 'Backup logis database ke storage/app/backups (JSON per baris, gzip), prune lama';

    public function handle(): int
    {
        $kecuali = ['sessions','cache','cache_locks','jobs','job_batches','failed_jobs','password_reset_tokens'];
        $tabel = DB::connection()->getDriverName() === 'sqlite'
            ? collect(DB::select("SELECT name FROM sqlite_master WHERE type='table'"))->pluck('name')
            : collect(DB::select('SHOW TABLES'))->map(fn ($r) => array_values((array) $r)[0]);
        $tabel = $tabel->reject(fn ($t) => in_array($t, $kecuali, true))->values();
        Storage::makeDirectory('backups');
        $path = Storage::path('backups/backup-' . now()->format('Ymd-His') . '.json.gz');
        $gz = gzopen($path, 'wb9');
        gzwrite($gz, json_encode(['dibuat_pada' => now()->toIso8601String(), 'tabel' => $tabel->all()]) . "\n");
        $total = 0;
        foreach ($tabel as $t) {
            DB::table($t)->orderBy(DB::raw('1'))->chunk(500, function ($rows) use ($gz, $t, &$total) {
                foreach ($rows as $row) { gzwrite($gz, json_encode(['tabel' => $t, 'baris' => $row]) . "\n"); $total++; }
            });
        }
        gzclose($gz);
        foreach (Storage::files('backups') as $f) {
            if (Storage::lastModified($f) < now()->subDays((int) $this->option('simpan'))->timestamp) Storage::delete($f);
        }
        $this->info("Backup selesai: {$path} ({$total} baris, " . $tabel->count() . ' tabel)');
        return self::SUCCESS;
    }
}
