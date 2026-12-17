<?php

namespace Tests\Feature;

use App\Models\Kelas;
use App\Models\Siswa;
use App\Models\User;
use App\Services\NisnService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class NisnBertahapTest extends TestCase
{
    use RefreshDatabase;

    public function test_isi_nisn_massal_anti_bentrok_dan_password_bertahap(): void
    {
        $kelas = Kelas::create(['nama_kelas' => 'VII A', 'tingkat' => 7]);

        // NIS lama siswa pertama sama dengan NISN siswa kedua:
        // skenario bentrok UNIQUE yang menghentikan migrasi lama.
        $data = [
            ['username' => '0131054561', 'nisn_lama' => '0144566579'],
            ['username' => '0144566579', 'nisn_lama' => '262707193'],
            ['username' => '0150000001', 'nisn_lama' => '262707194'],
        ];
        foreach ($data as $i => $d) {
            $user = User::create([
                'name' => 'Siswa ' . $i,
                'username' => $d['username'],
                'password' => Hash::make('password-lama'),
                'role' => 'siswa',
            ]);
            Siswa::create([
                'user_id' => $user->id,
                'kelas_id' => $kelas->id,
                'nisn' => $d['nisn_lama'],
            ]);
        }

        // Isi nisn selaras semua lewat UPDATE massal, tanpa bentrok.
        $this->assertSame(3, NisnService::selaraskanIsiNisn());
        foreach ($data as $d) {
            $this->assertDatabaseHas('siswas', ['nisn' => $d['username']]);
        }
        // Idempoten.
        $this->assertSame(0, NisnService::selaraskanIsiNisn());

        // Password bertahap: anggaran 0 detik tetap memproses 1 siswa.
        $this->assertSame(3, NisnService::sisaPasswordNisn());
        $hasil = NisnService::prosesPasswordNisnBertahap(0.0);
        $this->assertSame(1, $hasil['diproses']);
        $this->assertSame(2, $hasil['sisa']);

        $hasil = NisnService::prosesPasswordNisnBertahap(60.0);
        $this->assertSame(2, $hasil['diproses']);
        $this->assertSame(0, $hasil['sisa']);

        foreach ($data as $d) {
            $user = User::where('username', $d['username'])->first();
            $this->assertTrue(Hash::check($d['username'], $user->password));
            $this->assertNotNull($user->password_nisn_at);
        }

        // Klik berikutnya tidak memproses apa pun lagi.
        $hasil = NisnService::prosesPasswordNisnBertahap(60.0);
        $this->assertSame(0, $hasil['diproses']);
    }
}
