<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tabel soal fleksibel Latihan Sheet (Wahyu 18 Des 2026): guru bisa
 * menyesuaikan jumlah kolom dan baris, kolom target jawaban siswa
 * boleh lebih dari satu. Struktur tabel disimpan JSON di tabel_json;
 * soal lama tanpa tabel_json tetap jalan seperti sebelumnya. Idempoten.
 */
return new class extends Migration {
    public function up(): void {
        if (!Schema::hasTable('latihan_sheet_soal_gurus')) return;
        if (!Schema::hasColumn('latihan_sheet_soal_gurus', 'tabel_json')) {
            Schema::table('latihan_sheet_soal_gurus', function (Blueprint $table) {
                $table->longText('tabel_json')->nullable();
            });
        }
    }
    public function down(): void {}
};
