<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class LoginRobotKapurContoh1Test extends TestCase
{
    use RefreshDatabase;

    public function test_halaman_login_memuat_animasi_contoh_satu(): void
    {
        $this->get('/login')
            ->assertOk()
            // Robot berjalan masuk, form muncul bertahap, tangan menunjuk,
            // jempol berhasil, wadah error untuk reaksi fetch.
            ->assertSee('rk-reveal', false)
            ->assertSee('rk-thumb-hand', false)
            ->assertSee('rk-leg-l', false)
            ->assertSee('id="rk-error"', false)
            ->assertSee('data-ada-error="0"', false);

        $js = file_get_contents(resource_path('js/login.js'));
        foreach (['rk-point-user', 'rk-point-pass', 'rk-yes', 'rk-no',
                  'Halo, ', 'Berhasil! Selamat masuk kelas'] as $teks) {
            $this->assertStringContainsString($teks, $js);
        }

        $css = file_get_contents(resource_path('css/app.css'));
        foreach (['rk-walkin', 'rk-muncul', 'rk-geleng', 'rk-lompat',
                  // Kursor tulisan Selamat Datang berkedip terus (infinite).
                  'rk-caret 1.1s ease-in-out 2s infinite'] as $teks) {
            $this->assertStringContainsString($teks, $css);
        }
    }

    public function test_login_benar_json_memberi_redirect_untuk_reaksi_jempol(): void
    {
        User::create([
            'name' => 'Guru Uji', 'username' => 'guru-uji',
            'password' => Hash::make('password'), 'role' => 'guru',
        ]);

        $this->postJson('/login', ['username' => 'guru-uji', 'password' => 'password'])
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('nama', 'Guru Uji')
            ->assertJsonPath('redirect', url('/app/dashboard-guru'));
        $this->assertAuthenticated();
    }

    public function test_login_salah_json_memberi_pesan_untuk_reaksi_geleng(): void
    {
        User::create([
            'name' => 'Guru Uji', 'username' => 'guru-uji',
            'password' => Hash::make('password'), 'role' => 'guru',
        ]);

        $this->postJson('/login', ['username' => 'guru-uji', 'password' => 'salah'])
            ->assertStatus(422)
            ->assertJsonPath('ok', false)
            ->assertJsonPath('message', 'Username atau password salah.');
        $this->assertGuest();
    }

    public function test_login_biasa_tanpa_json_tetap_redirect(): void
    {
        User::create([
            'name' => 'Guru Uji', 'username' => 'guru-uji',
            'password' => Hash::make('password'), 'role' => 'guru',
        ]);

        $this->post('/login', ['username' => 'guru-uji', 'password' => 'salah'])
            ->assertRedirect()
            ->assertSessionHasErrors('username');

        $this->post('/login', ['username' => 'guru-uji', 'password' => 'password'])
            ->assertRedirect('/app/dashboard-guru');
    }
}
