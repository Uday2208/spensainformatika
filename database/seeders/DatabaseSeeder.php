<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Data contoh HANYA untuk lokal/testing (audit butir 3): menolak jalan
 * di produksi. Kredensial guru/siswa contoh dari environment
 * SEED_GURU_USERNAME/SEED_GURU_PASSWORD dan SEED_SISWA_PASSWORD;
 * bila kosong dibuat acak dan ditampilkan sekali di konsol lokal.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if (!app()->environment(['local', 'testing'])) {
            throw new \RuntimeException('DatabaseSeeder hanya boleh jalan di lokal/testing, bukan di ' . app()->environment() . '.');
        }

        $passwordGuru = (string) env('SEED_GURU_PASSWORD', '');
        $acakGuru = $passwordGuru === '';
        if ($acakGuru) {
            $passwordGuru = Str::password(16, letters: true, numbers: true, symbols: false);
        }
        $guru = \App\Models\User::create([
            'name' => 'Pak Guru Informatika',
            'username' => (string) env('SEED_GURU_USERNAME', 'guru'),
            'role' => 'guru',
            'password' => Hash::make($passwordGuru),
        ]);

        $kelas = \App\Models\Kelas::create([
            'nama_kelas' => 'X RPL 1',
            'tingkat' => '10'
        ]);

        $guru->kelasMengajar()->attach($kelas->id);

        $passwordSiswa = (string) env('SEED_SISWA_PASSWORD', '');
        $acakSiswa = $passwordSiswa === '';
        if ($acakSiswa) {
            $passwordSiswa = Str::password(16, letters: true, numbers: true, symbols: false);
        }
        $userSiswa = \App\Models\User::create([
            'name' => 'Budi Siswa',
            'username' => '0100120231',
            'role' => 'siswa',
            'password' => Hash::make($passwordSiswa),
        ]);

        \App\Models\Siswa::create([
            'user_id' => $userSiswa->id,
            'kelas_id' => $kelas->id,
            'nisn' => '0100120231',
        ]);

        if ($acakGuru) {
            $this->command?->info("Password guru contoh acak sekali tampil: {$passwordGuru}");
        }
        if ($acakSiswa) {
            $this->command?->info("Password siswa contoh acak sekali tampil: {$passwordSiswa}");
        }
    }
}
