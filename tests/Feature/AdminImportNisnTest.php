<?php

namespace Tests\Feature;

use App\Models\Kelas;
use App\Models\Siswa;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminImportNisnTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private Kelas $kelas;
    private User $siswaUser;
    private Siswa $siswa;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::create([
            'name' => 'Administrator', 'username' => 'admin-nisn',
            'password' => Hash::make('password'), 'role' => 'admin',
        ]);
        $this->kelas = Kelas::create(['nama_kelas' => 'VII A', 'tingkat' => 'VII']);
        $this->siswaUser = User::create([
            'name' => 'Contoh Siswa', 'username' => '12345',
            'password' => Hash::make('12345'), 'role' => 'siswa',
        ]);
        $this->siswa = Siswa::create([
            'user_id' => $this->siswaUser->id,
            'kelas_id' => $this->kelas->id,
            'nis' => '12345',
        ]);
    }

    private function csv(string $isi): UploadedFile
    {
        return UploadedFile::fake()->createWithContent('nisn.csv', $isi);
    }

    public function test_pratinjau_tidak_mengubah_username(): void
    {
        $this->actingAs($this->admin)
            ->post('/app/admin/import-nisn', [
                'file' => $this->csv("nisn;nama;nis;kelas\n0123456789;Contoh Siswa;12345;VII-A\n"),
                'mode' => 'pratinjau',
            ])
            ->assertSessionHas('success')
            ->assertSessionHas('nisn_report');

        $this->assertSame('12345', $this->siswaUser->fresh()->username);
    }

    public function test_terapkan_hanya_mengubah_username(): void
    {
        $passwordLama = $this->siswaUser->password;

        $this->actingAs($this->admin)
            ->post('/app/admin/import-nisn', [
                'file' => $this->csv("nisn,nama\n0123456789,contoh siswa\n"),
                'mode' => 'terapkan',
            ])
            ->assertSessionHas('success');

        $user = $this->siswaUser->fresh();
        $this->assertSame('0123456789', $user->username);
        $this->assertSame($passwordLama, $user->password);
        $this->assertSame('Contoh Siswa', $user->name);
        $this->assertSame('12345', $this->siswa->fresh()->nis);
        $this->assertSame($this->kelas->id, $this->siswa->fresh()->kelas_id);
    }

    public function test_satu_baris_gagal_membatalkan_seluruh_import(): void
    {
        $lain = User::create([
            'name' => 'Siswa Lain', 'username' => '67890',
            'password' => Hash::make('67890'), 'role' => 'siswa',
        ]);
        Siswa::create(['user_id' => $lain->id, 'kelas_id' => $this->kelas->id, 'nis' => '67890']);

        $this->actingAs($this->admin)
            ->post('/app/admin/import-nisn', [
                'file' => $this->csv("nisn;nama\n0123456789;Contoh Siswa\n9876543210;Nama Tidak Ada\n"),
                'mode' => 'terapkan',
            ])
            ->assertSessionHasErrors('nisn');

        $this->assertSame('12345', $this->siswaUser->fresh()->username);
        $this->assertSame('67890', $lain->fresh()->username);
    }

    public function test_nisn_sudah_dipakai_akun_lain_ditolak(): void
    {
        User::create([
            'name' => 'Guru Contoh', 'username' => '0123456789',
            'password' => Hash::make('password'), 'role' => 'guru',
        ]);

        $this->actingAs($this->admin)
            ->post('/app/admin/import-nisn', [
                'file' => $this->csv("nisn;nis\n0123456789;12345\n"),
                'mode' => 'terapkan',
            ])
            ->assertSessionHasErrors('nisn');

        $this->assertSame('12345', $this->siswaUser->fresh()->username);
    }

    public function test_bukan_admin_tidak_bisa_import_nisn(): void
    {
        $this->actingAs($this->siswaUser)
            ->post('/app/admin/import-nisn', [
                'file' => $this->csv("nisn;nama\n0123456789;Contoh Siswa\n"),
                'mode' => 'terapkan',
            ])
            ->assertForbidden();

        $this->assertSame('12345', $this->siswaUser->fresh()->username);
    }
}
