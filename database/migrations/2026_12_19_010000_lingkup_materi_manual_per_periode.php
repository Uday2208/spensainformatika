<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Lingkup Materi Daftar Nilai diinput manual guru per periode
 * (perintah Wahyu 19 Des 2026). Bab lama tanpa periode adalah
 * lingkup semester ganjil: diberi periode paling awal agar tetap
 * tampil di periode ganjil dan tidak tampil di semester genap.
 * Data lama tidak dihapus. Idempoten.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('babs')) {
            return;
        }
        Schema::table('babs', function (Blueprint $t) {
            if (! Schema::hasColumn('babs', 'periode_id')) {
                $t->unsignedBigInteger('periode_id')->nullable()->index();
            }
            if (! Schema::hasColumn('babs', 'guru_id')) {
                $t->unsignedBigInteger('guru_id')->nullable()->index();
            }
            if (! Schema::hasColumn('babs', 'urutan')) {
                $t->unsignedInteger('urutan')->default(0);
            }
        });

        if (Schema::hasTable('periode_akademiks')) {
            $periodeAwal = DB::table('periode_akademiks')->min('id');
            if ($periodeAwal) {
                DB::table('babs')->whereNull('periode_id')
                    ->update(['periode_id' => $periodeAwal]);
            }
        }
    }

    public function down(): void
    {
        // Kolom dibiarkan; menghapusnya menghilangkan penanda periode.
    }
};
