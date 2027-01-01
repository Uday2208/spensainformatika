<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (DB::connection()->getDriverName() !== 'mysql') {
            return;
        } // LONGTEXT khusus MySQL; SQLite untuk test
        if (Schema::hasTable('tugas') && Schema::hasColumn('tugas', 'file_tugas')) {
            try {
                DB::statement('ALTER TABLE tugas MODIFY file_tugas LONGTEXT NULL');
            } catch (Exception $e) {
                Schema::table('tugas', function (Blueprint $table) {
                    $table->longText('file_tugas')->nullable()->change();
                });
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (DB::connection()->getDriverName() !== 'mysql') {
            return;
        }
        if (Schema::hasTable('tugas') && Schema::hasColumn('tugas', 'file_tugas')) {
            try {
                DB::statement('ALTER TABLE tugas MODIFY file_tugas VARCHAR(255) NULL');
            } catch (Exception $e) {
                Schema::table('tugas', function (Blueprint $table) {
                    $table->string('file_tugas')->nullable()->change();
                });
            }
        }
    }
};
