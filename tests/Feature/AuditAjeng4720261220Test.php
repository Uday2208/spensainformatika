<?php

namespace Tests\Feature;

use App\Services\FileStorageService;
use Tests\TestCase;

class AuditAjeng4720261220Test extends TestCase
{
    public function test_thumbnail_cloudinary_webp_300(): void
    {
        $url = FileStorageService::thumbnail('https://res.cloudinary.com/ba0ehh2q/image/upload/v1/artikels/x.jpg', 'artikel', 300);
        $this->assertStringContainsString('/upload/w_300,c_limit,f_webp,q_auto/', $url);
    }

    public function test_pagination_dan_cache_terpasang(): void
    {
        $adminSiswa = file_get_contents(app_path('Http/Controllers/Concerns/AdminSiswa.php'));
        $this->assertStringContainsString('paginate(50)', $adminSiswa);
        $admin = file_get_contents(app_path('Http/Controllers/AdminController.php'));
        $this->assertStringContainsString('Kelas::daftarTersimpan()', $admin);
        $publik = file_get_contents(app_path('Http/Controllers/PublicController.php'));
        $this->assertStringContainsString('Cache::remember', $publik);
        $sw = file_get_contents(base_path('public/sw.js'));
        $this->assertStringContainsString('/build/assets/', $sw);
    }
}
