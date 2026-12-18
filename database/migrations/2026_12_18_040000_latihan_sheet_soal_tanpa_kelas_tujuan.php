<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Soal Latihan Sheet guru tanpa kelas tujuan (Wahyu 18 Des 2026):
 * kelas_id boleh kosong, kelas dipilih setelah soal dibuat lewat
 * baris aktif per soal di latihan_sheet_soal_kelas. Soal lama yang
 * sudah ber-kelas_id dicatat sebagai pilihan kelasnya. Idempoten.
 */
return new class extends Migration {
    public function up(): void {
        if (!Schema::hasTable('latihan_sheet_soal_gurus')) {
            return;
        }
        // Catat pilihan kelas soal lama sebelum kelas_id dikosongkan guru.
        if (Schema::hasTable('latihan_sheet_soal_kelas')) {
            foreach (DB::table('latihan_sheet_soal_gurus')->whereNotNull('kelas_id')->get() as $soal) {
                $kode = 'guru-' . $soal->id;
                $ada = DB::table('latihan_sheet_soal_kelas')
                    ->where('kelas_id', $soal->kelas_id)->where('soal_kode', $kode)->exists();
                if (!$ada) {
                    DB::table('latihan_sheet_soal_kelas')->insert([
                        'kelas_id' => $soal->kelas_id, 'soal_kode' => $kode, 'aktif' => 1,
                        'created_at' => now(), 'updated_at' => now(),
                    ]);
                }
            }
        }
        Schema::table('latihan_sheet_soal_gurus', function (Blueprint $table) {
            $table->unsignedBigInteger('kelas_id')->nullable()->change();
        });
    }
    public function down(): void {
        // Sengaja tidak dikembalikan: soal tanpa kelas tujuan akan gagal.
    }
};
