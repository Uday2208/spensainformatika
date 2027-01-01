<?php

use App\Services\NisnService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * NIS (Nomor Induk Sekolah) menjadi NISN (Nomor Induk Siswa Nasional).
 *
 * - Kolom siswas.nis diganti nama menjadi siswas.nisn.
 * - Nilai nisn diisi dari username login siswa yang sudah berupa NISN
 *   10 digit, memakai UPDATE SQL massal dua fase (anti bentrok UNIQUE).
 * - Password login = NISN TIDAK di-hash di migrasi ini: bcrypt ratusan
 *   siswa dalam satu request membuat serverless timeout (504).
 *   Password diproses bertahap per klik tombol Pembaruan Database
 *   (lihat NisnService::prosesPasswordNisnBertahap).
 * Idempoten: aman dijalankan ulang lewat tombol Pembaruan Database admin.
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
        if (Schema::hasTable('siswas')
            && Schema::hasColumn('siswas', 'nisn')
            && ! Schema::hasColumn('siswas', 'nis')) {
            Schema::table('siswas', function (Blueprint $table) {
                $table->renameColumn('nisn', 'nis');
            });
        }
    }
};
