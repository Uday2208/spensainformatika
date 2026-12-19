<?php

namespace Tests\Feature;

use Tests\TestCase;

/**
 * Checklist Ajeng 19 Des 2026: perbaikan HP P1-P3 terkunci regresi.
 * Bagian "bukan masalah" tidak diubah (menu Nilai siswa tetap tidak ada,
 * tanggal blog tetap tidak ditampilkan).
 */
class ChecklistAjengTest extends TestCase
{
    public function test_p1_indikator_memuat_tidak_nyangkut_dan_menu_umpan_balik(): void
    {
        $nav = file_get_contents(resource_path('js/nav-ajax.js'));
        $this->assertStringContainsString('pewaktuBatas', $nav);
        $this->assertStringContainsString('20000', $nav);
        $this->assertStringContainsString('pageshow', $nav);
        $this->assertStringContainsString('sp-menu-ditekan', $nav);

        $css = file_get_contents(resource_path('css/app.css'));
        $this->assertStringContainsString('sp-menu-ditekan', $css);
        $this->assertStringContainsString('touch-action: manipulation', $css);
        // Target sentuh segmen presensi wali di HP minimal 44px.
        $this->assertStringContainsString('.wk-seg span{width:44px;height:48px', $css);
        $this->assertStringContainsString('sp-sembunyi-hp', $css);
    }

    public function test_p1_statistik_materi_nol_disembunyikan(): void
    {
        $home = file_get_contents(resource_path('views/home.blade.php'));
        $this->assertStringContainsString("(\$stats['materi'] ?? 0) > 0", $home);
    }

    public function test_p1_kesan_masukan_dari_profil_siswa(): void
    {
        $profil = file_get_contents(resource_path('views/siswa/profil.blade.php'));
        $this->assertStringContainsString('/app/kesan-masukan', $profil);
        $this->assertStringContainsString('Tulis Kesan', $profil);
    }

    public function test_p2_alamat_materi_satu_dan_tombol_latihan(): void
    {
        $layout = file_get_contents(resource_path('views/layouts/app.blade.php'));
        $this->assertStringNotContainsString("url('/app/tugas-siswa')", $layout);
        $dash = file_get_contents(resource_path('views/siswa/dashboard.blade.php'));
        $this->assertStringContainsString('Mulai Latihan', $dash);
        $this->assertStringContainsString('Alpa', $dash);
        $this->assertStringNotContainsString('Alpha', $dash);
    }

    public function test_p2_istilah_alpa_dan_dispen_dijelaskan(): void
    {
        foreach (glob(resource_path('views/**/*.blade.php')) as $file) {
            $isi = file_get_contents($file);
            $this->assertStringNotContainsString('Alpha Hari Ini', $isi, $file);
            $this->assertStringNotContainsString('<b>A</b> Alpha', $isi, $file);
        }
        $wali = file_get_contents(resource_path('views/guru/wali-kelas.blade.php'));
        $this->assertStringContainsString('Dispen (dispensasi kegiatan sekolah)', $wali);
    }

    public function test_p2_artikel_berparagraf_dan_p3_label_pendampingan(): void
    {
        $artikel = file_get_contents(resource_path('views/artikel/detail.blade.php'));
        $this->assertStringContainsString('Isi Kabar', $artikel);
        $this->assertStringContainsString('paragrafArtikel', $artikel);

        $layout = file_get_contents(resource_path('views/layouts/app.blade.php'));
        $this->assertStringContainsString('Catatan Pendampingan Siswa', $layout);
        $this->assertStringNotContainsString('>Anak Bermasalah<', $layout);
    }
}
