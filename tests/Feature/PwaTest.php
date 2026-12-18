<?php

namespace Tests\Feature;

use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PwaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_manifest_spensa_informatika_layar_penuh(): void
    {
        $respons = $this->get('/manifest.webmanifest')->assertOk();
        $manifest = json_decode($respons->getContent(), true);

        $this->assertSame('Spensa Informatika', $manifest['name']);
        $this->assertSame('Spensa Informatika', $manifest['short_name']);
        $this->assertSame('standalone', $manifest['display']);
        $sizes = array_column($manifest['icons'], 'sizes');
        $this->assertContains('192x192', $sizes);
        $this->assertContains('512x512', $sizes);
    }

    public function test_ikon_png_192_dan_512_dari_logo(): void
    {
        // Logo uji 10x10 merah sebagai data URI, seperti logo sekolah di setting.
        $img = imagecreatetruecolor(10, 10);
        imagefill($img, 0, 0, imagecolorallocate($img, 200, 0, 0));
        ob_start();
        imagepng($img);
        $logo = 'data:image/png;base64,' . base64_encode((string) ob_get_clean());
        imagedestroy($img);
        Setting::create(['key' => 'app_logo', 'value' => $logo]);
        Setting::lupakanCachePublik();

        foreach ([192, 512] as $size) {
            $respons = $this->get("/pwa/icon-{$size}.png")->assertOk();
            $this->assertSame('image/png', $respons->headers->get('Content-Type'));
            $info = getimagesizefromstring($respons->getContent());
            $this->assertSame($size, $info[0]);
            $this->assertSame($size, $info[1]);
        }

        $this->get('/pwa/icon-100.png')->assertNotFound();
    }

    public function test_service_worker_tidak_cache_login_dan_data(): void
    {
        $sw = file_get_contents(base_path('public/sw.js'));
        $this->assertStringContainsString('/pwa/icon-192.png', $sw);
        $this->assertStringContainsString('/pwa/icon-512.png', $sw);
        $this->assertStringNotContainsString("'/login'", $sw);
        $this->assertStringNotContainsString("'/app/", $sw);

        $this->get('/pwa/offline')->assertOk()->assertSee('Sedang Offline');
        $this->get('/login')->assertOk()
            ->assertSee('/manifest.webmanifest', false)
            ->assertSee('Spensa Informatika', false);
    }
}
