<?php

namespace Tests\Feature;

use App\Models\Absensi;
use App\Models\PeriodeAkademik;
use App\Models\Siswa;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SiswaKehadiranProfilTest extends TestCase
{
    use RefreshDatabase;

    public function test_kehadiran_siswa_hanya_periode_aktif(): void
    {
        $this->artisan('db:seed');
        $siswa = Siswa::with('user')->firstOrFail();
        $aktif = PeriodeAkademik::aktif();
        $lama = PeriodeAkademik::create([
            'tahun_ajaran' => '2025/2026', 'semester' => 'genap', 'is_aktif' => false,
        ]);
        Absensi::create(['siswa_id' => $siswa->id, 'tanggal' => '2026-12-10', 'status' => 'hadir', 'periode_id' => $aktif->id]);
        Absensi::create(['siswa_id' => $siswa->id, 'tanggal' => '2026-05-10', 'status' => 'alpha', 'periode_id' => $lama->id]);

        $this->actingAs($siswa->user)->get('/app/kehadiran-saya')
            ->assertOk()
            ->assertSee('Periode aktif: ' . $aktif->label())
            ->assertViewHas('rekap', fn ($rekap) => $rekap['hadir'] === 1 && $rekap['alpa'] === 0 && $rekap['total'] === 1);
    }

    public function test_simpan_profil_tanpa_perubahan_beri_keterangan(): void
    {
        $this->artisan('db:seed');
        $siswa = Siswa::with('user')->firstOrFail();

        $this->actingAs($siswa->user)->put('/app/profil', [
            'username' => $siswa->user->username,
        ])->assertSessionHasNoErrors()
            ->assertSessionHas('info', 'Tidak ada perubahan data. Isi atau ubah data terlebih dahulu bila ingin menyimpan.');
    }
}
