<?php

namespace Tests\Feature;

use App\Models\HasilUjian;
use App\Models\PeriodeAkademik;
use App\Models\Siswa;
use App\Models\Soal;
use App\Models\Ujian;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EssayManualOtomatisTest extends TestCase
{
    use RefreshDatabase;

    private User $guru;

    private Siswa $siswa;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->artisan('db:seed');
        $this->guru = User::where('role', 'guru')->firstOrFail();
        $this->siswa = Siswa::with('user')->firstOrFail();
        $this->guru->kelasMengajar()->syncWithoutDetaching([$this->siswa->kelas_id]);
    }

    private function buatUjian(string $status = 'draft'): Ujian
    {
        $ujian = Ujian::create([
            'judul' => 'Ulangan Essay Mode', 'bab' => 'Bab 1',
            'guru_id' => $this->guru->id,
            'periode_id' => PeriodeAkademik::aktifId(),
            'status' => $status, 'durasi' => 60, 'token' => 'ABC123',
        ]);
        $ujian->kelasList()->attach($this->siswa->kelas_id);

        return $ujian;
    }

    public function test_guru_memilih_essay_manual_dan_otomatis_saat_membuat_soal(): void
    {
        $ujian = $this->buatUjian();

        $this->actingAs($this->guru)->post("/app/ujian/{$ujian->id}/soal", [
            'tipe' => 'essay', 'mode_essay' => 'manual',
            'pertanyaan' => 'Jelaskan di buku.', 'bobot' => 10,
        ])->assertSessionHas('success');
        $this->actingAs($this->guru)->post("/app/ujian/{$ujian->id}/soal", [
            'tipe' => 'essay', 'mode_essay' => 'otomatis',
            'pertanyaan' => 'Ketik jawabanmu.', 'bobot' => 10,
            'poin_wajib' => "Poin kunci satu\nPoin kunci dua",
        ])->assertSessionHas('success');

        $this->assertDatabaseHas('soals', ['pertanyaan' => 'Jelaskan di buku.', 'mode_essay' => 'manual']);
        $this->assertDatabaseHas('soals', ['pertanyaan' => 'Ketik jawabanmu.', 'mode_essay' => 'otomatis']);
        $this->assertSame(1, $ujian->soalEssayManual()->count());
        $this->assertSame(1, $ujian->soalEssayOtomatis()->count());
    }

    public function test_essay_manual_tanpa_textbox_tidak_disimpan_dan_tidak_menahan_nilai(): void
    {
        $ujian = $this->buatUjian('aktif');
        Soal::create([
            'ujian_id' => $ujian->id, 'tipe' => 'pg', 'pertanyaan' => 'PG?',
            'opsi_a' => 'A', 'opsi_b' => 'B', 'opsi_c' => 'C', 'opsi_d' => 'D',
            'jawaban_benar' => 'a', 'bobot' => 10, 'urutan' => 1,
        ]);
        $manual = Soal::create([
            'ujian_id' => $ujian->id, 'tipe' => 'essay', 'mode_essay' => 'manual',
            'pertanyaan' => 'Tulis di buku.', 'bobot' => 10, 'urutan' => 2,
        ]);
        HasilUjian::create([
            'ujian_id' => $ujian->id, 'siswa_id' => $this->siswa->id,
            'status' => 'mengerjakan', 'started_at' => now(),
        ]);

        $this->actingAs($this->siswa->user)->get("/app/ujian-siswa/{$ujian->id}/kerjakan")
            ->assertOk()
            ->assertSee('Kerjakan soal ini di buku siswa')
            ->assertDontSee('Ketik jawaban uraian Anda di sini');

        $pg = $ujian->soals()->where('tipe', 'pg')->first();
        $this->actingAs($this->siswa->user)->post("/app/ujian-siswa/{$ujian->id}/submit", [
            'jawaban' => [$pg->id => 'a', $manual->id => 'jawaban yang tidak boleh tersimpan'],
        ]);

        $this->assertDatabaseMissing('jawaban_siswas', ['soal_id' => $manual->id]);
        $hasil = HasilUjian::where('ujian_id', $ujian->id)->first();
        $this->assertSame('selesai', $hasil->status);
        // Nilai akhir langsung dari PG; essay manual tidak menunggu koreksi.
        $this->assertEquals(100, (float) $hasil->nilai_akhir);
    }

    public function test_koreksi_essay_tidak_aktif_bila_semua_manual_dan_finalisasi_jalan(): void
    {
        $ujian = $this->buatUjian('selesai');
        Soal::create([
            'ujian_id' => $ujian->id, 'tipe' => 'essay', 'mode_essay' => 'manual',
            'pertanyaan' => 'Tulis di buku.', 'bobot' => 10, 'urutan' => 1,
        ]);
        HasilUjian::create([
            'ujian_id' => $ujian->id, 'siswa_id' => $this->siswa->id,
            'nilai_pg' => 80, 'nilai_akhir' => 80, 'status' => 'selesai',
        ]);

        $this->actingAs($this->guru)->get("/app/ujian/{$ujian->id}/koreksi")
            ->assertOk()
            ->assertSee('Essay Dikerjakan Manual di Buku Siswa');

        $this->actingAs($this->guru)->post("/app/ujian/{$ujian->id}/koreksi", [
            'nilai_essay' => [$this->siswa->id => 90],
        ])->assertSessionHasErrors();

        $this->actingAs($this->guru)->post("/app/ujian/{$ujian->id}/finalisasi")
            ->assertSessionHas('success');
        $this->assertSame('dinilai', HasilUjian::where('ujian_id', $ujian->id)->first()->status);
    }
}
