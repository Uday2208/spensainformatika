<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Tahun ajaran + semester, master bab, dan pemilik ujian.
 * Aman untuk data lama: semua kolom baru nullable, data lama diberi
 * periode berjalan dan bab_id hasil pencocokan nama persis.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('periode_akademiks')) {
            Schema::create('periode_akademiks', function (Blueprint $table) {
                $table->id();
                $table->string('tahun_ajaran', 20);
                $table->string('semester', 10); // ganjil|genap
                $table->boolean('is_aktif')->default(false);
                $table->timestamps();
                $table->unique(['tahun_ajaran', 'semester']);
            });
        }

        if (!Schema::hasTable('babs')) {
            Schema::create('babs', function (Blueprint $table) {
                $table->id();
                $table->string('nama');
                $table->string('tingkat', 20)->nullable();
                $table->timestamps();
                $table->index('nama');
            });
        }

        foreach (['absensis', 'nilais', 'jurnal_mengajars', 'ujians', 'penilaian_harians'] as $t) {
            if (Schema::hasTable($t) && !Schema::hasColumn($t, 'periode_id')) {
                Schema::table($t, function (Blueprint $table) {
                    $table->foreignId('periode_id')->nullable()->constrained('periode_akademiks')->nullOnDelete();
                });
            }
        }
        foreach (['ujians', 'nilais'] as $t) {
            if (Schema::hasTable($t) && !Schema::hasColumn($t, 'bab_id')) {
                Schema::table($t, function (Blueprint $table) {
                    $table->foreignId('bab_id')->nullable()->constrained('babs')->nullOnDelete();
                });
            }
        }
        if (Schema::hasTable('ujians') && !Schema::hasColumn('ujians', 'guru_id')) {
            Schema::table('ujians', function (Blueprint $table) {
                $table->foreignId('guru_id')->nullable()->constrained('users')->nullOnDelete();
            });
        }
        if (Schema::hasTable('jurnal_mengajars') && !Schema::hasColumn('jurnal_mengajars', 'guru_id')) {
            Schema::table('jurnal_mengajars', function (Blueprint $table) {
                $table->foreignId('guru_id')->nullable()->constrained('users')->nullOnDelete();
            });
        }

        // Periode berjalan sebagai periode aktif awal.
        $now = now();
        [$tahun, $semester] = $now->month >= 7
            ? [$now->year . '/' . ($now->year + 1), 'ganjil']
            : [($now->year - 1) . '/' . $now->year, 'genap'];
        $periodeId = DB::table('periode_akademiks')
            ->where('tahun_ajaran', $tahun)->where('semester', $semester)->value('id');
        if (!$periodeId) {
            $periodeId = DB::table('periode_akademiks')->insertGetId([
                'tahun_ajaran' => $tahun, 'semester' => $semester,
                'is_aktif' => !DB::table('periode_akademiks')->where('is_aktif', true)->exists(),
                'created_at' => $now, 'updated_at' => $now,
            ]);
        }

        // Data lama masuk periode berjalan.
        foreach (['absensis', 'nilais', 'jurnal_mengajars', 'ujians', 'penilaian_harians'] as $t) {
            if (Schema::hasTable($t) && Schema::hasColumn($t, 'periode_id')) {
                DB::table($t)->whereNull('periode_id')->update(['periode_id' => $periodeId]);
            }
        }

        // Master bab dari nama bab lama (dedupe abaikan kapital), lalu tautkan persis.
        $namaBab = collect();
        foreach (['nilais', 'ujians'] as $t) {
            if (Schema::hasTable($t) && Schema::hasColumn($t, 'bab')) {
                $namaBab = $namaBab->concat(DB::table($t)->whereNotNull('bab')->distinct()->pluck('bab'));
            }
        }
        $babIdByKey = [];
        foreach ($namaBab as $nama) {
            $nama = trim((string) $nama);
            if ($nama === '') continue;
            $key = mb_strtolower($nama);
            if (!isset($babIdByKey[$key])) {
                $existing = DB::table('babs')->whereRaw('LOWER(TRIM(nama)) = ?', [$key])->value('id');
                $babIdByKey[$key] = $existing ?: DB::table('babs')->insertGetId([
                    'nama' => $nama, 'created_at' => $now, 'updated_at' => $now,
                ]);
            }
        }
        foreach (['nilais', 'ujians'] as $t) {
            if (Schema::hasTable($t) && Schema::hasColumn($t, 'bab_id')) {
                foreach ($babIdByKey as $key => $babId) {
                    DB::table($t)->whereNull('bab_id')
                        ->whereRaw('LOWER(TRIM(bab)) = ?', [$key])
                        ->update(['bab_id' => $babId]);
                }
            }
        }

        // Ujian/jurnal lama tanpa pemilik: bila hanya ada satu guru, itu pemiliknya.
        $guruIds = DB::table('users')->where('role', 'guru')->pluck('id');
        if ($guruIds->count() === 1) {
            foreach (['ujians', 'jurnal_mengajars'] as $t) {
                if (Schema::hasTable($t) && Schema::hasColumn($t, 'guru_id')) {
                    DB::table($t)->whereNull('guru_id')->update(['guru_id' => $guruIds->first()]);
                }
            }
        }

        // Nilai bab yang sama boleh ada lagi di periode berikutnya.
        if (Schema::hasTable('nilais')) {
            try {
                Schema::table('nilais', fn (Blueprint $table) => $table->dropUnique('nilais_siswa_id_bab_unique'));
            } catch (\Throwable $e) {
                // index lama tidak ada, abaikan
            }
            try {
                Schema::table('nilais', fn (Blueprint $table) => $table->unique(['siswa_id', 'bab', 'periode_id'], 'nilais_siswa_bab_periode_unique'));
            } catch (\Throwable $e) {
                // sudah ada / data duplikat, abaikan agar migrasi tidak gagal
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('nilais')) {
            try {
                Schema::table('nilais', fn (Blueprint $table) => $table->dropUnique('nilais_siswa_bab_periode_unique'));
            } catch (\Throwable $e) {
            }
        }
        foreach (['absensis', 'nilais', 'jurnal_mengajars', 'ujians', 'penilaian_harians'] as $t) {
            if (Schema::hasTable($t) && Schema::hasColumn($t, 'periode_id')) {
                Schema::table($t, function (Blueprint $table) {
                    $table->dropConstrainedForeignId('periode_id');
                });
            }
        }
        foreach (['ujians', 'nilais'] as $t) {
            if (Schema::hasTable($t) && Schema::hasColumn($t, 'bab_id')) {
                Schema::table($t, function (Blueprint $table) {
                    $table->dropConstrainedForeignId('bab_id');
                });
            }
        }
        foreach (['ujians', 'jurnal_mengajars'] as $t) {
            if (Schema::hasTable($t) && Schema::hasColumn($t, 'guru_id')) {
                Schema::table($t, function (Blueprint $table) {
                    $table->dropConstrainedForeignId('guru_id');
                });
            }
        }
        Schema::dropIfExists('babs');
        Schema::dropIfExists('periode_akademiks');
    }
};
