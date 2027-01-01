<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SiswaProfilPasswordTest extends TestCase
{
    use RefreshDatabase;

    private User $siswa;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('db:seed');
        $this->siswa = User::where('username', '0100120231')->firstOrFail();
        $this->siswa->update(['password' => Hash::make('sandi-lama-123')]);
    }

    public function test_halaman_profil_menampilkan_syarat_sandi_dan_peringatan_username(): void
    {
        $this->actingAs($this->siswa)->get('/app/profil-saya')
            ->assertOk()
            ->assertSee('Kata Sandi Lama')
            ->assertSee('Konfirmasi Kata Sandi Baru')
            ->assertSee('Minimal 8 karakter')
            ->assertSee('masuk berikutnya wajib memakai nama pengguna baru', false);
    }

    public function test_ganti_sandi_ditolak_tanpa_sandi_lama_konfirmasi_dan_minimal_delapan(): void
    {
        // Tanpa kata sandi lama
        $this->actingAs($this->siswa)->put('/app/profil', [
            'username' => 'siswa',
            'password' => 'sandi-baru-123',
            'password_confirmation' => 'sandi-baru-123',
        ])->assertSessionHasErrors('current_password');

        // Kata sandi lama salah
        $this->actingAs($this->siswa)->put('/app/profil', [
            'username' => 'siswa',
            'current_password' => 'sandi-salah-123',
            'password' => 'sandi-baru-123',
            'password_confirmation' => 'sandi-baru-123',
        ])->assertSessionHasErrors('current_password');

        // Kurang dari 8 karakter
        $this->actingAs($this->siswa)->put('/app/profil', [
            'username' => 'siswa',
            'current_password' => 'sandi-lama-123',
            'password' => 'pendek',
            'password_confirmation' => 'pendek',
        ])->assertSessionHasErrors('password');

        // Konfirmasi tidak sama
        $this->actingAs($this->siswa)->put('/app/profil', [
            'username' => 'siswa',
            'current_password' => 'sandi-lama-123',
            'password' => 'sandi-baru-123',
            'password_confirmation' => 'sandi-lain-123',
        ])->assertSessionHasErrors('password');

        $this->assertTrue(Hash::check('sandi-lama-123', $this->siswa->fresh()->password));
    }

    public function test_ganti_sandi_berhasil_dengan_sandi_lama_benar_dan_konfirmasi_sama(): void
    {
        $this->actingAs($this->siswa)->put('/app/profil', [
            'username' => 'siswa',
            'current_password' => 'sandi-lama-123',
            'password' => 'sandi-baru-123',
            'password_confirmation' => 'sandi-baru-123',
        ])->assertSessionHasNoErrors()->assertSessionHas('success');

        $this->assertTrue(Hash::check('sandi-baru-123', $this->siswa->fresh()->password));
    }

    public function test_update_profil_tanpa_ganti_sandi_tetap_bisa(): void
    {
        // Audit butir 38: ganti username wajib verifikasi password saat ini.
        $this->actingAs($this->siswa)->put('/app/profil', [
            'username' => 'siswa',
        ])->assertSessionHasErrors('current_password');

        $this->actingAs($this->siswa)->put('/app/profil', [
            'username' => 'siswa',
            'current_password' => 'sandi-lama-123',
        ])->assertSessionHasNoErrors()->assertSessionHas('success');

        $this->assertTrue(Hash::check('sandi-lama-123', $this->siswa->fresh()->password));
    }
}
