<?php

namespace Tests\Feature;

use App\Models\Artikel;
use Tests\TestCase;

class AuditMaksimal20261220Test extends TestCase
{
    public function test_migrasi_sesi_aktif_masuk_pembaruan_database(): void
    {
        $isi = file_get_contents(app_path('Http/Controllers/AdminPengaturanController.php'));
        $this->assertStringContainsString('2026_12_18_080000_sesi_aktif_ujian_siswa.php', $isi);
        $this->assertStringContainsString('sesi_aktif_ujian_ada', $isi);
    }

    public function test_modal_dan_label_tabel_aksesibel(): void
    {
        $kerjakan = file_get_contents(resource_path('views/siswa/ujian/kerjakan.blade.php'));
        $this->assertStringContainsString('aria-modal="true"', $kerjakan);
        $nilai = file_get_contents(resource_path('views/guru/nilai.blade.php'));
        $this->assertStringContainsString('aria-label="Nilai harian', $nilai);
        $this->assertStringContainsString('<th scope="col"', $nilai);
    }

    public function test_cuplikan_dan_judul_artikel(): void
    {
        $a = new Artikel(['judul' => 'PENGARUH TEKNOLOGI', 'konten' => 'A. Pengertian teknologi adalah pengaruh besar bagi kelas.']);
        $this->assertSame('Pengaruh Teknologi', $a->judul_tampil);
        $this->assertStringStartsNotWith('A. Pengertian', $a->cuplikan());
        $b = new Artikel(['judul' => 'Dampak', 'konten' => 'Dampak Positif 1. Kemudahan Akses Informasi. 2. Efisiensi Waktu.']);
        $this->assertSame('Dampak Positif Kemudahan Akses Informasi. Efisiensi Waktu.', $b->cuplikan());
    }

    public function test_sitemap_dan_favicon(): void
    {
        $this->get('/sitemap.xml')->assertOk()->assertSee('<urlset', false);
        $this->get('/favicon.ico')->assertRedirect('/favicon.svg');
    }
}
