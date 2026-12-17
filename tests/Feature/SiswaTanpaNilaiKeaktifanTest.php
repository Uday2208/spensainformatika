<?php

namespace Tests\Feature;

use App\Models\Nilai;
use App\Models\Siswa;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SiswaTanpaNilaiKeaktifanTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('db:seed');
    }

    public function test_dashboard_siswa_tanpa_nilai_dan_keaktifan(): void
    {
        $siswaUser = User::where('username', '0100120231')->firstOrFail();
        $siswa = Siswa::where('user_id', $siswaUser->id)->firstOrFail();
        Nilai::create([
            'siswa_id' => $siswa->id, 'bab' => 'Bab Rahasia Nilai',
            'harian' => 91, 'tugas' => 92, 'quiz' => 93, 'proyek' => 94,
            'ulangan' => 95, 'nilai_akhir' => 96.5,
        ]);

        $this->actingAs($siswaUser)->get('/app/dashboard-siswa')
            ->assertOk()
            ->assertDontSee('Keaktifan')->assertDontSee('Rapor')
            ->assertDontSee('Nilai Akhir')->assertDontSee('Bab Rahasia Nilai')
            ->assertDontSee('96.5')->assertDontSee('KKM');
        // Data nilai tetap ada, hanya tidak ditampilkan ke siswa.
        $this->assertDatabaseHas('nilais', ['siswa_id' => $siswa->id, 'nilai_akhir' => 96.5]);
    }

    public function test_menu_keaktifan_hilang_semua_peran(): void
    {
        $guru = User::where('username', 'guru')->firstOrFail();
        $this->actingAs($guru)->get('/app/penilaian-harian')->assertRedirect('/app/absensi');
        $this->actingAs($guru)->get('/app/rekap-keaktifan')->assertRedirect('/app/rekap-absensi');
        $this->actingAs($guru)->get('/app/dashboard-guru')->assertOk()
            ->assertDontSee('Keaktifan');
        $this->assertFileDoesNotExist(resource_path('views/guru/penilaian-harian.blade.php'));
        $this->assertFileDoesNotExist(resource_path('views/guru/rekap-keaktifan.blade.php'));
    }
}
