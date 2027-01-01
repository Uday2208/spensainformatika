<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Menu Wali Kelas: admin menetapkan wali per kelas+periode; hari libur selain Sabtu-Minggu. Idempoten. */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('wali_kelas')) {
            Schema::create('wali_kelas', function (Blueprint $t) {
                $t->id();
                $t->foreignId('guru_id')->constrained('users')->cascadeOnDelete();
                $t->foreignId('kelas_id')->constrained('kelas')->cascadeOnDelete();
                $t->unsignedBigInteger('periode_id')->nullable();
                $t->boolean('is_aktif')->default(true);
                $t->timestamps();
                $t->unique(['kelas_id', 'periode_id']);
                $t->index(['guru_id', 'is_aktif']);
            });
        }
        if (! Schema::hasTable('hari_liburs')) {
            Schema::create('hari_liburs', function (Blueprint $t) {
                $t->id();
                $t->date('tanggal')->unique();
                $t->string('keterangan', 150)->nullable();
                $t->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('hari_liburs');
        Schema::dropIfExists('wali_kelas');
    }
};
