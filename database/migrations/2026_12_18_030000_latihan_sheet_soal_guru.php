<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
/** Soal Latihan Sheet input manual guru (Wahyu 18 Des 2026). Idempoten. */
return new class extends Migration {
    public function up(): void {
        if (!Schema::hasTable('latihan_sheet_soal_gurus')) {
            Schema::create('latihan_sheet_soal_gurus', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('guru_id');
                $table->unsignedBigInteger('kelas_id');
                $table->string('kelompok', 64);
                $table->string('judul', 160);
                $table->text('cerita');
                $table->text('tugas');
                $table->string('header_a', 80)->default('Keterangan');
                $table->string('header_b', 80)->default('Nilai');
                $table->longText('data_json');
                $table->string('label_target', 80)->default('Hasil');
                $table->string('hasil', 120);
                $table->string('fungsi', 20)->nullable();
                $table->longText('petunjuk_json')->nullable();
                $table->text('pembahasan')->nullable();
                $table->boolean('terbit')->default(false);
                $table->timestamps();
                $table->index(['kelas_id','terbit']);
                $table->index('guru_id');
            });
        }
    }
    public function down(): void { Schema::dropIfExists('latihan_sheet_soal_gurus'); }
};
