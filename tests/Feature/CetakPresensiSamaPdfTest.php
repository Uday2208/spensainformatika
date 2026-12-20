<?php

namespace Tests\Feature;

use App\Models\Absensi;
use App\Models\PeriodeAkademik;
use App\Models\Siswa;
use App\Models\User;
use App\Models\WaliKelas;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Tombol Cetak presensi = PDF yang sama dengan Unduh PDF (inline). */
class CetakPresensiSamaPdfTest extends TestCase
{
    use RefreshDatabase;

    public function test_cetak_presensi_kelas_dan_wali_sama_dengan_unduh_pdf(): void
    {
        $this->withoutVite();
        $this->artisan('db:seed');
        $guru = User::where('role', 'guru')->firstOrFail();
        $siswa = Siswa::firstOrFail();
        $guru->kelasMengajar()->syncWithoutDetaching([$siswa->kelas_id]);
        WaliKelas::updateOrCreate(
            ['kelas_id' => $siswa->kelas_id, 'periode_id' => PeriodeAkademik::aktifId()],
            ['guru_id' => $guru->id, 'is_aktif' => true]
        );
        foreach ([Absensi::SUMBER_MAPEL, Absensi::SUMBER_WALI] as $sumber) {
            Absensi::create([
                'siswa_id' => $siswa->id, 'tanggal' => now()->startOfMonth()->format('Y-m-d'),
                'status' => 'hadir', 'sumber' => $sumber,
                'kelas_id' => $siswa->kelas_id, 'guru_id' => $guru->id,
                'periode_id' => PeriodeAkademik::aktifId(),
            ]);
        }

        foreach ([
            "/app/rekap-absensi/export?kelas_id={$siswa->kelas_id}",
            '/app/wali-kelas/laporan/export',
            '/app/wali-kelas/export',
        ] as $url) {
            $unduh = $this->actingAs($guru)->get($url)->assertOk();
            $cetak = $this->actingAs($guru)->get($url . (str_contains($url, '?') ? '&' : '?') . 'cetak=1')->assertOk();
            $this->assertStringContainsString('attachment', $unduh->headers->get('Content-Disposition'));
            $this->assertStringContainsString('inline', $cetak->headers->get('Content-Disposition'));
            $this->assertStringContainsString('application/pdf', $cetak->headers->get('Content-Type'));
            $this->assertStringStartsWith('%PDF', $cetak->getContent());
            // Isi dokumen sama; hanya disposisi yang beda.
            $this->assertSame(strlen($unduh->getContent()), strlen($cetak->getContent()));
        }

        // Tombol Cetak mengarah ke export PDF cetak=1, bukan HTML cetak.
        $this->actingAs($guru)->get("/app/rekap-absensi?kelas_id={$siswa->kelas_id}")
            ->assertOk()->assertSee('/app/rekap-absensi/export?', false)->assertSee('cetak=1', false);
        $this->actingAs($guru)->get('/app/wali-kelas/laporan')
            ->assertOk()->assertSee('Cetak')->assertSee('cetak=1', false);
        $this->actingAs($guru)->get('/app/wali-kelas')
            ->assertOk()->assertSee('Cetak')->assertSee('/app/wali-kelas/export?cetak=1', false);
    }
}
