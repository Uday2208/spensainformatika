<?php

namespace Tests\Feature;

use Tests\TestCase;

class PresensiRapiHpTest extends TestCase
{
    public function test_presensi_kelas_dan_wali_satu_baris_nomor_nama_dropdown(): void
    {
        foreach (['guru/absensi', 'guru/wali-kelas'] as $view) {
            $isi = file_get_contents(resource_path("views/{$view}.blade.php"));
            $this->assertStringContainsString('presensi-rapi', $isi, $view);
            $this->assertStringContainsString('table-fixed', $isi, $view);
            foreach (['Hadir', 'Sakit', 'Ijin', 'Alpa', 'Dispen'] as $label) {
                $this->assertStringContainsString($label, $isi, "{$view}: {$label}");
            }
            $this->assertStringNotContainsString('Dispen (dispensasi', $isi, $view);
            $this->assertStringNotContainsString('wk-seg', $isi, $view);
        }

        $js = file_get_contents(resource_path('js/halaman.js'));
        $this->assertStringContainsString("querySelectorAll('#wkForm .wk-select')", $js);
    }
}
