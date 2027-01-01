<?php

namespace App\Services;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

/**
 * Penyelarasan NISN siswa tanpa membuat request timeout.
 *
 * Isi kolom siswas.nisn diselaraskan dengan UPDATE SQL massal
 * (CASE WHEN per chunk), bukan satu query per siswa.
 *
 * Password login = NISN tetap butuh satu bcrypt per siswa; 351 siswa
 * sekaligus melebihi batas durasi fungsi serverless (504). Karena itu
 * password diproses bertahap per klik tombol Pembaruan Database,
 * dibatasi anggaran waktu, dan progresnya ditandai kolom
 * users.password_nisn_at agar klik berikutnya melanjutkan sisanya
 * dan password yang sudah diganti siswa sendiri tidak ditimpa lagi.
 */
class NisnService
{
    /** Pastikan kolom siswas.nisn ada (rename dari nis bila perlu). */
    public static function pastikanKolomNisn(): void
    {
        if (! Schema::hasTable('siswas')) {
            return;
        }
        if (Schema::hasColumn('siswas', 'nis') && ! Schema::hasColumn('siswas', 'nisn')) {
            Schema::table('siswas', function (Blueprint $table) {
                $table->renameColumn('nis', 'nisn');
            });
        } elseif (! Schema::hasColumn('siswas', 'nisn')) {
            Schema::table('siswas', function (Blueprint $table) {
                $table->string('nisn')->nullable();
            });
        }
    }

    /** Pastikan kolom penanda progres password NISN ada. */
    public static function pastikanKolomPenandaPassword(): void
    {
        if (Schema::hasTable('users') && ! Schema::hasColumn('users', 'password_nisn_at')) {
            Schema::table('users', function (Blueprint $table) {
                $table->timestamp('password_nisn_at')->nullable();
            });
        }
    }

    /**
     * Selaraskan isi siswas.nisn dengan username login NISN 10 digit
     * memakai UPDATE massal dua fase dalam satu transaksi:
     * fase 1 nilai sementara unik per baris (menghindari bentrok
     * UNIQUE dengan NIS lama siswa lain), fase 2 nilai akhir NISN.
     * Mengembalikan jumlah baris yang diubah.
     */
    public static function selaraskanIsiNisn(): int
    {
        if (! Schema::hasTable('siswas') || ! Schema::hasColumn('siswas', 'nisn')) {
            return 0;
        }

        $rows = DB::table('siswas')
            ->join('users', 'users.id', '=', 'siswas.user_id')
            ->where('users.role', 'siswa')
            ->whereColumn('siswas.nisn', '!=', 'users.username')
            ->select('siswas.id as siswa_id', 'users.username')
            ->get()
            ->filter(fn ($row) => preg_match('/^\d{10}$/', (string) $row->username))
            ->values();

        if ($rows->isEmpty()) {
            return 0;
        }

        DB::transaction(function () use ($rows) {
            foreach ([true, false] as $faseSementara) {
                foreach ($rows->chunk(100) as $chunk) {
                    $case = [];
                    $bindings = [];
                    foreach ($chunk as $row) {
                        $case[] = 'WHEN ? THEN ?';
                        $bindings[] = $row->siswa_id;
                        $bindings[] = $faseSementara
                            ? 'tmp-nisn-'.$row->siswa_id
                            : (string) $row->username;
                    }
                    $ids = $chunk->pluck('siswa_id')->all();
                    DB::update(
                        'UPDATE siswas SET nisn = CASE id '.implode(' ', $case).' END, updated_at = ? WHERE id IN ('
                            .implode(',', array_fill(0, count($ids), '?')).')',
                        [...$bindings, now(), ...$ids]
                    );
                }
            }
        });

        return $rows->count();
    }

    /** Query siswa ber-username NISN yang passwordnya belum disamakan. */
    protected static function querySisaPassword()
    {
        return DB::table('users')
            ->where('role', 'siswa')
            ->whereNull('password_nisn_at')
            ->whereRaw(DB::getDriverName() === 'sqlite'
                ? "username GLOB '[0-9][0-9][0-9][0-9][0-9][0-9][0-9][0-9][0-9][0-9]'"
                : "username REGEXP '^[0-9]{10}$'");
    }

    /** Jumlah siswa yang passwordnya belum disamakan dengan NISN. */
    public static function sisaPasswordNisn(): int
    {
        if (! Schema::hasTable('users') || ! Schema::hasColumn('users', 'password_nisn_at')) {
            return 0;
        }

        return self::querySisaPassword()->count();
    }

    /**
     * Proses password = NISN untuk sebagian siswa dalam anggaran waktu
     * (detik). Satu bcrypt per siswa tidak bisa dihindari, jadi dibatasi
     * waktu agar request selesai jauh sebelum batas durasi serverless;
     * sisanya dilanjutkan klik berikutnya. Selalu memproses minimal
     * satu siswa agar progres tidak pernah nol.
     *
     * @return array{diproses:int, sisa:int}
     */
    public static function prosesPasswordNisnBertahap(float $anggaranDetik = 15.0): array
    {
        if (! Schema::hasTable('users') || ! Schema::hasColumn('users', 'password_nisn_at')) {
            return ['diproses' => 0, 'sisa' => 0];
        }

        $mulai = microtime(true);
        $diproses = 0;

        while (true) {
            $batch = self::querySisaPassword()
                ->orderBy('id')
                ->limit(20)
                ->get(['id', 'username']);
            if ($batch->isEmpty()) {
                break;
            }
            foreach ($batch as $user) {
                if ($diproses > 0 && microtime(true) - $mulai >= $anggaranDetik) {
                    break 2;
                }
                DB::table('users')->where('id', $user->id)->update([
                    'password' => Hash::make((string) $user->username),
                    'password_nisn_at' => now(),
                    'updated_at' => now(),
                ]);
                $diproses++;
            }
        }

        return ['diproses' => $diproses, 'sisa' => self::sisaPasswordNisn()];
    }

    /**
     * Tandai password user sudah sesuai NISN (atau sudah diganti sendiri)
     * agar proses bertahap tidak menimpanya. Aman sebelum migrasi jalan.
     */
    public static function tandaiPasswordSelesai(int $userId): void
    {
        if (Schema::hasTable('users') && Schema::hasColumn('users', 'password_nisn_at')) {
            DB::table('users')->where('id', $userId)
                ->update(['password_nisn_at' => now()]);
        }
    }
}
