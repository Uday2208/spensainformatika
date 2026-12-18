<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Latihan Sheet kelas 7 (keputusan Wahyu 18 Des 2026): pengaturan
 * aktif/nonaktif menu per kelas, aktif/nonaktif per soal per kelas,
 * dan progres siswa. Idempoten, dijalankan lewat tombol Pembaruan
 * Database admin. Modul lain tidak disentuh.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('latihan_sheet_pengaturans')) {
            Schema::create('latihan_sheet_pengaturans', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('kelas_id')->unique();
                $table->unsignedBigInteger('guru_id')->nullable();
                $table->boolean('aktif')->default(false);
                $table->timestamps();
            });
        }
        if (!Schema::hasTable('latihan_sheet_soal_kelas')) {
            Schema::create('latihan_sheet_soal_kelas', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('kelas_id');
                $table->string('soal_kode', 64);
                $table->boolean('aktif')->default(true);
                $table->timestamps();
                $table->unique(['kelas_id', 'soal_kode']);
            });
        }
        if (!Schema::hasTable('latihan_sheet_kelompok_kelas')) {
            Schema::create('latihan_sheet_kelompok_kelas', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('kelas_id');
                $table->string('kelompok', 64);
                $table->boolean('aktif')->default(true);
                $table->timestamps();
                $table->unique(['kelas_id', 'kelompok']);
            });
        }
        if (!Schema::hasTable('latihan_sheet_progres')) {
            Schema::create('latihan_sheet_progres', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('siswa_id');
                $table->string('soal_kode', 64);
                $table->boolean('selesai')->default(false);
                $table->unsignedInteger('percobaan')->default(0);
                $table->unsignedInteger('petunjuk_dipakai')->default(0);
                $table->text('jawaban_terakhir')->nullable();
                $table->timestamp('selesai_at')->nullable();
                $table->timestamps();
                $table->unique(['siswa_id', 'soal_kode']);
                $table->index('siswa_id');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('latihan_sheet_progres');
        Schema::dropIfExists('latihan_sheet_kelompok_kelas');
        Schema::dropIfExists('latihan_sheet_soal_kelas');
        Schema::dropIfExists('latihan_sheet_pengaturans');
    }
};
