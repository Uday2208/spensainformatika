<?php

namespace Tests\Feature;

use App\Models\Kelas;
use App\Models\LatihanSheetPengaturan;
use App\Models\LatihanSheetProgres;
use App\Models\Siswa;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Latihan Sheet kelas 7 (keputusan Wahyu 18 Des 2026): guru aktif/
 * nonaktif menu per kelas dan per soal, siswa belajar dari HP,
 * progres tersimpan, bukan nilai rapor.
 */
class LatihanSheetTest extends TestCase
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

    private function aktifkanMenu(): void
    {
        $this->actingAs($this->guru)->post('/app/latihan-sheet-guru/menu', [
            'kelas_id' => $this->siswa->kelas_id, 'aktif' => 1,
        ])->assertRedirect()->assertSessionHas('success');
    }

    public function test_menu_nonaktif_siswa_ditolak_dan_menu_hilang(): void
    {
        $this->actingAs($this->userSiswa)->get('/app/latihan-sheet')->assertForbidden();
        $this->actingAs($this->userSiswa)->get('/app/dashboard-siswa')
            ->assertOk()->assertDontSee('>Latihan<', false);
    }

    public function test_guru_aktifkan_menu_siswa_bisa_latihan_dan_progres_tersimpan(): void
    {
        $this->aktifkanMenu();
        $this->assertTrue(LatihanSheetPengaturan::menuAktif($this->siswa->kelas_id));

        $this->actingAs($this->userSiswa)->get('/app/latihan-sheet')
            ->assertOk()->assertSee('Latihan Sheet')->assertSee('Latihan SUM')
            ->assertSee('Latihan AVERAGE')->assertSee('Latihan IF')->assertSee('Soal Cerita')
            ->assertDontSee('Total Uang Jajan Seminggu');
        $this->actingAs($this->userSiswa)->get('/app/latihan-sheet/kelompok/latihan-sum')
            ->assertOk()->assertSee('Total Uang Jajan Seminggu');
        $this->actingAs($this->userSiswa)->get('/app/dashboard-siswa')
            ->assertOk()->assertSee('Latihan');

        // Jawaban statis ditolak, fungsi salah ditolak, rumus benar diterima.
        $this->actingAs($this->userSiswa)->postJson('/app/latihan-sheet/sum-uang-jajan/cek', [
            'rumus' => '26000',
        ])->assertOk()->assertJson(['benar' => false]);
        $this->actingAs($this->userSiswa)->postJson('/app/latihan-sheet/sum-uang-jajan/cek', [
            'rumus' => '=B2+B3+B4+B5',
        ])->assertOk()->assertJson(['benar' => false]);
        $this->actingAs($this->userSiswa)->postJson('/app/latihan-sheet/sum-uang-jajan/cek', [
            'rumus' => '=SUM(B2:B5)',
        ])->assertOk()->assertJson(['benar' => true]);

        $progres = LatihanSheetProgres::where('siswa_id', $this->siswa->id)
            ->where('soal_kode', 'sum-uang-jajan')->firstOrFail();
        $this->assertTrue((bool) $progres->selesai);
        $this->assertSame(3, (int) $progres->percobaan);

        // Petunjuk bertahap.
        $this->actingAs($this->userSiswa)->postJson('/app/latihan-sheet/if-tuntas/petunjuk')
            ->assertOk()->assertJson(['ke' => 1, 'total' => 3]);
        // IF teks dan COUNTIF dinilai benar.
        $this->actingAs($this->userSiswa)->postJson('/app/latihan-sheet/if-tuntas/cek', [
            'rumus' => '=IF(B2>=75,"Tuntas","Belum Tuntas")',
        ])->assertOk()->assertJson(['benar' => true]);
        $this->actingAs($this->userSiswa)->postJson('/app/latihan-sheet/countif-tuntas/cek', [
            'rumus' => '=COUNTIF(B2:B6,">=75")',
        ])->assertOk()->assertJson(['benar' => true]);
        $this->actingAs($this->userSiswa)->postJson('/app/latihan-sheet/diskon-koperasi/cek', [
            'rumus' => '=B2-(B2*10%)',
        ])->assertOk()->assertJson(['benar' => true]);

        // Guru melihat progres.
        $this->actingAs($this->guru)->get('/app/latihan-sheet-guru?kelas_id=' . $this->siswa->kelas_id)
            ->assertOk()->assertSee('Progres Siswa')->assertSee($this->userSiswa->name);
    }

    public function test_guru_nonaktifkan_soal_dan_kelas_lain_ditolak(): void
    {
        $this->aktifkanMenu();
        $this->actingAs($this->guru)->post('/app/latihan-sheet-guru/soal', [
            'kelas_id' => $this->siswa->kelas_id, 'soal_kode' => 'sum-uang-jajan', 'aktif' => 0,
        ])->assertRedirect()->assertSessionHas('success');

        $this->actingAs($this->userSiswa)->get('/app/latihan-sheet/kelompok/latihan-sum')
            ->assertOk()->assertDontSee('Total Uang Jajan Seminggu');
        $this->actingAs($this->userSiswa)->get('/app/latihan-sheet/sum-uang-jajan')->assertNotFound();

        // Nonaktifkan kelompok IF: kelompok hilang, soal IF ditolak.
        $this->actingAs($this->guru)->post('/app/latihan-sheet-guru/kelompok', [
            'kelas_id' => $this->siswa->kelas_id, 'kelompok' => 'latihan-if', 'aktif' => 0,
        ])->assertRedirect()->assertSessionHas('success');
        $this->actingAs($this->userSiswa)->get('/app/latihan-sheet')
            ->assertOk()->assertDontSee('Latihan IF');
        $this->actingAs($this->userSiswa)->get('/app/latihan-sheet/kelompok/latihan-if')->assertNotFound();
        $this->actingAs($this->userSiswa)->get('/app/latihan-sheet/if-tuntas')->assertNotFound();

        // Guru lain yang tidak mengampu kelas ini ditolak mengubah pengaturan.
        $kelasLain = Kelas::where('id', '!=', $this->siswa->kelas_id)->first();
        if ($kelasLain) {
            $this->actingAs($this->guru)->post('/app/latihan-sheet-guru/menu', [
                'kelas_id' => $kelasLain->id, 'aktif' => 1,
            ])->assertForbidden();
        }

        // Nonaktifkan menu lagi: halaman siswa ditolak.
        $this->actingAs($this->guru)->post('/app/latihan-sheet-guru/menu', [
            'kelas_id' => $this->siswa->kelas_id, 'aktif' => 0,
        ])->assertRedirect();
        $this->actingAs($this->userSiswa)->get('/app/latihan-sheet')->assertForbidden();
    }
}
