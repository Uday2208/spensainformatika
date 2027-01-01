<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * settings.value menampung data URI logo (base64) di lingkungan
     * serverless. Tipe TEXT lama (maks ~64 KB) membuat simpan logo
     * gagal; samakan dengan kolom gambar lain yang sudah LONGTEXT.
     */
    public function up(): void
    {
        if (DB::connection()->getDriverName() !== 'mysql') {
            return;
        }
        if (Schema::hasTable('settings') && Schema::hasColumn('settings', 'value')) {
            try {
                DB::statement('ALTER TABLE settings MODIFY value LONGTEXT NULL');
            } catch (Exception $e) {
                // Abaikan bila sudah LONGTEXT / tidak bisa diubah.
            }
        }
    }

    public function down(): void
    {
        if (DB::connection()->getDriverName() !== 'mysql') {
            return;
        }
        if (Schema::hasTable('settings') && Schema::hasColumn('settings', 'value')) {
            try {
                DB::statement('ALTER TABLE settings MODIFY value TEXT NULL');
            } catch (Exception $e) {
                // Abaikan.
            }
        }
    }
};
