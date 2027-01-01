<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Mode pengerjaan essay per soal.
 *
 * otomatis = siswa mengetik jawaban di textbox sistem dan dikoreksi
 *            di sistem (perilaku lama, bawaan untuk soal yang sudah ada).
 * manual   = siswa menulis jawaban di buku; sistem tidak menyediakan
 *            textbox dan koreksi essay tidak aktif untuk soal ini.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('soals') || Schema::hasColumn('soals', 'mode_essay')) {
            return;
        }

        Schema::table('soals', function (Blueprint $table) {
            $table->string('mode_essay', 20)->default('otomatis')->index();
        });
    }

    public function down(): void
    {
        if (Schema::hasTable('soals') && Schema::hasColumn('soals', 'mode_essay')) {
            Schema::table('soals', fn (Blueprint $table) => $table->dropColumn('mode_essay'));
        }
    }
};
