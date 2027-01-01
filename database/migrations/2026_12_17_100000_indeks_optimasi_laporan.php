<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::connection()->getDriverName() !== 'mysql') {
            return;
        } // indeks information_schema khusus MySQL
        $indexes = [
            'absensis' => ['idx_abs_periode_tanggal' => ['periode_id', 'tanggal', 'status'], 'idx_abs_tanggal_status' => ['tanggal', 'status']],
            'nilais' => ['idx_nilai_periode_bab' => ['periode_id', 'bab_id', 'siswa_id'], 'idx_nilai_created' => ['created_at']],
            'jurnal_mengajars' => ['idx_jurnal_periode_kelas' => ['periode_id', 'kelas_id', 'tanggal'], 'idx_jurnal_guru_tanggal' => ['guru_id', 'tanggal']],
            'ujians' => ['idx_ujian_guru_status' => ['guru_id', 'status', 'periode_id']],
            'hasil_ujians' => ['idx_hasil_ujian_status' => ['ujian_id', 'status']],
            'siswas' => ['idx_siswa_kelas_nis' => ['kelas_id', 'nis']],
            'users' => ['idx_users_role' => ['role']],
            'komentars' => ['idx_komentar_created' => ['created_at']],
            'tugas' => ['idx_tugas_kelas_deadline' => ['kelas_id', 'deadline']],
            'artikels' => ['idx_artikel_created' => ['created_at']],
        ];
        foreach ($indexes as $table => $list) {
            if (! Schema::hasTable($table)) {
                continue;
            }
            foreach ($list as $name => $cols) {
                if (collect($cols)->contains(fn ($c) => ! Schema::hasColumn($table, $c))) {
                    continue;
                }
                $exists = DB::selectOne('SELECT COUNT(*) c FROM information_schema.statistics WHERE table_schema=DATABASE() AND table_name=? AND index_name=?', [$table, $name]);
                if (! $exists || ! $exists->c) {
                    try {
                        DB::statement("ALTER TABLE `$table` ADD INDEX `$name` (`".implode('`,`', $cols).'`)');
                    } catch (Throwable $e) {
                    }
                }
            }
        }
    }

    public function down(): void {}
};
