<?php

namespace Tests\Feature;

use App\Models\AnakBermasalah;
use App\Models\PeriodeAkademik;
use App\Models\Siswa;
use App\Models\User;
use App\Models\WaliKelas;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Pemisahan menu Presensi Kelas + Laporan Presensi dan menu Anak
 * Bermasalah INPUT MANUAL khusus wali kelas (keputusan Wahyu 18 Des 2026;
 * bukan deteksi otomatis, guru mapel bukan wali ditolak 403).
 */
class AnakBermasalahMenuTest extends TestCase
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
        $this->siswa = Siswa::firstOrFail();
        $this->guru->kelasMengajar()->syncWithoutDetaching([$this->siswa->kelas_id]);
        WaliKelas::updateOrCreate(
            ['kelas_id' => $this->siswa->kelas_id, 'periode_id' => PeriodeAkademik::aktifId()],
            ['guru_id' => $this->guru->id, 'is_aktif' => true]
        );
    }

    public function test_menu_presensi_terpisah_dan_anak_bermasalah_tampil(): void
    {
        $this->actingAs($this->guru)->get('/app/absensi')
            ->assertOk()->assertSee('Presensi Kelas')->assertSee('Laporan Presensi')
            ->assertSee('Catatan Pendampingan Siswa')->assertDontSee('Rekap Presensi');
        $this->actingAs($this->guru)->get('/app/rekap-absensi')
            ->assertOk()->assertSee('Laporan Presensi');
        $this->actingAs($this->guru)->get('/app/anak-bermasalah')
            ->assertOk()->assertSee('Tambah Catatan')->assertSee('Diisi manual oleh wali kelas');
    }

    public function test_guru_tambah_edit_hapus_catatan_manual(): void
    {
        $this->actingAs($this->guru)->post('/app/anak-bermasalah', [
            'siswa_id' => $this->siswa->id,
            'tanggal' => now()->format('Y-m-d'),
            'masalah' => 'Sering terlambat dan tugas tidak dikumpulkan',
            'tindak_lanjut' => 'Sudah dibina',
            'status' => 'aktif',
        ])->assertRedirect('/app/anak-bermasalah')->assertSessionHas('success');

        $catatan = AnakBermasalah::firstOrFail();
        $this->assertSame('wali', $catatan->peran);
        $this->assertSame((int) $this->siswa->kelas_id, (int) $catatan->kelas_id);

        $this->actingAs($this->guru)->get('/app/anak-bermasalah')
            ->assertOk()->assertSee('Sering terlambat')->assertSee($this->siswa->user->name);

        $this->actingAs($this->guru)->put('/app/anak-bermasalah/' . $catatan->id, [
            'tanggal' => now()->format('Y-m-d'),
            'masalah' => 'Sudah membaik',
            'tindak_lanjut' => 'Pantau seminggu',
            'status' => 'selesai',
        ])->assertRedirect('/app/anak-bermasalah');
        $this->assertSame('selesai', $catatan->fresh()->status);

        $this->actingAs($this->guru)->delete('/app/anak-bermasalah/' . $catatan->id)
            ->assertRedirect('/app/anak-bermasalah');
        $this->assertDatabaseCount('anak_bermasalahs', 0);
    }

    public function test_wali_mencatat_kelas_walinya_dan_guru_lain_ditolak(): void
    {
        WaliKelas::updateOrCreate(
            ['kelas_id' => $this->siswa->kelas_id, 'periode_id' => PeriodeAkademik::aktifId()],
            ['guru_id' => $this->guru->id, 'is_aktif' => true]
        );
        $this->actingAs($this->guru)->post('/app/anak-bermasalah', [
            'siswa_id' => $this->siswa->id,
            'tanggal' => now()->format('Y-m-d'),
            'masalah' => 'Perlu dipanggil orang tua',
            'status' => 'aktif',
        ])->assertRedirect('/app/anak-bermasalah');
        $this->assertSame('wali', AnakBermasalah::firstOrFail()->peran);

        $guruLain = User::create([
            'name' => 'Guru Lain', 'username' => 'guru-lain-uji',
            'password' => bcrypt('rahasia-uji'), 'role' => 'guru',
        ]);
        $guruLain->kelasMengajar()->syncWithoutDetaching([$this->siswa->kelas_id]);
        // Guru mapel ampuan tetapi bukan wali: menu tidak tampil, akses 403.
        $this->actingAs($guruLain)->post('/app/anak-bermasalah', [
            'siswa_id' => $this->siswa->id,
            'tanggal' => now()->format('Y-m-d'),
            'masalah' => 'Catatan guru lain',
            'status' => 'aktif',
        ])->assertForbidden();
        $this->actingAs($guruLain)->get('/app/anak-bermasalah')->assertForbidden();
        $this->actingAs($guruLain)->get('/app/absensi')
            ->assertOk()->assertDontSee('Catatan Pendampingan Siswa');
        $catatan = AnakBermasalah::firstOrFail();
        $this->actingAs($guruLain)->put('/app/anak-bermasalah/' . $catatan->id, [
            'tanggal' => now()->format('Y-m-d'), 'masalah' => 'Diubah guru lain', 'status' => 'selesai',
        ])->assertForbidden();
        $this->actingAs($guruLain)->delete('/app/anak-bermasalah/' . $catatan->id)
            ->assertForbidden();
    }
}
