<?php

namespace Tests\Feature;

use App\Models\Bab;
use App\Models\HasilUjian;
use App\Models\NilaiFormatif;
use App\Models\NilaiSumatifAkhir;
use App\Models\NilaiSumatifLingkup;
use App\Models\PeriodeAkademik;
use App\Models\Siswa;
use App\Models\TujuanPembelajaran;
use App\Models\Ujian;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Daftar Nilai Formatif TP + Sumatif LM + SAS (keputusan Wahyu
 * 18 Des 2026). Hanya modul nilai; nilai siswa tetap tersembunyi.
 */
class DaftarNilaiFormatifTest extends TestCase
{
    use RefreshDatabase;

    private User $guru;
    private Siswa $siswa;
    private Bab $bab;
    private ?int $periodeId;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->artisan('db:seed');
        $this->guru = User::where('role', 'guru')->firstOrFail();
        $this->siswa = Siswa::firstOrFail();
        $this->guru->kelasMengajar()->syncWithoutDetaching([$this->siswa->kelas_id]);
        $this->periodeId = PeriodeAkademik::aktifId();
        $this->bab = Bab::create(['nama' => 'Lingkup Materi Uji', 'periode_id' => $this->periodeId, 'guru_id' => $this->guru->id]);
    }

    public function test_guru_buat_tp_input_formatif_sumatif_sas_dan_export(): void
    {
        $this->actingAs($this->guru)->post('/app/daftar-nilai/tp', [
            'bab_id' => $this->bab->id,
            'nama' => 'Memahami konsep dasar',
            'periode_id' => $this->periodeId,
            'kelas_id' => $this->siswa->kelas_id,
        ])->assertRedirect()->assertSessionHas('success');
        $tp = TujuanPembelajaran::firstOrFail();
        $this->assertSame(1, (int) $tp->urutan);

        $this->actingAs($this->guru)->post('/app/daftar-nilai', [
            'kelas_id' => $this->siswa->kelas_id,
            'periode_id' => $this->periodeId,
            'formatif' => [$this->siswa->id => [$tp->id => 88]],
            'sumatif' => [$this->siswa->id => [$this->bab->id => 90]],
            'sas' => [$this->siswa->id => 92],
        ])->assertRedirect()->assertSessionHas('success');

        $this->assertSame(88.0, (float) NilaiFormatif::firstOrFail()->nilai);
        $this->assertSame('manual', NilaiSumatifLingkup::firstOrFail()->sumber);
        $this->assertSame(92.0, (float) NilaiSumatifAkhir::firstOrFail()->nilai);

        $this->actingAs($this->guru)
            ->get('/app/daftar-nilai?kelas_id=' . $this->siswa->kelas_id . '&periode_id=' . $this->periodeId)
            ->assertOk()->assertSee('FORMATIF')->assertSee('SUMATIF LINGKUP MATERI')
            ->assertSee('SUMATIF AKHIR SEMESTER')->assertSee('TP1');

        $export = $this->actingAs($this->guru)
            ->get('/app/daftar-nilai/export?kelas_id=' . $this->siswa->kelas_id . '&periode_id=' . $this->periodeId);
        $export->assertOk();
        $this->assertStringStartsWith('%PDF', $export->getContent());
    }

    public function test_validasi_0_100_dan_guru_luar_ampuan_ditolak(): void
    {
        $tp = TujuanPembelajaran::create([
            'bab_id' => $this->bab->id, 'periode_id' => $this->periodeId,
            'guru_id' => $this->guru->id, 'nama' => 'TP uji', 'urutan' => 1,
        ]);

        $this->actingAs($this->guru)->post('/app/daftar-nilai', [
            'kelas_id' => $this->siswa->kelas_id,
            'periode_id' => $this->periodeId,
            'formatif' => [$this->siswa->id => [$tp->id => 150]],
        ])->assertSessionHasErrors('nilai');
        $this->assertDatabaseCount('nilai_formatifs', 0);

        // Guru lain tanpa kelas ampuan ini: halaman & simpan ditolak 403.
        $guruLain = User::create([
            'name' => 'Guru Lain', 'username' => 'guru-lain-uji',
            'email' => 'guru-lain-uji@example.test', 'password' => bcrypt('rahasia-uji'),
            'role' => 'guru',
        ]);
        $this->actingAs($guruLain)
            ->get('/app/daftar-nilai?kelas_id=' . $this->siswa->kelas_id)
            ->assertForbidden();
        $this->actingAs($guruLain)->post('/app/daftar-nilai', [
            'kelas_id' => $this->siswa->kelas_id,
            'periode_id' => $this->periodeId,
            'sas' => [$this->siswa->id => 80],
        ])->assertForbidden();
        $this->assertDatabaseCount('nilai_sumatif_akhirs', 0);
    }

    public function test_finalisasi_ujian_masuk_sumatif_lingkup_materi(): void
    {
        $ujian = Ujian::create([
            'judul' => 'Ulangan Lingkup Uji',
            'bab' => $this->bab->nama,
            'bab_id' => $this->bab->id,
            'guru_id' => $this->guru->id,
            'periode_id' => $this->periodeId,
            'tanggal' => now()->format('Y-m-d'),
            'durasi' => 45,
            'status' => 'selesai',
            'token' => 'UJI123',
        ]);
        HasilUjian::create([
            'siswa_id' => $this->siswa->id,
            'ujian_id' => $ujian->id,
            'nilai_pg' => 85,
            'nilai_akhir' => 85,
            'status' => 'selesai',
        ]);

        $this->actingAs($this->guru)
            ->post('/app/ujian/' . $ujian->id . '/finalisasi')
            ->assertRedirect()->assertSessionHas('success');

        $sumatif = NilaiSumatifLingkup::firstOrFail();
        $this->assertSame(85.0, (float) $sumatif->nilai);
        $this->assertSame('ujian', $sumatif->sumber);
        $this->assertSame((int) $this->bab->id, (int) $sumatif->bab_id);
    }

    public function test_lingkup_manual_per_periode_dan_lama_tidak_tampil_di_genap(): void
    {
        $ganjil = PeriodeAkademik::create(['tahun_ajaran' => '2026/2027', 'semester' => 'Ganjil', 'is_aktif' => false]);
        $lama = Bab::create(['nama' => 'Lingkup Ganjil Lama', 'periode_id' => $ganjil->id]);

        $this->actingAs($this->guru)
            ->get('/app/daftar-nilai?kelas_id=' . $this->siswa->kelas_id . '&periode_id=' . $this->periodeId)
            ->assertOk()->assertDontSee('Lingkup Ganjil Lama');
        $this->assertDatabaseHas('babs', ['id' => $lama->id]);

        $this->actingAs($this->guru)->post('/app/daftar-nilai/lingkup', [
            'nama' => 'Lingkup Genap Baru', 'periode_id' => $this->periodeId,
            'kelas_id' => $this->siswa->kelas_id,
        ])->assertRedirect()->assertSessionHas('success');
        $baru = Bab::where('nama', 'Lingkup Genap Baru')->firstOrFail();

        $this->actingAs($this->guru)->put('/app/daftar-nilai/lingkup/' . $baru->id, [
            'nama' => 'Lingkup Genap Diedit', 'kelas_id' => $this->siswa->kelas_id,
        ])->assertRedirect()->assertSessionHas('success');
        $this->assertDatabaseHas('babs', ['id' => $baru->id, 'nama' => 'Lingkup Genap Diedit']);

        // TP pada lingkup periode lain ditolak.
        $this->actingAs($this->guru)->post('/app/daftar-nilai/tp', [
            'bab_id' => $lama->id, 'nama' => 'TP salah periode',
            'periode_id' => $this->periodeId, 'kelas_id' => $this->siswa->kelas_id,
        ])->assertForbidden();

        $this->actingAs($this->guru)->delete('/app/daftar-nilai/lingkup/' . $baru->id, [
            'kelas_id' => $this->siswa->kelas_id,
        ])->assertRedirect()->assertSessionHas('success');
        $this->assertDatabaseMissing('babs', ['id' => $baru->id]);
    }
}
