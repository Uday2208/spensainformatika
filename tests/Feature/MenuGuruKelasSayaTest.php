<?php

namespace Tests\Feature;

use App\Models\PeriodeAkademik;
use App\Models\Siswa;
use App\Models\User;
use App\Models\WaliKelas;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Sidebar guru (keputusan Wahyu 18 Des 2026): seksi Wali Kelas menjadi
 * menu dropdown Kelas Saya berisi Presensi Kelas, Laporan Presensi,
 * Anak Bermasalah. Hanya wali aktif.
 */
class MenuGuruKelasSayaTest extends TestCase
{
    use RefreshDatabase;

    public function test_dropdown_kelas_saya_hanya_wali_aktif(): void
    {
        $this->withoutVite();
        $this->artisan('db:seed');
        $guru = User::where('role', 'guru')->firstOrFail();
        $siswa = Siswa::firstOrFail();
        WaliKelas::updateOrCreate(
            ['kelas_id' => $siswa->kelas_id, 'periode_id' => PeriodeAkademik::aktifId()],
            ['guru_id' => $guru->id, 'is_aktif' => true]
        );

        $html = $this->actingAs($guru)->get('/app/dashboard-guru')->assertOk()->getContent();

        $this->assertStringContainsString('Kelas Saya', $html);
        $this->assertStringNotContainsString('Kehadiran Kelas Saya', $html);
        $this->assertStringNotContainsString('Wali Kelas ' . $siswa->kelas->nama_kelas, $html);
        $posisi = strpos($html, 'Kelas Saya');
        foreach (['/app/wali-kelas', '/app/wali-kelas/laporan', '/app/anak-bermasalah'] as $url) {
            $this->assertGreaterThan($posisi, strpos($html, $url));
        }
        // Urutan submenu: Presensi Kelas, Laporan Presensi, Anak Bermasalah.
        $this->assertLessThan(strpos($html, '/app/wali-kelas/laporan'), strpos($html, '/app/wali-kelas"'));
        $this->assertLessThan(strpos($html, '/app/anak-bermasalah'), strpos($html, '/app/wali-kelas/laporan'));

        $guruLain = User::create([
            'name' => 'Guru Bukan Wali', 'username' => 'guru-bukan-wali-uji',
            'password' => bcrypt('rahasia-uji'), 'role' => 'guru',
        ]);
        $htmlLain = $this->actingAs($guruLain)->get('/app/dashboard-guru')->assertOk()->getContent();
        $this->assertStringNotContainsString('Kelas Saya', $htmlLain);
        $this->assertStringNotContainsString('/app/anak-bermasalah', $htmlLain);
    }
}
