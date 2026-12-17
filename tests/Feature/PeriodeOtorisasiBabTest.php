<?php

namespace Tests\Feature;

use App\Models\Bab;
use App\Models\Kelas;
use App\Models\PeriodeAkademik;
use App\Models\Siswa;
use App\Models\Ujian;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PeriodeOtorisasiBabTest extends TestCase
{
    use RefreshDatabase;

    private User $guru;
    private User $guruLain;
    private Siswa $siswa;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('db:seed');
        $this->guru = User::where('username', 'guru')->firstOrFail();
        $this->siswa = Siswa::firstOrFail();
        // Pastikan guru seed mengampu kelas siswa seed.
        $this->guru->kelasMengajar()->syncWithoutDetaching([$this->siswa->kelas_id]);
        $this->guruLain = User::create([
            'name' => 'Guru Lain', 'username' => 'guru-lain',
            'password' => Hash::make('password'), 'role' => 'guru',
        ]);
    }

    public function test_alias_dan_menu_keaktifan_hilang(): void
    {
        $this->actingAs($this->guru)->get('/app/input-pembelajaran?kelas_id=1')
            ->assertRedirect('/app/absensi?kelas_id=1');
        $this->actingAs($this->guru)->get('/app/input-presensi')->assertRedirect('/app/absensi');
        $this->actingAs($this->guru)->get('/app/penilaian-harian')->assertRedirect('/app/absensi');
        $this->actingAs($this->guru)->get('/app/rekap-keaktifan')->assertRedirect('/app/rekap-absensi');
        $this->actingAs($this->guru)->get('/app/dashboard-guru')
            ->assertOk()->assertDontSee('Nilai Keaktifan')->assertDontSee('Rekap Nilai Keaktifan');
    }

    public function test_periode_aktif_tertempel_presensi_dan_nilai(): void
    {
        $periode = PeriodeAkademik::aktif();
        $this->assertNotNull($periode);

        $this->actingAs($this->guru)->post('/app/absensi', [
            'tanggal' => '2026-12-17',
            'absensi' => [$this->siswa->id => 'hadir'],
        ])->assertSessionHas('success');
        $this->assertDatabaseHas('absensis', [
            'siswa_id' => $this->siswa->id, 'periode_id' => $periode->id,
        ]);

        $this->actingAs($this->guru)->post('/app/nilai', [
            'bab' => 'Bab Uji Periode',
            'p_tugas' => 100,
            'nilai' => [$this->siswa->id => ['tugas' => 90]],
        ])->assertSessionHas('success');
        $this->assertDatabaseHas('nilais', [
            'siswa_id' => $this->siswa->id, 'periode_id' => $periode->id,
            'bab_id' => Bab::cari('Bab Uji Periode')->id,
        ]);
    }

    public function test_guru_lain_tidak_bisa_ubah_data_kelas_ampuan(): void
    {
        $this->actingAs($this->guruLain)->post('/app/absensi', [
            'tanggal' => '2026-12-17',
            'absensi' => [$this->siswa->id => 'alpha'],
        ])->assertForbidden();

        $ujian = Ujian::create([
            'judul' => 'Ujian Milik Guru', 'bab' => 'Bab Uji',
            'bab_id' => Bab::resolve('Bab Uji')->id, 'guru_id' => $this->guru->id,
            'periode_id' => PeriodeAkademik::aktifId(), 'status' => 'draft', 'durasi' => 60,
        ]);
        $this->actingAs($this->guruLain)->get('/app/ujian/' . $ujian->id)->assertForbidden();
        $this->actingAs($this->guru)->get('/app/ujian/' . $ujian->id)->assertOk();
    }

    public function test_rata_ujian_bab_persis_dan_peringatan(): void
    {
        // Bab belum ada di master: peringatan, bukan rata-rata semua ujian.
        $this->actingAs($this->guru)
            ->getJson('/app/nilai/rata-ujian?bab=Bab%20Tidak%20Ada')
            ->assertOk()->assertJsonStructure(['_peringatan']);

        // Bab ada tapi belum ada hasil: peringatan juga.
        Bab::resolve('Bab Kosong');
        $this->actingAs($this->guru)
            ->getJson('/app/nilai/rata-ujian?bab=Bab%20Kosong')
            ->assertOk()->assertJsonStructure(['_peringatan']);
    }

    public function test_admin_atur_periode(): void
    {
        $admin = User::firstOrCreate(['username' => 'admin-uji'], ['name' => 'Admin Uji', 'password' => Hash::make('password'), 'role' => 'admin']);
        $this->actingAs($admin)->post('/app/admin/periode-akademik', [
            'tahun_ajaran' => '2027/2028', 'semester' => 'genap',
        ])->assertSessionHas('success');
        $this->assertSame('2027/2028', PeriodeAkademik::aktif()->tahun_ajaran);
        $this->assertSame('genap', PeriodeAkademik::aktif()->semester);
    }
}
