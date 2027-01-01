<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Rubrik kunci jawaban essay otomatis per soal.
 *
 * poin_wajib     = poin kunci yang harus ada maknanya di jawaban siswa,
 *                  satu poin per baris, ditulis guru saat membuat soal.
 * poin_pendukung = poin pelengkap (opsional), satu poin per baris.
 *
 * Koreksi AI menilai MAKNA tiap poin (sinonim/redaksi berbeda diterima),
 * bukan kecocokan kata persis dengan kunci.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('soals')) {
            return;
        }
        Schema::table('soals', function (Blueprint $table) {
            if (! Schema::hasColumn('soals', 'poin_wajib')) {
                $table->text('poin_wajib')->nullable();
            }
            if (! Schema::hasColumn('soals', 'poin_pendukung')) {
                $table->text('poin_pendukung')->nullable();
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('soals')) {
            return;
        }
        Schema::table('soals', function (Blueprint $table) {
            foreach (['poin_wajib', 'poin_pendukung'] as $kolom) {
                if (Schema::hasColumn('soals', $kolom)) {
                    $table->dropColumn($kolom);
                }
            }
        });
    }
};
