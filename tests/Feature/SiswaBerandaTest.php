<?php

namespace Tests\Feature;

use App\Models\Artikel;
use App\Models\Nilai;
use App\Models\PeriodeAkademik;
use App\Models\Siswa;
use App\Models\Tugas;
use App\Models\Ujian;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SiswaBerandaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->artisan('db:seed');
    }

    public function test_beranda_hari_ini_siswa_tanpa_nilai(): void
    {
        $user = User::where('username', '0100120231')->firstOrFail();
        $siswa = Siswa::where('user_id', $user->id)->firstOrFail();

        $ujian = Ujian::create([
            'judul' => 'Ulangan Beranda Uji', 'bab' => 'Bab Uji',
            'tanggal' => now()->toDateString(), 'durasi' => 45, 'status' => 'aktif',
            'periode_id' => PeriodeAkademik::aktifId(),
        ]);
        $ujian->kelasList()->attach($siswa->kelas_id);
        Tugas::create([
            'guru_id' => User::where('username', 'guru')->firstOrFail()->id,
            'periode_id' => PeriodeAkademik::aktifId(),
            'judul' => 'Materi Beranda Uji', 'deskripsi' => 'Isi materi uji',
            'tipe_target' => 'kelas', 'kelas_id' => $siswa->kelas_id,
        ]);
        Artikel::create([
            'judul' => 'Pengumuman Beranda Uji', 'konten' => 'Isi pengumuman uji sekolah.',
        ]);
        Nilai::create([
            'siswa_id' => $siswa->id, 'bab' => 'Bab Rahasia',
            'harian' => 91, 'tugas' => 92, 'quiz' => 93, 'proyek' => 94,
            'ulangan' => 95, 'nilai_akhir' => 96.5,
        ]);

        $this->actingAs($user)->get('/app/dashboard-siswa')
            ->assertOk()
            ->assertSee('Halo, '.$user->name)
            ->assertSee('Ujian Hari Ini')->assertSee('Ulangan Beranda Uji')
            ->assertSee('Masuk Ujian')
            // Pengumuman Sekolah dihilangkan dari dashboard siswa (keputusan Wahyu 19 Des 2026).
            ->assertDontSee('Pengumuman Sekolah')->assertDontSee('Pengumuman Beranda Uji')
            ->assertSee('Materi Beranda Uji')
            ->assertSee('Kehadiran Bulan Ini')
            ->assertSee('Menu bawah siswa')->assertSee('sp-bottom-nav')
            ->assertDontSee('ui-avatars.com')
            ->assertSee('Beranda')->assertSee('Materi')->assertSee('Kehadiran')->assertSee('Profil')
            ->assertDontSee('Nilai Akhir')->assertDontSee('96.5')->assertDontSee('KKM');
    }

    public function test_menu_bawah_hanya_untuk_siswa(): void
    {
        $guru = User::where('username', 'guru')->firstOrFail();
        $this->actingAs($guru)->get('/app/dashboard-guru')
            ->assertOk()->assertDontSee('Menu bawah siswa')
            ->assertDontSee('sp-sidebar sp-sidebar-siswa')->assertDontSee('lg:hidden sp-hamburger-siswa');
    }

    public function test_sidebar_siswa_disembunyikan_di_hp_dan_kesan_di_profil(): void
    {
        $user = User::where('role', 'siswa')->firstOrFail();
        $this->actingAs($user)->get('/app/dashboard-siswa')
            ->assertOk()
            ->assertSee('sp-sidebar sp-sidebar-siswa')->assertSee('lg:hidden sp-hamburger-siswa')
            ->assertSee('lg:hidden sp-overlay-siswa')
            ->assertSee('sp-bottom-nav', false);
        // Aturan sembunyi sidebar siswa HP kini di bundel app.css.
        $this->assertStringContainsString(
            '.sp-sidebar-siswa, .sp-overlay-siswa, .sp-hamburger-siswa { display: none !important; }',
            file_get_contents(resource_path('css/app.css'))
        );
        $this->actingAs($user)->get('/app/profil-saya')
            ->assertOk()->assertSee('Kesan &amp; Masukan', false)
            ->assertSee('/app/kesan-masukan');
    }
}
