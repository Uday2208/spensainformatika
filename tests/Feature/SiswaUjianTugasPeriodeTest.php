<?php

namespace Tests\Feature;

use App\Models\HasilUjian;
use App\Models\PeriodeAkademik;
use App\Models\Siswa;
use App\Models\Tugas;
use App\Models\Ujian;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SiswaUjianTugasPeriodeTest extends TestCase
{
    use RefreshDatabase;

    public function test_ujian_dan_tugas_siswa_hanya_periode_aktif(): void
    {
        $this->artisan('db:seed');
        $siswa = Siswa::with('user')->firstOrFail();
        $guru = User::where('role', 'guru')->firstOrFail();
        $aktif = PeriodeAkademik::aktif();
        $lama = PeriodeAkademik::create([
            'tahun_ajaran' => '2025/2026', 'semester' => 'genap', 'is_aktif' => false,
        ]);

        foreach ([[$aktif, 'Periode Aktif'], [$lama, 'Periode Lama']] as [$periode, $label]) {
            $ujian = Ujian::create([
                'judul' => 'Ujian ' . $label, 'bab' => 'Bab 1', 'guru_id' => $guru->id,
                'periode_id' => $periode->id, 'status' => 'aktif', 'durasi' => 60,
            ]);
            $ujian->kelasList()->attach($siswa->kelas_id);
            HasilUjian::create([
                'ujian_id' => $ujian->id, 'siswa_id' => $siswa->id, 'status' => 'dinilai',
            ]);
            $tugas = Tugas::create([
                'guru_id' => $guru->id, 'periode_id' => $periode->id,
                'judul' => 'Tugas ' . $label, 'tipe_target' => 'kelas',
                'kelas_id' => $siswa->kelas_id,
            ]);
            $tugas->kelases()->attach($siswa->kelas_id);
        }

        $this->actingAs($siswa->user)->get('/app/ujian-siswa')
            ->assertOk()
            ->assertSee('Ujian Periode Aktif')
            ->assertDontSee('Ujian Periode Lama');

        $this->actingAs($siswa->user)->get('/app/tugas-siswa')
            ->assertOk()
            ->assertSee('Tugas Periode Aktif')
            ->assertDontSee('Tugas Periode Lama');
    }
}
