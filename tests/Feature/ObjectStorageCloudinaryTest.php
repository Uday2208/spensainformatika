<?php

namespace Tests\Feature;

use App\Models\Artikel;
use App\Models\Setting;
use App\Models\User;
use App\Services\CloudinaryStorage;
use App\Services\FileStorageService;
use App\Services\MigrasiGambarCloudinary;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ObjectStorageCloudinaryTest extends TestCase
{
    use RefreshDatabase;

    private string $pngDataUri;

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'services.cloudinary.cloud_name' => 'spensa-test',
            'services.cloudinary.api_key' => '123456789012345',
            'services.cloudinary.api_secret' => 'secret-uji',
            'services.cloudinary.folder' => 'spensainformatika',
        ]);
        $this->pngDataUri = 'data:image/png;base64,' . base64_encode(base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8Xw8AAwMCAO+ip1sAAAAASUVORK5CYII='
        ));
    }

    private function fakeUploadOk(): void
    {
        Http::fake(['api.cloudinary.com/*' => Http::response([
            'secure_url' => 'https://res.cloudinary.com/spensa-test/image/upload/v1/spensainformatika/logo/abc.png',
            'result' => 'ok',
        ], 200)]);
    }

    public function test_upload_gambar_ke_cloudinary_bertanda_tangan(): void
    {
        $this->fakeUploadOk();
        $file = UploadedFile::fake()->image('logo.png', 10, 10);
        $url = FileStorageService::upload($file, 'logo');
        $this->assertSame('https://res.cloudinary.com/spensa-test/image/upload/v1/spensainformatika/logo/abc.png', $url);
        Http::assertSent(fn ($r) => str_contains($r->url(), '/spensa-test/image/upload')
            && $r->hasFile('file') && str_contains($r->body(), 'name="signature"') && str_contains($r->body(), 'spensainformatika/logo'));
    }

    public function test_cloudinary_gagal_fallback_data_uri_serverless(): void
    {
        Http::fake(['api.cloudinary.com/*' => Http::response(['error' => ['message' => 'gagal']], 500)]);
        $_ENV['VERCEL'] = '1';
        try {
            $url = FileStorageService::upload(UploadedFile::fake()->image('foto.jpg', 10, 10), 'avatars');
        } finally {
            unset($_ENV['VERCEL']);
        }
        $this->assertStringStartsWith('data:image/', $url);
    }

    public function test_tanpa_env_tidak_memanggil_cloudinary(): void
    {
        config(['services.cloudinary.cloud_name' => null, 'services.cloudinary.api_key' => null, 'services.cloudinary.api_secret' => null]);
        Http::fake();
        $this->assertFalse(CloudinaryStorage::terkonfigurasi());
        $this->assertNull(CloudinaryStorage::uploadBytes('x', 'image/png', 'logo'));
        Http::assertNothingSent();
    }

    public function test_migrasi_base64_lama_idempoten_dan_dry_run(): void
    {
        Setting::create(['key' => 'app_logo', 'value' => $this->pngDataUri]);
        $user = User::factory()->create(['avatar' => $this->pngDataUri]);
        Artikel::create(['judul' => 'Uji', 'konten' => 'Isi', 'gambar' => [$this->pngDataUri, 'https://res.cloudinary.com/spensa-test/image/upload/v1/lama.png']]);

        $dry = MigrasiGambarCloudinary::jalankan(20, true);
        $this->assertSame(0, $dry['diproses']);
        $this->assertStringStartsWith('data:image', (string) Setting::where('key', 'app_logo')->value('value'));

        $this->fakeUploadOk();
        $hasil = MigrasiGambarCloudinary::jalankan(20);
        $this->assertSame(3, $hasil['berhasil']);
        $this->assertSame(0, $hasil['sisa']);
        $this->assertStringStartsWith('https://res.cloudinary.com/', (string) Setting::where('key', 'app_logo')->value('value'));
        $this->assertStringStartsWith('https://res.cloudinary.com/', (string) $user->fresh()->avatar);
        $this->assertStringStartsWith('https://res.cloudinary.com/', Artikel::first()->gambar[0]);

        $lagi = MigrasiGambarCloudinary::jalankan(20);
        $this->assertSame(0, $lagi['diproses']);
    }

    public function test_migrasi_gagal_data_lama_utuh(): void
    {
        Setting::create(['key' => 'app_logo', 'value' => $this->pngDataUri]);
        Http::fake(['api.cloudinary.com/*' => Http::response([], 500)]);
        $hasil = MigrasiGambarCloudinary::jalankan(20);
        $this->assertSame(1, $hasil['gagal']);
        $this->assertSame($this->pngDataUri, Setting::where('key', 'app_logo')->value('value'));
    }

    public function test_hapus_url_cloudinary_dan_url_lain_diabaikan(): void
    {
        $this->fakeUploadOk();
        $this->assertTrue(FileStorageService::delete('https://res.cloudinary.com/spensa-test/image/upload/v1/spensainformatika/logo/abc.png', 'logo'));
        Http::assertSent(fn ($r) => str_contains($r->url(), '/image/destroy')
            && $r['public_id'] === 'spensainformatika/logo/abc');
        $this->assertFalse(FileStorageService::delete('https://example.com/gambar.png', 'logo'));
    }
}
