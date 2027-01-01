<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tahap 5 audit 18 Des 2026 (butir 27): satu sesi aktif per siswa
 * per ujian. Token sesi acak disimpan di hasil_ujians.sesi_aktif;
 * perangkat lain yang membuka ujian yang sama ditolak sampai siswa
 * masuk lagi memakai token ujian (mengambil alih sesi secara sadar).
 * Idempoten agar aman dijalankan ulang dari tombol Pembaruan Database.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('hasil_ujians') && ! Schema::hasColumn('hasil_ujians', 'sesi_aktif')) {
            Schema::table('hasil_ujians', function (Blueprint $table) {
                $table->string('sesi_aktif', 64)->nullable();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('hasil_ujians') && Schema::hasColumn('hasil_ujians', 'sesi_aktif')) {
            Schema::table('hasil_ujians', function (Blueprint $table) {
                $table->dropColumn('sesi_aktif');
            });
        }
    }
};
