<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

/**
 * Fitur Latihan Sheet dihapus atas perintah Wahyu 20 Des 2026:
 * menu dipertahankan dengan halaman kosong, semua tabel terkait dibuang.
 * Data lain (siswa, nilai, ujian, presensi) tidak disentuh.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('latihan_sheet_progres');
        Schema::dropIfExists('latihan_sheet_soal_kelas');
        Schema::dropIfExists('latihan_sheet_kelompok_kelas');
        Schema::dropIfExists('latihan_sheet_soal_gurus');
        Schema::dropIfExists('latihan_sheet_pengaturans');
    }

    public function down(): void
    {
        // Fitur dihapus permanen; tidak dibuat ulang.
    }
};
