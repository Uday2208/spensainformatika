<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AdminPengaturanDashboardTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Satu alur berurutan karena DDL (drop tabel) di MySQL meng-commit
     * transaksi RefreshDatabase, sehingga antar-test tidak terisolasi.
     */
    public function test_pengaturan_aman_tanpa_tabel_periode_dan_dashboard_admin(): void
    {
        $admin = User::create([
            'name' => 'Administrator', 'username' => 'admin-uji',
            'password' => Hash::make('password'), 'role' => 'admin',
        ]);

        // Dashboard admin: kartu statistik tampil, grid 2 kolom di HP.
        $this->actingAs($admin)->get('/app/dashboard-admin')
            ->assertOk()
            ->assertSee('Total Guru')
            ->assertSee('Total Siswa')
            ->assertSee('grid-cols-2', false);

        // Simulasi produksi: kode baru ter-deploy, migrasi belum jalan.
        DB::statement('SET FOREIGN_KEY_CHECKS=0');
        Schema::dropIfExists('periode_akademiks');
        DB::statement('SET FOREIGN_KEY_CHECKS=1');
        DB::table('migrations')->where('migration', 'like', '%periode_akademik%')->delete();

        $this->actingAs($admin)->get('/app/admin/pengaturan')
            ->assertOk()
            ->assertSee('Database belum diperbarui')
            ->assertSee('Jalankan Pembaruan Database');

        // Simpan periode sebelum pembaruan: pesan ramah, bukan error 500.
        $this->actingAs($admin)->post('/app/admin/periode-akademik', [
            'tahun_ajaran' => '2026/2027', 'semester' => 'ganjil',
        ])->assertSessionHasErrors('pembaruan');

        // Tombol pembaruan menjalankan migrasi dan membuat tabelnya.
        $this->actingAs($admin)->post('/app/admin/pembaruan-database')
            ->assertSessionHas('success');
        $this->assertTrue(Schema::hasTable('periode_akademiks'));

        $this->actingAs($admin)->get('/app/admin/pengaturan')
            ->assertOk()->assertDontSee('Database belum diperbarui');
    }
}
