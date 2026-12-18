<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Akun admin awal HANYA untuk lokal/testing (audit butir 3).
 * Kredensial dari environment SEED_ADMIN_USERNAME / SEED_ADMIN_PASSWORD;
 * bila password env kosong, dibuat acak dan ditampilkan sekali di konsol
 * lokal. Di produksi seeder ini menolak jalan.
 */
class AdminSeeder extends Seeder
{
    public function run(): void
    {
        if (!app()->environment(['local', 'testing'])) {
            throw new \RuntimeException('AdminSeeder hanya boleh jalan di lokal/testing, bukan di ' . app()->environment() . '.');
        }
        if (User::where('role', 'admin')->exists()) {
            $this->command?->info('Akun Admin sudah ada, tidak perlu membuat ulang.');
            return;
        }
        $username = (string) env('SEED_ADMIN_USERNAME', 'admin');
        $password = (string) env('SEED_ADMIN_PASSWORD', '');
        $acak = $password === '';
        if ($acak) {
            $password = Str::password(16, letters: true, numbers: true, symbols: false);
        }
        User::create([
            'name'     => 'Administrator',
            'username' => $username,
            'password' => Hash::make($password),
            'role'     => 'admin',
            'must_change_password' => \Illuminate\Support\Facades\Schema::hasColumn('users', 'must_change_password'),
        ]);
        $this->command?->info("Akun Admin lokal dibuat. Username: {$username}" . ($acak ? " | Password acak sekali tampil: {$password}" : ' | Password dari SEED_ADMIN_PASSWORD'));
    }
}
