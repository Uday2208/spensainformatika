<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Penanda arsip ujian selesai.
 *
 * Status tetap "selesai" agar hasil, koreksi, dan nilai tidak berubah;
 * archived_at hanya menyembunyikan ujian dari daftar bawaan. Tidak ada
 * soal, jawaban, hasil, atau nilai yang dihapus.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('ujians') || Schema::hasColumn('ujians', 'archived_at')) {
            return;
        }

        Schema::table('ujians', function (Blueprint $table) {
            $table->timestamp('archived_at')->nullable()->index();
        });
    }

    public function down(): void
    {
        if (Schema::hasTable('ujians') && Schema::hasColumn('ujians', 'archived_at')) {
            Schema::table('ujians', fn (Blueprint $table) => $table->dropColumn('archived_at'));
        }
    }
};
