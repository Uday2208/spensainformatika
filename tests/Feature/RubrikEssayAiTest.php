<?php

namespace Tests\Feature;

use App\Models\PeriodeAkademik;
use App\Models\Siswa;
use App\Models\Soal;
use App\Models\Ujian;
use App\Models\User;
use App\Services\Ai\AiGradingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RubrikEssayAiTest extends TestCase
{
    use RefreshDatabase;

    public function test_skor_dihitung_dari_status_poin_bukan_kata_persis(): void
    {
        // Semua poin wajib terpenuhi maknanya = skor penuh.
        $this->assertSame(20, AiGradingService::scoreFromPoin([
            ['poin' => 'A', 'status' => 'terpenuhi'],
            ['poin' => 'B', 'status' => 'terpenuhi'],
        ], []));
        // Skor sebagian: 1 penuh + 1 sebagian dari 2 poin = 75% -> 15.
        $this->assertSame(15, AiGradingService::scoreFromPoin([
            ['poin' => 'A', 'status' => 'terpenuhi'],
            ['poin' => 'B', 'status' => 'sebagian'],
        ], []));
        // Pendukung tidak menggantikan wajib yang hilang.
        $this->assertSame(5, AiGradingService::scoreFromPoin([
            ['poin' => 'A', 'status' => 'tidak'],
            ['poin' => 'B', 'status' => 'tidak'],
        ], [
            ['poin' => 'C', 'status' => 'terpenuhi'],
        ]));
        $this->assertNull(AiGradingService::scoreFromPoin([], []));
    }

    public function test_essay_otomatis_wajib_poin_kunci_dan_tersimpan(): void
    {
        $this->withoutVite();
        $this->artisan('db:seed');
        $guru = User::where('role', 'guru')->firstOrFail();
        $siswa = Siswa::firstOrFail();
        $guru->kelasMengajar()->syncWithoutDetaching([$siswa->kelas_id]);
        $ujian = Ujian::create([
            'judul' => 'Ulangan Rubrik', 'bab' => 'Bab 1', 'guru_id' => $guru->id,
            'periode_id' => PeriodeAkademik::aktifId(), 'status' => 'draft',
            'durasi' => 60, 'token' => 'ABC123',
        ]);

        // Tanpa poin wajib: ditolak.
        $this->actingAs($guru)->post("/app/ujian/{$ujian->id}/soal", [
            'tipe' => 'essay', 'mode_essay' => 'otomatis',
            'pertanyaan' => 'Jelaskan komputer.', 'bobot' => 10,
        ])->assertSessionHasErrors();
        $this->assertDatabaseMissing('soals', ['pertanyaan' => 'Jelaskan komputer.']);

        // Dengan poin wajib + pendukung: tersimpan dan terpecah per baris.
        $this->actingAs($guru)->post("/app/ujian/{$ujian->id}/soal", [
            'tipe' => 'essay', 'mode_essay' => 'otomatis',
            'pertanyaan' => 'Jelaskan komputer.', 'bobot' => 10,
            'poin_wajib' => "- Perangkat keras adalah bagian fisik\nPerangkat lunak adalah program",
            'poin_pendukung' => 'Contoh perangkat keras: monitor',
        ])->assertSessionHas('success');
        $soal = Soal::where('pertanyaan', 'Jelaskan komputer.')->firstOrFail();
        $this->assertSame(['Perangkat keras adalah bagian fisik', 'Perangkat lunak adalah program'], $soal->poinWajibList());
        $this->assertSame(['Contoh perangkat keras: monitor'], $soal->poinPendukungList());
    }
}
