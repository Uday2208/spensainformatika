<?php

use App\Services\NisnService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Penanda progres penyamaan password login siswa dengan NISN.
 *
 * Bcrypt satu per siswa tidak bisa dimassalkan dan 351 siswa sekaligus
 * melebihi batas durasi serverless (504). Kolom users.password_nisn_at
 * menandai siswa yang passwordnya sudah disamakan, sehingga tombol
 * Pembaruan Database memproses sebagian per klik dan klik berikutnya
 * melanjutkan sisanya. Migrasi ini juga menyelaraskan isi nisn yang
 * mungkin tertinggal, dengan UPDATE SQL massal.
 */
return new class extends Migration
{
    public function up(): void
    {
        NisnService::pastikanKolomPenandaPassword();
        NisnService::pastikanKolomNisn();
        NisnService::selaraskanIsiNisn();
    }

    public function down(): void
    {
        if (Schema::hasTable('users') && Schema::hasColumn('users', 'password_nisn_at')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('password_nisn_at');
            });
        }
    }
};
