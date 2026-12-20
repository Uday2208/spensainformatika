<?php
namespace Tests\Feature;
use Tests\TestCase;
class HasilUjianStripKelasTest extends TestCase
{
    public function test_strip_pemilih_kelas_hanya_saat_kelas_dipilih(): void
    {
        $view = file_get_contents(resource_path('views/guru/ujian/hasil-show.blade.php'));
        $this->assertStringContainsString("@if(!empty(\$selectedKelas) && isset(\$kelasList)", $view);
        $this->assertStringContainsString('Silakan Pilih Kelas / Rombel Terlebih Dahulu', $view);
    }
}
