<?php

namespace Tests\Feature;

use App\Models\Absensi;
use App\Models\AuditLog;
use App\Models\Kelas;
use App\Models\PeriodeAkademik;
use App\Models\Siswa;
use App\Models\User;
use App\Models\WaliKelas;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuditTahap2Test extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $guru;

    private Siswa $siswa;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->artisan('db:seed');
        $this->admin = User::firstOrCreate(['username' => 'admin-uji'], ['name' => 'Admin Uji', 'password' => bcrypt('rahasia-uji'), 'role' => 'admin']);
        $this->guru = User::where('role', 'guru')->firstOrFail();
        $this->siswa = Siswa::firstOrFail();
        $this->guru->kelasMengajar()->syncWithoutDetaching([$this->siswa->kelas_id]);
    }

    public function test_presensi_wali_dan_mapel_tidak_saling_menimpa(): void
    {
        WaliKelas::updateOrCreate(
            ['kelas_id' => $this->siswa->kelas_id, 'periode_id' => PeriodeAkademik::aktifId()],
            ['guru_id' => $this->guru->id, 'is_aktif' => true]
        );
        $tanggal = now()->format('Y-m-d');

        // Hadir di sekolah (wali), alpha di jam Informatika (mapel).
        $this->actingAs($this->guru)->post('/app/wali-kelas/presensi', [
            'tanggal' => $tanggal,
            'absensi' => [$this->siswa->id => 'hadir'],
        ])->assertSessionHas('success');
        $this->actingAs($this->guru)->post('/app/absensi', [
            'tanggal' => $tanggal,
            'absensi' => [$this->siswa->id => 'alpha'],
        ])->assertSessionHas('success');

        $this->assertDatabaseHas('absensis', [
            'siswa_id' => $this->siswa->id, 'tanggal' => $tanggal,
            'sumber' => 'wali', 'status' => 'hadir',
            'kelas_id' => $this->siswa->kelas_id, 'guru_id' => $this->guru->id,
        ]);
        $this->assertDatabaseHas('absensis', [
            'siswa_id' => $this->siswa->id, 'tanggal' => $tanggal,
            'sumber' => 'mapel', 'status' => 'alpha',
        ]);
        // Kehadiran utama siswa hanya menghitung satu baris (wali).
        $this->assertSame(1, Absensi::utamaUntukSiswa()
            ->where('siswa_id', $this->siswa->id)->where('tanggal', $tanggal)->count());
    }

    public function test_arsip_siswa_tidak_menghapus_data_dan_bisa_dipulihkan(): void
    {
        Absensi::create([
            'siswa_id' => $this->siswa->id, 'tanggal' => now()->format('Y-m-d'),
            'status' => 'hadir', 'sumber' => 'mapel',
        ]);

        $this->actingAs($this->admin)
            ->delete("/app/admin/data-siswa/{$this->siswa->id}")
            ->assertSessionHas('success');

        $this->assertNull(Siswa::find($this->siswa->id));
        $this->assertNotNull(Siswa::onlyTrashed()->find($this->siswa->id));
        $this->assertDatabaseHas('absensis', ['siswa_id' => $this->siswa->id]);
        $this->assertDatabaseHas('audit_logs', ['aksi' => 'arsip_siswa', 'objek_id' => $this->siswa->id]);

        $this->actingAs($this->admin)
            ->post("/app/admin/data-siswa/{$this->siswa->id}/pulihkan")
            ->assertSessionHas('success');
        $this->assertNotNull(Siswa::find($this->siswa->id));
        $this->assertDatabaseHas('audit_logs', ['aksi' => 'pulihkan_siswa']);
    }

    public function test_kelas_berisi_siswa_tidak_bisa_diarsipkan(): void
    {
        $kelas = Kelas::findOrFail($this->siswa->kelas_id);
        $this->actingAs($this->admin)
            ->delete("/app/admin/data-kelas/{$kelas->id}")
            ->assertSessionHasErrors('kelas');
        $this->assertNotNull(Kelas::find($kelas->id));
        $this->assertNotNull(Siswa::find($this->siswa->id));
    }

    public function test_arsip_guru_dan_audit_reset_password(): void
    {
        $this->actingAs($this->admin)
            ->post("/app/admin/data-guru/{$this->guru->id}/reset-password")
            ->assertSessionHas('success');
        $this->assertDatabaseHas('audit_logs', ['aksi' => 'reset_password_guru', 'objek_id' => $this->guru->id]);

        $this->actingAs($this->admin)
            ->delete("/app/admin/data-guru/{$this->guru->id}")
            ->assertSessionHas('success');
        $this->assertNull(User::find($this->guru->id));
        $this->assertNotNull(User::onlyTrashed()->find($this->guru->id));

        $this->actingAs($this->admin)
            ->post("/app/admin/data-guru/{$this->guru->id}/pulihkan")
            ->assertSessionHas('success');
        $this->assertNotNull(User::find($this->guru->id));
        $this->assertGreaterThanOrEqual(3, AuditLog::count());
    }
}
