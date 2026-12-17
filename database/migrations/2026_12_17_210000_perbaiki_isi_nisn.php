<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

/**
 * Perbaikan isi NISN (lanjutan 2026_12_17_200000_nis_menjadi_nisn).
 *
 * Migrasi sebelumnya me-rename kolom nis -> nisn lalu backfill satu per
 * satu tanpa transaksi. Kolom nisn mewarisi constraint UNIQUE dari nis,
 * sehingga bila NIS lama seorang siswa sama dengan NISN siswa lain yang
 * belum diproses, update melanggar unique dan migrasi berhenti di tengah:
 * sebagian kelas berubah, sisanya tetap NIS lama.
 *
 * Perbaikan ini idempoten dan berjalan dalam satu transaksi dua fase:
 * 1. Semua baris yang akan diubah diberi nilai sementara unik per baris.
 * 2. Nilai akhir NISN (dari username login 10 digit) ditulis, dan
 *    password login siswa disamakan dengan NISN.
 * Karena fase 1 mengosongkan semua nilai lama yang berpotensi bentrok,
 * fase 2 tidak pernah melanggar unique.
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

        $rows = DB::table('siswas')
            ->join('users', 'users.id', '=', 'siswas.user_id')
            ->where('users.role', 'siswa')
            ->select('siswas.id as siswa_id', 'siswas.nisn', 'users.id as user_id', 'users.username')
            ->get()
            ->filter(fn ($row) => preg_match('/^\d{10}$/', (string) $row->username));

        DB::transaction(function () use ($rows) {
            // Fase 1: nilai sementara unik per baris untuk yang belum sesuai,
            // agar tidak ada bentrok unique dengan nilai lama siswa lain.
            foreach ($rows as $row) {
                if ((string) $row->nisn !== (string) $row->username) {
                    DB::table('siswas')->where('id', $row->siswa_id)
                        ->update(['nisn' => 'tmp-nisn-' . $row->siswa_id, 'updated_at' => now()]);
                }
            }

            // Fase 2: nilai akhir NISN + password login = NISN.
            foreach ($rows as $row) {
                $nisn = (string) $row->username;
                DB::table('siswas')->where('id', $row->siswa_id)
                    ->update(['nisn' => $nisn, 'updated_at' => now()]);
                DB::table('users')->where('id', $row->user_id)
                    ->update(['password' => Hash::make($nisn), 'updated_at' => now()]);
            }
        });
    }

    public function down(): void
    {
        // Tidak ada rollback data: nilai NIS lama sudah diganti NISN.
    }
};
