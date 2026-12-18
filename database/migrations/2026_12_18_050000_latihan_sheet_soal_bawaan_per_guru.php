<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Soal bawaan sistem bisa diedit/dihapus guru (Wahyu 18 Des 2026):
 * penyesuaian disimpan sebagai baris soal guru ber-bawaan_kode, hanya
 * berlaku untuk guru itu. dihapus=1 menyembunyikan soal bawaan itu
 * untuk guru tersebut. Idempoten.
 */
return new class extends Migration {
    public function up(): void {
        if (!Schema::hasTable('latihan_sheet_soal_gurus')) return;
        Schema::table('latihan_sheet_soal_gurus', function (Blueprint $table) {
            if (!Schema::hasColumn('latihan_sheet_soal_gurus', 'bawaan_kode')) {
                $table->string('bawaan_kode', 64)->nullable()->index();
            }
            if (!Schema::hasColumn('latihan_sheet_soal_gurus', 'dihapus')) {
                $table->boolean('dihapus')->default(false);
            }
        });
    }
    public function down(): void {}
};
