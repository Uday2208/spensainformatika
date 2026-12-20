<?php
namespace Tests\Feature;
use App\Models\LatihanSheetProgres;
use App\Models\Siswa;
use App\Models\User;
use App\Support\LatihanSheetSoal;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
class LatihanSheetPetunjukBertahapTest extends TestCase
{
    use RefreshDatabase;
    public function test_petunjuk_tidak_pernah_bisa_disalin_jadi_jawaban(): void
    {
        foreach (LatihanSheetSoal::bawaan() as $soal) {
            $p = LatihanSheetSoal::petunjukBertahap($soal);
            $this->assertCount(3, $p, $soal['kode']);
            $this->assertStringNotContainsString('=', $p[0], $soal['kode']);
            $this->assertStringNotContainsString('B2', $p[1], $soal['kode']);
            $this->assertStringContainsString('A1', $p[2], $soal['kode']);
            $this->assertStringNotContainsString('B2:B', $p[2], $soal['kode']);
        }
    }
    public function test_ui_dan_benar_dengan_petunjuk(): void
    {
        $this->withoutVite();
        $this->artisan('db:seed');
        $guru = User::where('role', 'guru')->firstOrFail();
        $siswa = Siswa::firstOrFail();
        $guru->kelasMengajar()->syncWithoutDetaching([$siswa->kelas_id]);
        $this->actingAs($guru)->post('/app/latihan-sheet-guru/kelompok', [
            'kelas_id' => $siswa->kelas_id, 'kelompok' => 'latihan-sum', 'aktif' => 1,
        ])->assertRedirect();
        $u = $siswa->user;
        $this->actingAs($u)->postJson('/app/latihan-sheet/sum-kantin/petunjuk')
            ->assertOk()->assertJson(['ke' => 1, 'total' => 3, 'habis' => false]);
        $this->actingAs($u)->get('/app/latihan-sheet/sum-kantin')->assertOk()
            ->assertSee('Petunjuk Berikutnya (2 dari 3)')
            ->assertSee('Petunjuk dipakai:')->assertSee('bg-amber-50', false);
        $this->actingAs($u)->postJson('/app/latihan-sheet/sum-kantin/petunjuk')->assertJson(['ke' => 2]);
        $this->actingAs($u)->postJson('/app/latihan-sheet/sum-kantin/petunjuk')
            ->assertJson(['ke' => 3, 'habis' => true]);
        $this->actingAs($u)->get('/app/latihan-sheet/sum-kantin')->assertOk()->assertSee('Petunjuk Habis');
        $this->actingAs($u)->postJson('/app/latihan-sheet/sum-kantin/cek', ['rumus' => '=SUM(B2:B5)'])
            ->assertOk()->assertJson(['benar' => true, 'benar_dengan_petunjuk' => true, 'petunjuk_dipakai' => 3])
            ->assertJsonPath('pesan', 'Benar dengan petunjuk. Kerja bagus.');
    }
}
