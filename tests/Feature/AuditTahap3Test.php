<?php

namespace Tests\Feature;

use App\Models\Siswa;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Audit keamanan tahap 3 (18 Des 2026): butir 7 XSS popup presensi.
 */
class AuditTahap3Test extends TestCase
{
    use RefreshDatabase;

    private User $guru;

    private User $userSiswa;

    private Siswa $siswa;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->artisan('db:seed');
        $this->guru = User::where('role', 'guru')->firstOrFail();
        $this->siswa = Siswa::firstOrFail();
        $this->userSiswa = $this->siswa->user;
        $this->guru->kelasMengajar()->syncWithoutDetaching([$this->siswa->kelas_id]);
    }

    public function test_popup_presensi_nama_siswa_sebagai_teks_bukan_innerhtml(): void
    {
        // Implementasi popup kini satu di resources/js/halaman.js
        // (tahap 22); ketiga view hanya membawa config JSON.
        $js = file_get_contents(resource_path('js/halaman.js'));
        $this->assertStringNotContainsString("popupIsiPresensi').innerHTML", $js);
        $this->assertStringContainsString('textContent = d.nama', $js);
        foreach (['wali-kelas', 'laporan-presensi-wali', 'rekap-absensi'] as $view) {
            $isi = file_get_contents(resource_path("views/guru/{$view}.blade.php"));
            $this->assertStringContainsString('detail-presensi-config', $isi, $view);
        }
    }
}
