<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Audit tahap 2:
 * 1. Presensi Wali Kelas vs Informatika dipisah lewat kolom sumber
 *    (wali/mapel) + snapshot kelas_id/guru_id; unique menjadi
 *    siswa_id + tanggal + sumber. Data lama tidak bisa dibedakan
 *    sumbernya, diberi label bawaan 'mapel'.
 * 2. Soft delete (arsip) siswa, guru (users), kelas: hapus tidak lagi
 *    permanen berantai.
 * 3. Tabel audit_logs mencatat aksi penting.
 *
 * Idempoten dan aman dijalankan ulang lewat tombol Pembaruan Database.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('absensis')) {
            if (! Schema::hasColumn('absensis', 'sumber')) {
                Schema::table('absensis', function (Blueprint $table) {
                    $table->string('sumber', 10)->default('mapel')->index();
                });
            }
            if (! Schema::hasColumn('absensis', 'kelas_id')) {
                Schema::table('absensis', function (Blueprint $table) {
                    $table->foreignId('kelas_id')->nullable()->constrained('kelas')->nullOnDelete();
                });
            }
            if (! Schema::hasColumn('absensis', 'guru_id')) {
                Schema::table('absensis', function (Blueprint $table) {
                    $table->foreignId('guru_id')->nullable()->constrained('users')->nullOnDelete();
                });
            }
            // Snapshot kelas untuk baris lama (kelas siswa saat ini).
            try {
                DB::statement('UPDATE absensis SET kelas_id = (SELECT kelas_id FROM siswas WHERE siswas.id = absensis.siswa_id) WHERE kelas_id IS NULL');
            } catch (Throwable $e) {
                // Snapshot bersifat pelengkap; kegagalan tidak menggagalkan migrasi.
            }
            // Unique lama siswa+tanggal diganti siswa+tanggal+sumber.
            try {
                Schema::table('absensis', function (Blueprint $table) {
                    $table->dropUnique(['siswa_id', 'tanggal']);
                });
            } catch (Throwable $e) {
                // Sudah terhapus pada jalan sebelumnya.
            }
            try {
                Schema::table('absensis', function (Blueprint $table) {
                    $table->unique(['siswa_id', 'tanggal', 'sumber']);
                });
            } catch (Throwable $e) {
                // Sudah terbentuk pada jalan sebelumnya.
            }
        }

        foreach (['siswas', 'users', 'kelas'] as $tabel) {
            if (Schema::hasTable($tabel) && ! Schema::hasColumn($tabel, 'deleted_at')) {
                Schema::table($tabel, function (Blueprint $table) {
                    $table->softDeletes();
                });
            }
        }

        if (! Schema::hasTable('audit_logs')) {
            Schema::create('audit_logs', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('user_name')->nullable();
                $table->string('aksi', 60)->index();
                $table->string('objek_type', 60)->nullable();
                $table->unsignedBigInteger('objek_id')->nullable();
                $table->text('keterangan')->nullable();
                $table->string('ip', 45)->nullable();
                $table->timestamps();
                $table->index(['objek_type', 'objek_id']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
        foreach (['siswas', 'users', 'kelas'] as $tabel) {
            if (Schema::hasTable($tabel) && Schema::hasColumn($tabel, 'deleted_at')) {
                Schema::table($tabel, fn (Blueprint $table) => $table->dropSoftDeletes());
            }
        }
        if (Schema::hasTable('absensis')) {
            try {
                Schema::table('absensis', fn (Blueprint $table) => $table->dropUnique(['siswa_id', 'tanggal', 'sumber']));
            } catch (Throwable $e) {
            }
            foreach (['guru_id', 'kelas_id', 'sumber'] as $kolom) {
                if (Schema::hasColumn('absensis', $kolom)) {
                    Schema::table('absensis', fn (Blueprint $table) => $table->dropColumn($kolom));
                }
            }
        }
    }
};
