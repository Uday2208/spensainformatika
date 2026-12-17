<?php

use App\Services\NisnService;
use Illuminate\Database\Migrations\Migration;

/**
 * Perbaikan isi NISN (lanjutan 2026_12_17_200000_nis_menjadi_nisn).
 *
 * Migrasi awal berhenti di tengah karena bentrok UNIQUE dan bcrypt
 * ratusan siswa membuat request timeout (504). Perbaikan ini hanya
 * menyelaraskan isi kolom nisn dengan UPDATE SQL massal dua fase;
 * password = NISN diproses bertahap per klik (NisnService).
 * Idempoten.
 */
return new class extends Migration
{
    public function up(): void
    {
        NisnService::pastikanKolomNisn();
        NisnService::selaraskanIsiNisn();
    }

    public function down(): void
    {
        // Tidak ada rollback data: nilai NIS lama sudah diganti NISN.
    }
};
