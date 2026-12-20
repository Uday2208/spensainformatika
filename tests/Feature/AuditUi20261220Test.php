<?php

namespace Tests\Feature;

use Tests\TestCase;

class AuditUi20261220Test extends TestCase
{
    public function test_dashboard_satu_tugas_dan_statistik_ringkas(): void
    {
        foreach (['admin/dashboard', 'guru/dashboard'] as $v) {
            $isi = file_get_contents(resource_path("views/$v.blade.php"));
            $this->assertStringContainsString('TUGAS HARI INI', $isi);
            $this->assertStringContainsString('sp-stat-strip', $isi);
            $this->assertStringNotContainsString('rounded-2xl', $isi);
            $this->assertStringNotContainsString('shadow-lg', $isi);
        }
    }

    public function test_beranda_tanpa_eyebrow_dan_panah_rutin(): void
    {
        $isi = file_get_contents(resource_path('views/home.blade.php'));
        $this->assertStringNotContainsString('Buletin Kelas Informatika', $isi);
        $this->assertStringContainsString('Baca kabar ini', $isi);
        $this->assertStringNotContainsString('Baca selengkapnya', $isi);
    }
}
