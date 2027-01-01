<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('komentars') && ! Schema::hasColumn('komentars', 'status')) {
            Schema::table('komentars', function (Blueprint $table) {
                $table->string('status', 20)->default('menunggu')->index();
            });
            // Komentar lama sudah tayang; pertahankan, admin bisa menolaknya.
            DB::table('komentars')->update(['status' => 'disetujui']);
        }
        // Tabel cache untuk rate-limit persisten antar-instance serverless.
        if (! Schema::hasTable('cache')) {
            Schema::create('cache', function (Blueprint $table) {
                $table->string('key')->primary();
                $table->mediumText('value');
                $table->integer('expiration')->index();
            });
        }
        if (! Schema::hasTable('cache_locks')) {
            Schema::create('cache_locks', function (Blueprint $table) {
                $table->string('key')->primary();
                $table->string('owner');
                $table->integer('expiration')->index();
            });
        }
    }

    public function down(): void {}
};
