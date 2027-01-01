<?php

namespace Tests\Feature;

use App\Models\Komentar;
use App\Models\Siswa;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Tests\TestCase;

class ModerasiBackupAksesibilitasTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Siswa $siswa;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->artisan('db:seed');
        $this->admin = User::firstOrCreate(['username' => 'admin-uji'], ['name' => 'Admin Uji', 'password' => bcrypt('rahasia-uji'), 'role' => 'admin']);
        $this->siswa = Siswa::firstOrFail();
    }

    public function test_komentar_menunggu_tidak_tampil_publik_sampai_disetujui(): void
    {
        $k = Komentar::create(['siswa_id' => $this->siswa->id, 'isi_komentar' => 'Komentar menunggu uji', 'is_anonim' => false, 'status' => 'menunggu']);
        $this->get('/')->assertOk()->assertDontSee('Komentar menunggu uji');
        $this->actingAs($this->admin)->post("/app/admin/komentar/{$k->id}/moderasi/disetujui")->assertSessionHas('success');
        $this->assertDatabaseHas('komentars', ['id' => $k->id, 'status' => 'disetujui']);
        $this->get('/')->assertOk()->assertSee('Komentar menunggu uji');
        $this->actingAs($this->admin)->post("/app/admin/komentar/{$k->id}/moderasi/ditolak");
        $this->get('/')->assertDontSee('Komentar menunggu uji');
    }

    public function test_backup_admin_dan_aksesibilitas_layout(): void
    {
        // Backup kini POST + konfirmasi password + terenkripsi.
        $this->actingAs($this->admin)->get('/app/admin/backup-database')->assertStatus(405);
        $this->actingAs($this->admin)->post('/app/admin/backup-database', ['password' => 'salah'])
            ->assertSessionHasErrors('password');
        $unduh = $this->actingAs($this->admin)->post('/app/admin/backup-database', ['password' => 'rahasia-uji']);
        $unduh->assertOk()->assertDownload();
        $path = $unduh->baseResponse->getFile()->getPathname();
        $mentah = file_get_contents($path);
        $this->assertStringNotContainsString('"tabel"', $mentah);
        $isi = gzdecode(base64_decode(Crypt::decryptString(trim($mentah))));
        $this->assertStringContainsString('"tabel"', $isi);
        $this->assertSame((string) filesize($path), $unduh->headers->get('Content-Length'));
        $this->actingAs($this->admin)->get('/app/admin/kelola-komentar')->assertOk()
            ->assertSee('aria-label="Buka menu"', false)
            ->assertSee('aria-controls="sidebar-utama"', false)
            ->assertSee('<title>Kelola Komentar', false);
        $this->artisan('backup:database')->assertSuccessful();
    }

    public function test_rate_limit_memakai_cache_database_di_vercel(): void
    {
        $this->assertStringContainsString('"CACHE_STORE": "database"', file_get_contents(base_path('vercel.json')));
    }
}
