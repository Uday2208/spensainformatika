<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Menu Anak Bermasalah: catatan manual guru/wali (keputusan Wahyu
 * 18 Des 2026), bukan deteksi otomatis. Idempoten.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('anak_bermasalahs')) {
            Schema::create('anak_bermasalahs', function (Blueprint $t) {
                $t->id();
                $t->foreignId('siswa_id')->constrained('siswas')->cascadeOnDelete();
                $t->unsignedBigInteger('kelas_id')->nullable()->index();
                $t->foreignId('guru_id')->constrained('users')->cascadeOnDelete();
                $t->string('peran', 20)->default('mapel'); // mapel | wali
                $t->unsignedBigInteger('periode_id')->nullable()->index();
                $t->date('tanggal');
                $t->text('masalah');
                $t->text('tindak_lanjut')->nullable();
                $t->string('status', 20)->default('aktif')->index(); // aktif | selesai
                $t->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('anak_bermasalahs');
    }
};
