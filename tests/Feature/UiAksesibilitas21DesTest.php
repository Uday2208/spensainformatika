<?php

namespace Tests\Feature;

use Tests\TestCase;

class UiAksesibilitas21DesTest extends TestCase
{
    private function isi(string $p): string
    {
        return file_get_contents(base_path($p));
    }

    public function test_dropdown_aria_expanded(): void
    {
        $this->assertSame(3, substr_count($this->isi('resources/views/layouts/app.blade.php'), ':aria-expanded="open"'));
        $this->assertStringContainsString(':aria-expanded="open"', $this->isi('resources/views/layouts/public.blade.php'));
    }

    public function test_label_pencarian_dan_istilah_ijin(): void
    {
        $this->assertStringContainsString('aria-label="Cari NISN atau nama siswa"', $this->isi('resources/views/admin/data-siswa.blade.php'));
        $this->assertStringNotContainsString('>Izin<', $this->isi('resources/views/siswa/kehadiran.blade.php'));
        $this->assertStringContainsString('Tanggal Presensi', $this->isi('resources/views/guru/absensi.blade.php'));
    }

    public function test_kesan_di_beranda_siswa_dan_empty_state(): void
    {
        $this->assertStringContainsString("url('/app/kesan-masukan')", $this->isi('resources/views/siswa/dashboard.blade.php'));
        $this->assertStringContainsString('Tambah Catatan', $this->isi('resources/views/guru/anak-bermasalah.blade.php'));
    }

    public function test_target_sentuh_dan_fokus(): void
    {
        $css = $this->isi('resources/css/app.css');
        $this->assertStringContainsString('summary { min-height:44px', $css);
        $this->assertStringContainsString('summary:focus-visible', $css);
    }
}
