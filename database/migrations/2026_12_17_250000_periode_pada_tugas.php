<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Tambah periode_id pada tugas agar daftar Tugas siswa hanya menampilkan
 * periode aktif, sama seperti ujian (ujians.periode_id sudah ada sejak
 * migrasi 2026_12_17_000000) dan kehadiran.
 *
 * Aman/idempoten: kolom nullable, data lama tidak dihapus. Tugas lama
 * di-backfill ke periode menurut tanggal dibuatnya (Juli-Desember =
 * ganjil, Januari-Juni = genap), BUKAN ke periode aktif sekarang, agar
 * tugas semester lalu tidak ikut tampil di semester aktif.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('tugas')) {
            return;
        }
        if (!Schema::hasColumn('tugas', 'periode_id')) {
            Schema::table('tugas', function (Blueprint $table) {
                $table->unsignedBigInteger('periode_id')->nullable()->index();
            });
        }
        try {
            Schema::table('tugas', function (Blueprint $table) {
                $table->foreign('periode_id')->references('id')->on('periode_akademiks')->nullOnDelete();
            });
        } catch (\Throwable $e) {
            // FK sudah ada / tidak didukung TiDB: kolom tetap terpakai.
        }

        if (!Schema::hasTable('periode_akademiks')) {
            return;
        }
        $periodeIdByKey = [];
        DB::table('tugas')->whereNull('periode_id')->orderBy('id')
            ->chunkById(200, function ($rows) use (&$periodeIdByKey) {
                foreach ($rows as $row) {
                    $dibuat = $row->created_at ? strtotime($row->created_at) : time();
                    $bulan = (int) date('n', $dibuat);
                    $tahun = (int) date('Y', $dibuat);
                    [$tahunAjaran, $semester] = $bulan >= 7
                        ? [$tahun . '/' . ($tahun + 1), 'ganjil']
                        : [($tahun - 1) . '/' . $tahun, 'genap'];
                    $key = $tahunAjaran . '|' . $semester;
                    if (!isset($periodeIdByKey[$key])) {
                        $id = DB::table('periode_akademiks')
                            ->where('tahun_ajaran', $tahunAjaran)
                            ->where('semester', $semester)
                            ->value('id');
                        if (!$id) {
                            $id = DB::table('periode_akademiks')->insertGetId([
                                'tahun_ajaran' => $tahunAjaran,
                                'semester' => $semester,
                                'is_aktif' => false,
                                'created_at' => now(),
                                'updated_at' => now(),
                            ]);
                        }
                        $periodeIdByKey[$key] = $id;
                    }
                    DB::table('tugas')->where('id', $row->id)
                        ->update(['periode_id' => $periodeIdByKey[$key]]);
                }
            });
    }

    public function down(): void
    {
        if (Schema::hasTable('tugas') && Schema::hasColumn('tugas', 'periode_id')) {
            try {
                Schema::table('tugas', fn (Blueprint $table) => $table->dropForeign(['periode_id']));
            } catch (\Throwable $e) {
            }
            Schema::table('tugas', fn (Blueprint $table) => $table->dropColumn('periode_id'));
        }
    }
};
