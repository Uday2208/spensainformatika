<?php

namespace Tests\Feature;

use App\Models\Artikel;
use App\Models\Komentar;
use App\Models\Siswa;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BerandaTanpaTanggalTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_beranda_tanpa_tanggal_dan_semua_komentar_disetujui_berjalan(): void
    {
        $this->artisan('db:seed');
        $siswa = Siswa::firstOrFail();
        $artikel = Artikel::create(['judul' => 'Kabar Uji', 'konten' => 'Isi kabar uji.']);
        $artikel->forceFill(['created_at' => '2026-08-07 10:00:00'])->save();
        Artikel::create(['judul' => 'Kabar Kedua', 'konten' => 'Isi kedua.']);

        $this->assertStringContainsString(
            "classList.toggle('sp-voices-paused')",
            file_get_contents(resource_path('js/halaman.js'))
        );
        // CSS voices kini di bundel app.css (CSP style-src 'self').
        $css = file_get_contents(resource_path('css/app.css'));
        $this->assertStringContainsString('prefers-reduced-motion', $css);
        $this->assertStringContainsString('animation-play-state:paused', $css);
        for ($i = 1; $i <= 8; $i++) {
            Komentar::create([
                'siswa_id' => $siswa->id,
                'isi_komentar' => "Kesan siswa nomor {$i}",
                'is_anonim' => true,
                'status' => 'disetujui',
            ]);
        }
        Komentar::create([
            'siswa_id' => $siswa->id,
            'isi_komentar' => 'Kesan belum disetujui',
            'is_anonim' => true,
            'status' => 'menunggu',
        ]);

        $respons = $this->get('/')->assertOk();
        $respons->assertDontSee('07 August 2026')
            ->assertDontSee('AUG 2026')
            ->assertDontSee('Kesan belum disetujui')
            ->assertSee('sp-voices-track', false)
            ->assertDontSee("classList.toggle('sp-voices-paused')", false)
            ->assertDontSee('.sp-voices:hover', false)
            ->assertDontSee('font-semibold text-white hover:underline">Masuk Sistem', false);
        // CSS voices kini di bundel app.css (CSP style-src 'self').
        $css = file_get_contents(resource_path('css/app.css'));
        $this->assertStringContainsString('prefers-reduced-motion', $css);
        $this->assertStringContainsString('animation-play-state:paused', $css);
        for ($i = 1; $i <= 8; $i++) {
            $respons->assertSee("Kesan siswa nomor {$i}");
        }

        $this->get('/artikel')->assertOk()->assertDontSee('07 Aug 2026');
    }
}
