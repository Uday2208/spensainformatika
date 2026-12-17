<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

/**
 * NIS (Nomor Induk Sekolah) menjadi NISN (Nomor Induk Siswa Nasional).
 *
 * - Kolom siswas.nis diganti nama menjadi siswas.nisn.
 * - Nilai nisn diisi dari username login siswa yang sudah berupa NISN
 *   10 digit (hasil import NISN kelas VII A-K).
 * - Username dan password login siswa disamakan dengan NISN.
 * Idempoten: aman dijalankan ulang lewat tombol Pembaruan Database admin.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('siswas')) {
            return;
        }

        if (Schema::hasColumn('siswas', 'nis') && !Schema::hasColumn('siswas', 'nisn')) {
            Schema::table('siswas', function (Blueprint $table) {
                $table->renameColumn('nis', 'nisn');
            });
        } elseif (!Schema::hasColumn('siswas', 'nisn')) {
            Schema::table('siswas', function (Blueprint $table) {
                $table->string('nisn')->nullable();
            });
        }

        // Backfill: username siswa yang sudah NISN 10 digit menjadi nilai nisn,
        // lalu password login disamakan dengan NISN tersebut.
        $rows = DB::table('siswas')
            ->join('users', 'users.id', '=', 'siswas.user_id')
            ->where('users.role', 'siswa')
            ->select('siswas.id as siswa_id', 'users.id as user_id', 'users.username')
            ->get();

        foreach ($rows as $row) {
            $username = (string) $row->username;
            if (!preg_match('/^\d{10}$/', $username)) {
                continue;
            }
            DB::table('siswas')->where('id', $row->siswa_id)
                ->update(['nisn' => $username, 'updated_at' => now()]);
            DB::table('users')->where('id', $row->user_id)
                ->update(['password' => Hash::make($username), 'updated_at' => now()]);
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('siswas')
            && Schema::hasColumn('siswas', 'nisn')
            && !Schema::hasColumn('siswas', 'nis')) {
            Schema::table('siswas', function (Blueprint $table) {
                $table->renameColumn('nisn', 'nis');
            });
        }
    }
};
