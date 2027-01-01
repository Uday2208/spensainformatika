<?php

namespace Tests\Feature;

use App\Models\Setting;
use App\Models\User;
use Database\Seeders\AdminSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/** Audit 18 Des 2026 Tahap 1+2, butir 1-6, 18, 19. */
class Tahap12KeamananKredensialTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $guru;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->artisan('db:seed');
        $this->admin = User::create(['name' => 'Admin Uji', 'username' => 'admin-uji', 'password' => Hash::make('rahasia-uji'), 'role' => 'admin']);
        $this->guru = User::where('role', 'guru')->firstOrFail();
        $this->guru->update(['password' => Hash::make('password-guru-lama')]);
    }

    public function test_reset_guru_acak_sekali_pakai_wajib_ganti_dan_session_ditendang(): void
    {
        DB::table('sessions')->insert([
            'id' => 'sesi-penyerang', 'user_id' => $this->guru->id,
            'ip_address' => '203.0.113.9', 'user_agent' => 'uji',
            'payload' => 'x', 'last_activity' => time(),
        ]);
        $this->guru->forceFill(['remember_token' => 'token-lama'])->saveQuietly();

        $res = $this->actingAs($this->admin)->post("/app/admin/data-guru/{$this->guru->id}/reset-password");
        $res->assertSessionHas('success');
        $pesan = session('success');
        $this->assertStringNotContainsString('guru123', $pesan);
        $this->assertMatchesRegularExpression('/sekali pakai: ([A-Za-z0-9]{14})/', $pesan);
        preg_match('/sekali pakai: ([A-Za-z0-9]{14})/', $pesan, $m);
        $sekaliPakai = $m[1];

        $this->guru->refresh();
        $this->assertTrue(Hash::check($sekaliPakai, $this->guru->password));
        $this->assertTrue((bool) $this->guru->must_change_password);
        $this->assertNull($this->guru->remember_token);
        $this->assertDatabaseMissing('sessions', ['id' => 'sesi-penyerang']);
        $this->assertDatabaseHas('audit_logs', ['aksi' => 'reset_password_guru', 'objek_id' => $this->guru->id]);

        // Login dengan password sekali pakai -> dipaksa ganti password.
        $this->post('/logout');
        $this->post('/login', ['username' => $this->guru->username, 'password' => $sekaliPakai])
            ->assertRedirect(route('ganti-password'));
        $this->get('/app/dashboard-guru')->assertRedirect(route('ganti-password'));
        $this->get('/app/ganti-password')->assertOk()->assertSee('Ganti Kata Sandi');

        DB::table('sessions')->insert([
            'id' => 'sesi-perangkat-lain', 'user_id' => $this->guru->id,
            'ip_address' => '203.0.113.10', 'user_agent' => 'uji',
            'payload' => 'x', 'last_activity' => time(),
        ]);
        $this->post('/app/ganti-password', [
            'current_password' => $sekaliPakai,
            'password' => 'password-baru-guru',
            'password_confirmation' => 'password-baru-guru',
        ])->assertRedirect('/app/dashboard-guru');
        $this->guru->refresh();
        $this->assertFalse((bool) $this->guru->must_change_password);
        $this->assertTrue(Hash::check('password-baru-guru', $this->guru->password));
        $this->assertDatabaseMissing('sessions', ['id' => 'sesi-perangkat-lain']);
        $this->assertDatabaseHas('audit_logs', ['aksi' => 'ganti_password_sendiri', 'objek_id' => $this->guru->id]);
    }

    public function test_admin_bisa_ganti_password_sendiri_dan_siswa_ditolak(): void
    {
        $this->actingAs($this->admin)->get('/app/ganti-password')->assertOk();
        $this->actingAs($this->admin)->post('/app/ganti-password', [
            'current_password' => 'salah',
            'password' => 'password-baru-admin',
            'password_confirmation' => 'password-baru-admin',
        ])->assertSessionHasErrors('current_password');
        $this->actingAs($this->admin)->post('/app/ganti-password', [
            'current_password' => 'rahasia-uji',
            'password' => 'password-baru-admin',
            'password_confirmation' => 'password-baru-admin',
        ])->assertRedirect('/app/dashboard-admin');
        $this->assertTrue(Hash::check('password-baru-admin', $this->admin->fresh()->password));

        $siswa = User::where('role', 'siswa')->firstOrFail();
        $this->actingAs($siswa)->get('/app/ganti-password')->assertForbidden();
    }

    public function test_setting_publik_whitelist_dan_api_key_satu_sumber_tercatat_audit(): void
    {
        Setting::updateOrCreate(['key' => 'app_name'], ['value' => 'SPENSA Uji']);
        Setting::updateOrCreate(['key' => 'gemini_api_key'], ['value' => Crypt::encryptString('kunci-rahasia-uji')]);
        Setting::updateOrCreate(['key' => 'kkm_nilai'], ['value' => '75']);
        Setting::lupakanCachePublik();

        $publik = Setting::publik();
        $this->assertSame(['app_name' => 'SPENSA Uji'], $publik);
        $this->get('/')->assertOk()->assertDontSee('kunci-rahasia-uji');

        // Ubah key: cache dibersihkan + audit, tanpa mencatat nilainya.
        Cache::put(Setting::KUNCI_CACHE_PUBLIK, ['app_name' => 'Lama'], 3600);
        $this->actingAs($this->admin)->post('/app/admin/setting-ai', ['gemini_api_key' => 'kunci-baru-uji'])
            ->assertSessionHas('success');
        $this->assertFalse(Cache::has(Setting::KUNCI_CACHE_PUBLIK));
        $this->assertSame('kunci-baru-uji', Crypt::decryptString(Setting::where('key', 'gemini_api_key')->value('value')));
        $this->assertDatabaseHas('audit_logs', ['aksi' => 'ubah_api_key_gemini']);
        $this->assertDatabaseMissing('audit_logs', ['keterangan' => 'kunci-baru-uji']);

        // Environment bukan sumber key lagi.
        $this->assertNull(config('services.ai.gemini.api_key'));
        $provider = file_get_contents(app_path('Services/Ai/Providers/GeminiProvider.php'));
        $this->assertStringNotContainsString("config('services.ai.gemini.api_key'", $provider);
    }

    public function test_seeder_ditolak_di_produksi_dan_tidak_ada_kredensial_tetap(): void
    {
        foreach (['database/seeders/AdminSeeder.php', 'database/seeders/DatabaseSeeder.php'] as $f) {
            $isi = file_get_contents(base_path($f));
            $this->assertStringNotContainsString('admin123', $isi);
            $this->assertStringNotContainsString("bcrypt('password')", $isi);
            $this->assertStringContainsString("environment(['local', 'testing'])", $isi);
        }
        $this->app->detectEnvironment(fn () => 'production');
        try {
            $this->expectException(\RuntimeException::class);
            (new AdminSeeder)->run();
        } finally {
            $this->app->detectEnvironment(fn () => 'testing');
        }
    }

    public function test_trust_proxies_hanya_vercel_peer_langsung(): void
    {
        $bootstrap = file_get_contents(base_path('bootstrap/app.php'));
        $this->assertStringNotContainsString("trustProxies(at: '*')", $bootstrap);
        $this->assertStringContainsString("getenv('VERCEL')", $bootstrap);
        $this->assertStringContainsString("trustProxies(at: \$_SERVER['REMOTE_ADDR'])", $bootstrap);
    }

    public function test_app_key_siap_env_dan_dokumen_rotasi_ada(): void
    {
        $this->assertStringContainsString("env('APP_KEY')", file_get_contents(config_path('app.php')));
        $this->assertStringContainsString("env('APP_PREVIOUS_KEYS'", file_get_contents(config_path('app.php')));
        $dok = file_get_contents(base_path('docs/ROTASI-APP-KEY.md'));
        $this->assertStringContainsString('APP_PREVIOUS_KEYS', $dok);
        $this->assertStringContainsString('Jangan kirim nilai kunci', $dok);
        // Rotasi selesai: APP_KEY lama sudah dicabut dari vercel.json,
        // kunci hanya hidup di environment Vercel.
        $this->assertStringNotContainsString('"APP_KEY"', file_get_contents(base_path('vercel.json')));
    }

    public function test_backup_post_konfirmasi_terenkripsi_dan_bisa_dibuka(): void
    {
        $this->actingAs($this->admin)->get('/app/admin/backup-database')->assertStatus(405);
        $this->actingAs($this->admin)->post('/app/admin/backup-database', ['password' => 'salah'])
            ->assertSessionHasErrors('password');

        $unduh = $this->actingAs($this->admin)->post('/app/admin/backup-database', ['password' => 'rahasia-uji']);
        $unduh->assertOk()->assertDownload();
        $this->assertStringEndsWith('.json.gz.enc', $unduh->headers->get('Content-Disposition') ?? '');
        $path = $unduh->baseResponse->getFile()->getPathname();
        $mentah = file_get_contents($path);
        $this->assertStringNotContainsString('"tabel"', $mentah);
        $isi = gzdecode(base64_decode(Crypt::decryptString(trim($mentah))));
        $this->assertStringContainsString('"tabel"', $isi);
        $this->assertDatabaseHas('audit_logs', ['aksi' => 'unduh_backup_database']);

        // Perintah buka backup menghasilkan gzip yang sama isinya.
        $enc = tempnam(sys_get_temp_dir(), 'backup-uji-').'.json.gz.enc';
        file_put_contents($enc, $mentah);
        $this->artisan('backup:buka', ['file' => $enc])->assertSuccessful();
        $gz = preg_replace('/\.enc$/', '', $enc);
        $this->assertStringContainsString('"tabel"', gzdecode(file_get_contents($gz)));
        @unlink($enc);
        @unlink($gz);
    }
}
