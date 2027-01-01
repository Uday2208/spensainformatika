<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('latihan_sheet_soals')) {
            Schema::create('latihan_sheet_soals', function (Blueprint $t) {
                $t->id();
                $t->string('judul');
                $t->unsignedTinyInteger('kelas')->default(7);
                $t->string('tingkat', 10)->default('mudah');
                $t->string('fungsi', 20);
                $t->unsignedTinyInteger('urutan')->default(1);
                $t->text('cerita');
                $t->json('tabel');
                $t->string('sel_target', 10);
                $t->string('rumus_diharapkan');
                $t->string('pemeriksaan', 20)->default('wajib_fungsi');
                $t->text('petunjuk1');
                $t->text('petunjuk2');
                $t->text('petunjuk3');
                $t->boolean('aktif')->default(true);
                $t->foreignId('guru_id')->nullable()->constrained('users')->nullOnDelete();
                $t->timestamps();
                $t->index(['kelas', 'tingkat', 'fungsi', 'aktif']);
            });
        }
        if (! Schema::hasTable('latihan_sheet_hasils')) {
            Schema::create('latihan_sheet_hasils', function (Blueprint $t) {
                $t->id();
                $t->foreignId('siswa_id')->constrained('siswas')->cascadeOnDelete();
                $t->foreignId('soal_id')->constrained('latihan_sheet_soals')->cascadeOnDelete();
                $t->boolean('benar')->default(false);
                $t->unsignedInteger('percobaan')->default(0);
                $t->unsignedTinyInteger('petunjuk_dipakai')->default(0);
                $t->string('rumus_siswa')->nullable();
                $t->timestamp('mulai_at')->nullable();
                $t->timestamp('selesai_at')->nullable();
                $t->timestamps();
                $t->unique(['siswa_id', 'soal_id']);
            });
        }
        if (DB::table('latihan_sheet_soals')->count() === 0) {
            $file = database_path('data/latihan-sheet-mudah7.json');
            if (is_file($file)) {
                foreach (json_decode(file_get_contents($file), true) as $s) {
                    DB::table('latihan_sheet_soals')->insert([
                        'judul' => $s['judul'], 'kelas' => $s['kelas'], 'tingkat' => $s['tingkat'], 'fungsi' => $s['fungsi'], 'urutan' => $s['urutan'],
                        'cerita' => $s['cerita'], 'tabel' => json_encode($s['tabel']), 'sel_target' => $s['sel_target'],
                        'rumus_diharapkan' => $s['rumus_diharapkan'], 'pemeriksaan' => $s['pemeriksaan'],
                        'petunjuk1' => $s['petunjuk'][0], 'petunjuk2' => $s['petunjuk'][1], 'petunjuk3' => $s['petunjuk'][2],
                        'aktif' => true, 'created_at' => now(), 'updated_at' => now()]);
                }
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('latihan_sheet_hasils');
        Schema::dropIfExists('latihan_sheet_soals');
    }
};
