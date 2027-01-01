<?php

namespace Tests\Feature;

use Tests\TestCase;

class HasilUjianStripKelasTest extends TestCase
{
    public function test_pemilih_kelas_dropdown_hanya_saat_kelas_dipilih(): void
    {
        $view = file_get_contents(resource_path('views/guru/ujian/hasil-show.blade.php'));
        $this->assertStringContainsString('@if(!empty($selectedKelas) && isset($kelasList)', $view);
        $this->assertStringContainsString('Silakan Pilih Kelas / Rombel Terlebih Dahulu', $view);
        // Strip tab kelas diganti dropdown Pilih Kelas (perintah Wahyu 20 Des 2026)
        $this->assertStringContainsString('id="pilih-kelas-hasil" name="kelas_id" data-autosubmit', $view);
        $this->assertStringContainsString('>Pilih Kelas</label>', $view);
        $this->assertStringNotContainsString('overflow-x-auto pb-1 scrollbar-hide', $view);
    }

    public function test_tombol_kembali_detail_siswa_ke_kelas_awal(): void
    {
        $view = file_get_contents(resource_path('views/guru/ujian/hasil-detail-siswa.blade.php'));
        // Kembali langsung ke kelas siswa yang dipilih, bukan rekap semua kelas (perintah Wahyu 20 Des 2026)
        $this->assertStringContainsString("route('guru.hasil.show', \$ujian->id) }}{{ \$siswa->kelas_id ? '?kelas_id=' . \$siswa->kelas_id : '' }}", $view);
        $this->assertStringContainsString('Kembali ke Kelas', $view);
        $this->assertStringNotContainsString('Kembali ke Rekap Hasil Ujian', $view);
    }
}
