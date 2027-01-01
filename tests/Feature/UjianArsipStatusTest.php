<?php

namespace Tests\Feature;

use App\Models\HasilUjian;
use App\Models\PeriodeAkademik;
use App\Models\Siswa;
use App\Models\Ujian;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UjianArsipStatusTest extends TestCase
{
    use RefreshDatabase;

    private User $guru;

    private Siswa $siswa;

    private PeriodeAkademik $periode;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->artisan('db:seed');
        $this->guru = User::where('role', 'guru')->firstOrFail();
        $this->siswa = Siswa::firstOrFail();
        $this->guru->kelasMengajar()->syncWithoutDetaching([$this->siswa->kelas_id]);
        $this->periode = PeriodeAkademik::aktif();
    }

    private function buatUjian(string $judul, string $status): Ujian
    {
        $ujian = Ujian::create([
            'judul' => $judul,
            'bab' => 'Bab 1',
            'guru_id' => $this->guru->id,
            'periode_id' => $this->periode->id,
            'status' => $status,
            'durasi' => 60,
        ]);
        $ujian->kelasList()->attach($this->siswa->kelas_id);

        return $ujian;
    }

    private function payloadSetting(string $status): array
    {
        return [
            'tanggal' => '2026-12-17',
            'durasi' => 60,
            'kelas_ids' => [$this->siswa->kelas_id],
            'token_option' => 'keep',
            'status' => $status,
        ];
    }

    public function test_ujian_selesai_diarsipkan_tanpa_menghapus_hasil_dan_bisa_dipulihkan(): void
    {
        $ujian = $this->buatUjian('Ulangan Arsip', 'selesai');
        HasilUjian::create([
            'ujian_id' => $ujian->id,
            'siswa_id' => $this->siswa->id,
            'nilai_pg' => 80,
            'nilai_akhir' => 80,
            'status' => 'dinilai',
        ]);

        $this->actingAs($this->guru)
            ->post("/app/ujian/{$ujian->id}/arsip")
            ->assertRedirect('/app/ujian')
            ->assertSessionHas('success');

        $ujian->refresh();
        $this->assertSame('selesai', $ujian->status);
        $this->assertNotNull($ujian->archived_at);
        $this->assertDatabaseHas('hasil_ujians', ['ujian_id' => $ujian->id, 'siswa_id' => $this->siswa->id]);

        $this->actingAs($this->guru)->get('/app/ujian')
            ->assertOk()->assertDontSee('Ulangan Arsip');
        $this->actingAs($this->guru)->get('/app/ujian?status=arsip')
            ->assertOk()->assertSee('Ulangan Arsip')->assertSee('Pulihkan');
        $this->actingAs($this->guru)->get('/app/hasil-ujian')
            ->assertOk()->assertDontSee('Ulangan Arsip');
        $this->actingAs($this->guru)->get('/app/hasil-ujian?arsip=1')
            ->assertOk()->assertSee('Ulangan Arsip')->assertSee('Lihat Hasil Arsip');

        // Arsip bersifat baca saja sampai dipulihkan.
        $this->actingAs($this->guru)
            ->post("/app/ujian/{$ujian->id}/finalisasi")
            ->assertSessionHasErrors();
        $this->actingAs($this->guru)
            ->post("/app/ujian/{$ujian->id}/setting", $this->payloadSetting('draft'))
            ->assertSessionHasErrors();
        $this->assertSame('selesai', $ujian->fresh()->status);

        $this->actingAs($this->guru)
            ->post("/app/ujian/{$ujian->id}/pulihkan-arsip")
            ->assertRedirect('/app/ujian?status=selesai')
            ->assertSessionHas('success');
        $this->assertNull($ujian->fresh()->archived_at);
        $this->actingAs($this->guru)->get('/app/ujian?status=selesai')
            ->assertOk()->assertSee('Ulangan Arsip')->assertSee('Arsipkan');
    }

    public function test_status_ujian_tidak_bisa_dimundurkan_atau_melompat(): void
    {
        $selesai = $this->buatUjian('Ulangan Selesai', 'selesai');
        $aktif = $this->buatUjian('Ulangan Aktif', 'aktif');
        $draft = $this->buatUjian('Ulangan Draft', 'draft');

        foreach ([
            [$selesai, 'draft'],
            [$selesai, 'aktif'],
            [$aktif, 'draft'],
            [$aktif, 'selesai'],
            [$draft, 'selesai'],
        ] as [$ujian, $statusBaru]) {
            $statusAwal = $ujian->status;
            $this->actingAs($this->guru)
                ->post("/app/ujian/{$ujian->id}/setting", $this->payloadSetting($statusBaru))
                ->assertSessionHasErrors();
            $this->assertSame($statusAwal, $ujian->fresh()->status);
        }

        $this->actingAs($this->guru)
            ->delete("/app/ujian/{$selesai->id}")
            ->assertSessionHasErrors();
        $this->assertDatabaseHas('ujians', ['id' => $selesai->id, 'status' => 'selesai']);
    }

    public function test_hasil_koreksi_menu_terpisah_dan_hanya_ujian_selesai(): void
    {
        $this->buatUjian('Ulangan Draft Saja', 'draft');
        $this->buatUjian('Ulangan Aktif Saja', 'aktif');
        $this->buatUjian('Ulangan Selesai Saja', 'selesai');

        $dashboard = $this->actingAs($this->guru)->get('/app/dashboard-guru')->assertOk();
        $dashboard->assertSee('Hasil & Koreksi Ujian', false);
        $this->assertSame(1, substr_count($dashboard->getContent(), '/app/hasil-ujian'));

        $this->actingAs($this->guru)->get('/app/hasil-ujian')
            ->assertOk()
            ->assertSee('Ulangan Selesai Saja')
            ->assertDontSee('Ulangan Draft Saja')
            ->assertDontSee('Ulangan Aktif Saja');

        $this->actingAs($this->guru)->get('/app/ujian?status=selesai')
            ->assertOk()
            ->assertSee('Hasil & Koreksi', false)
            ->assertDontSee('Koreksi Essay');
    }
}
