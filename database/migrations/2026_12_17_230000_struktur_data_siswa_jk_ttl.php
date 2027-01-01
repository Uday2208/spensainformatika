<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Struktur data siswa: NISN, Nama, JK, TTL.
 * Menambah jenis_kelamin (L/P), tempat_lahir, tanggal_lahir (nullable,
 * idempoten). Isi data diimpor admin lewat Data Siswa > Impor JK/TTL
 * (data pribadi tidak disimpan di repo publik).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('siswas')) {
            return;
        }
        Schema::table('siswas', function (Blueprint $table) {
            if (! Schema::hasColumn('siswas', 'jenis_kelamin')) {
                $table->enum('jenis_kelamin', ['L', 'P'])->nullable()->after('kelas_id');
            }
            if (! Schema::hasColumn('siswas', 'tempat_lahir')) {
                $table->string('tempat_lahir', 100)->nullable();
            }
            if (! Schema::hasColumn('siswas', 'tanggal_lahir')) {
                $table->date('tanggal_lahir')->nullable();
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('siswas')) {
            return;
        }
        foreach (['jenis_kelamin', 'tempat_lahir', 'tanggal_lahir'] as $kolom) {
            if (Schema::hasColumn('siswas', $kolom)) {
                Schema::table('siswas', fn (Blueprint $t) => $t->dropColumn($kolom));
            }
        }
    }
};
