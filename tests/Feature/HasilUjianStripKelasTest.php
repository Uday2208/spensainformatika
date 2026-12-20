<?php
namespace Tests\Feature;
use Tests\TestCase;
class HasilUjianStripKelasTest extends TestCase
{
    public function test_pemilih_kelas_dropdown_hanya_saat_kelas_dipilih(): void
    {
        $view = file_get_contents(resource_path('views/guru/ujian/hasil-show.blade.php'));
        $this->assertStringContainsString("@if(!empty(\$selectedKelas) && isset(\$kelasList)", $view);
        $this->assertStringContainsString('Silakan Pilih Kelas / Rombel Terlebih Dahulu', $view);
        // Strip tab kelas diganti dropdown Pilih Kelas (perintah Wahyu 20 Des 2026)
        $this->assertStringContainsString('id="pilih-kelas-hasil" name="kelas_id" data-autosubmit', $view);
        $this->assertStringContainsString('>Pilih Kelas</label>', $view);
        $this->assertStringNotContainsString('overflow-x-auto pb-1 scrollbar-hide', $view);
    }
}
