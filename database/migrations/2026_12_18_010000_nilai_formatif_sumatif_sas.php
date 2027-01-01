<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Struktur nilai disamakan contoh Daftar Nilai (keputusan Wahyu
 * 18 Des 2026): Formatif per TP dalam Lingkup Materi (master babs),
 * Sumatif Lingkup Materi, Sumatif Akhir Semester. Tabel lama nilais
 * tidak dihapus/diubah. Idempoten.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('tujuan_pembelajarans')) {
            Schema::create('tujuan_pembelajarans', function (Blueprint $t) {
                $t->id();
                $t->foreignId('bab_id')->constrained('babs')->cascadeOnDelete();
                $t->unsignedBigInteger('periode_id')->nullable()->index();
                $t->foreignId('guru_id')->nullable()->constrained('users')->nullOnDelete();
                $t->string('nama');
                $t->unsignedInteger('urutan')->default(1);
                $t->timestamps();
                $t->index(['bab_id', 'periode_id', 'urutan'], 'tp_bab_periode_urutan_idx');
            });
        }
        if (! Schema::hasTable('nilai_formatifs')) {
            Schema::create('nilai_formatifs', function (Blueprint $t) {
                $t->id();
                $t->foreignId('siswa_id')->constrained('siswas')->cascadeOnDelete();
                $t->foreignId('tujuan_pembelajaran_id')->constrained('tujuan_pembelajarans')->cascadeOnDelete();
                $t->unsignedBigInteger('periode_id')->nullable()->index();
                $t->foreignId('guru_id')->nullable()->constrained('users')->nullOnDelete();
                $t->decimal('nilai', 5, 2);
                $t->timestamps();
                $t->unique(['siswa_id', 'tujuan_pembelajaran_id', 'periode_id'], 'nilai_formatif_unik');
            });
        }
        if (! Schema::hasTable('nilai_sumatif_lingkups')) {
            Schema::create('nilai_sumatif_lingkups', function (Blueprint $t) {
                $t->id();
                $t->foreignId('siswa_id')->constrained('siswas')->cascadeOnDelete();
                $t->foreignId('bab_id')->constrained('babs')->cascadeOnDelete();
                $t->unsignedBigInteger('periode_id')->nullable()->index();
                $t->foreignId('guru_id')->nullable()->constrained('users')->nullOnDelete();
                $t->decimal('nilai', 5, 2);
                $t->string('sumber', 20)->default('manual'); // manual | ujian
                $t->timestamps();
                $t->unique(['siswa_id', 'bab_id', 'periode_id'], 'nilai_sumatif_lm_unik');
            });
        }
        if (! Schema::hasTable('nilai_sumatif_akhirs')) {
            Schema::create('nilai_sumatif_akhirs', function (Blueprint $t) {
                $t->id();
                $t->foreignId('siswa_id')->constrained('siswas')->cascadeOnDelete();
                $t->unsignedBigInteger('periode_id')->nullable()->index();
                $t->foreignId('guru_id')->nullable()->constrained('users')->nullOnDelete();
                $t->decimal('nilai', 5, 2);
                $t->timestamps();
                $t->unique(['siswa_id', 'periode_id'], 'nilai_sas_unik');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('nilai_sumatif_akhirs');
        Schema::dropIfExists('nilai_sumatif_lingkups');
        Schema::dropIfExists('nilai_formatifs');
        Schema::dropIfExists('tujuan_pembelajarans');
    }
};
