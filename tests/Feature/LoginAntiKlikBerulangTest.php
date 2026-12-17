<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class LoginAntiKlikBerulangTest extends TestCase
{
    use RefreshDatabase;

    public function test_halaman_login_mengunci_tombol_selama_proses(): void
    {
        $this->get('/login')
            ->assertOk()
            // Form dan tombol yang dikunci skrip anti klik berulang.
            ->assertSee('id="login-form"', false)
            ->assertSee('id="login-submit"', false)
            ->assertSee('id="login-spinner"', false)
            // Indikator proses + pengumuman untuk pembaca layar.
            ->assertSee('Memproses...', false)
            ->assertSee('Memproses login, mohon tunggu.', false)
            // Submit ganda dicegah, termasuk Enter berulang.
            ->assertSee('if (submitting)', false)
            ->assertSee("event.key === 'Enter'", false)
            // Tombol hidup lagi saat kembali lewat Back (bfcache).
            ->assertSee('pageshow', false)
            ->assertSee('event.persisted', false);
    }

    public function test_login_gagal_kembali_ke_form_dengan_tombol_hidup(): void
    {
        User::create([
            'name' => 'Guru Uji', 'username' => 'guru-uji',
            'password' => Hash::make('password'), 'role' => 'guru',
        ]);

        // Password salah: kembali ke login, username dipertahankan,
        // tombol tidak terkunci (halaman segar, tanpa atribut disabled).
        $this->post('/login', ['username' => 'guru-uji', 'password' => 'salah'])
            ->assertRedirect()
            ->assertSessionHasErrors('username');

        $this->get('/login')
            ->assertOk()
            ->assertSee('value="guru-uji"', false)
            ->assertDontSee('id="login-submit" type="submit" class="sp-btn w-full justify-center py-3" disabled', false);
    }

    public function test_login_benar_tetap_masuk_dashboard(): void
    {
        User::create([
            'name' => 'Guru Uji', 'username' => 'guru-uji',
            'password' => Hash::make('password'), 'role' => 'guru',
        ]);

        $this->post('/login', ['username' => 'guru-uji', 'password' => 'password'])
            ->assertRedirect('/app/dashboard-guru');
    }
}
