<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Navigasi tanpa refresh penuh (19 Des 2026): layout aplikasi wajib
 * menyediakan wadah isi yang bisa ditukar (#konten-isi), judul halaman,
 * bilah progres + pil memuat, dan modul nav-ajax terdaftar di bundel.
 * Menu/header tetap diam; hanya isi yang berganti.
 */
class NavigasiAjaxTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->artisan('db:seed');
    }

    public function test_layout_semua_peran_punya_wadah_navigasi_ajax(): void
    {
        $tujuan = [
            'admin' => '/app/dashboard-admin',
            'guru' => '/app/dashboard-guru',
            'siswa' => '/app/dashboard-siswa',
        ];
        foreach ($tujuan as $peran => $url) {
            $user = User::where('role', $peran)->first()
                ?? User::factory()->create(['role' => $peran]);
            $this->actingAs($user)->get($url)
                ->assertOk()
                ->assertSee('id="konten-isi"', false)
                ->assertSee('id="judul-halaman"', false)
                ->assertSee('id="sp-nav-bilah"', false)
                ->assertSee('id="sp-nav-pil"', false)
                ->assertSee('id="sidebar-utama"', false);
        }
    }

    public function test_modul_nav_ajax_terdaftar_dan_aman(): void
    {
        $appJs = file_get_contents(resource_path('js/app.js'));
        $this->assertStringContainsString("import './nav-ajax';", $appJs);

        $nav = file_get_contents(resource_path('js/nav-ajax.js'));
        // Fallback unduhan/logout dan larangan kirim ulang saat gagal.
        $this->assertStringContainsString('backup-database', $nav);
        $this->assertStringContainsString('data-no-ajax', $nav);
        $this->assertStringContainsString('spensa:halaman', $nav);
        $this->assertStringContainsString('pushState', $nav);
        $this->assertStringContainsString('popstate', $nav);
        // Rasa respons Ajeng 1-3: indikator terikat request (finally +
        // hitung bersamaan), skeleton seketika, tanpa pudar menunggu.
        $this->assertStringContainsString('requestAktif', $nav);
        $this->assertStringContainsString('finally', $nav);
        $this->assertStringContainsString('sp-skeleton', $nav);
        $this->assertStringContainsString('pointerdown', $nav);
        // Form unduh PDF/CSV tidak boleh ditelan AJAX: formAction tombol hanya
        // dipakai bila atribut formaction benar-benar ada, kalau tidak properti
        // itu berisi URL halaman dan unduhan tidak pernah terjadi.
        $this->assertStringContainsString("hasAttribute('formaction')", $nav);
        $this->assertStringContainsString('export-csv', $nav);
        $css = file_get_contents(resource_path('css/app.css'));
        $this->assertStringContainsString('#konten-isi.sp-nav-masuk{animation:sp-nav-masuk .15s', $css);
        $this->assertStringNotContainsString('sp-nav-keluar{opacity:.35', $css);

        // Modul halaman bisa inisialisasi ulang setelah isi berganti.
        foreach (['halaman.js', 'guru-nilai.js', 'admin-dashboard.js', 'siswa-profil.js',
            'animasi-siswa.js'] as $modul) {
            $isi = file_get_contents(resource_path('js/'.$modul));
            $this->assertStringContainsString('spensa:halaman', $isi, $modul);
        }
    }
}
