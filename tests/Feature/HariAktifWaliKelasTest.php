<?php

namespace Tests\Feature;

use App\Models\Absensi;
use App\Models\PeriodeAkademik;
use App\Models\Siswa;
use App\Models\User;
use App\Models\WaliKelas;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Logika hari aktif belajar (keputusan Wahyu 18 Des 2026): hari yang ada
 * input presensi wali adalah hari aktif; hari tanpa input dianggap libur,
 * tidak ditampilkan di rekap dan tidak dihitung. Fitur input hari libur
 * admin sudah dihapus, tanpa peringatan belum-input.
 */
class HariAktifWaliKelasTest extends TestCase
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
        WaliKelas::updateOrCreate(
            ['kelas_id' => $this->siswa->kelas_id, 'periode_id' => PeriodeAkademik::aktifId()],
            ['guru_id' => $this->guru->id, 'is_aktif' => true]
        );
    }

    public function test_rekap_wali_hanya_menampilkan_hari_yang_ada_input_presensi(): void
    {
        // Satu hari aktif di bulan berjalan; hari lain tanpa input = libur.
        $tanggalAktif = now()->startOfMonth()->format('Y-m-d');
        Absensi::create([
            'siswa_id' => $this->siswa->id, 'tanggal' => $tanggalAktif,
            'status' => 'hadir', 'sumber' => Absensi::SUMBER_WALI,
            'kelas_id' => $this->siswa->kelas_id, 'guru_id' => $this->guru->id,
            'periode_id' => PeriodeAkademik::aktifId(),
        ]);

        $respons = $this->actingAs($this->guru)
            ->get('/app/wali-kelas?bulan='.now()->format('Y-m'))
            ->assertOk();
        $perHari = $respons->viewData('perHari');
        $this->assertCount(1, $perHari);
        $this->assertSame($tanggalAktif, $perHari[0]['tanggal']);
        $respons->assertDontSee('Belum ada presensi');
    }

    public function test_fitur_input_hari_libur_sudah_dihapus(): void
    {
        $this->actingAs($this->admin)->get('/app/admin/data-kelas')
            ->assertOk()
            ->assertDontSee('Hari Libur Sekolah')
            ->assertDontSee('Tambah Libur');
        $this->actingAs($this->admin)
            ->post('/app/admin/hari-libur', ['tanggal' => now()->format('Y-m-d')])
            ->assertNotFound();
    }

    public function test_export_pdf_memuat_kolom_total_dispen(): void
    {
        // Siswa dispen satu hari aktif: kolom total D harus tampil agar
        // H+S+I+D+A sama dengan total hari aktif.
        Absensi::create([
            'siswa_id' => $this->siswa->id, 'tanggal' => now()->startOfMonth()->format('Y-m-d'),
            'status' => 'dispen', 'sumber' => Absensi::SUMBER_WALI,
            'kelas_id' => $this->siswa->kelas_id, 'guru_id' => $this->guru->id,
            'periode_id' => PeriodeAkademik::aktifId(),
        ]);
        $pdf = $this->actingAs($this->guru)->get('/app/wali-kelas/export')
            ->assertOk()->getContent();
        $this->assertStringStartsWith('%PDF', $pdf);
        // Stream halaman terkompresi FlateDecode: bongkar dulu sebelum cek teks.
        $isi = '';
        if (preg_match_all('/stream\n(.*?)\nendstream/s', $pdf, $m)) {
            foreach ($m[1] as $stream) {
                $bongkar = @gzuncompress($stream);
                if ($bongkar !== false) {
                    $isi .= $bongkar;
                }
            }
        }
        foreach (['(H)', '(S)', '(I)', '(D)', '(A)', '(REKAP BULAN INI)', '(JUMLAH KELAS)', '(Wali Kelas,)'] as $teks) {
            $this->assertStringContainsString($teks, $isi);
        }
    }

    public function test_laporan_presensi_khusus_wali_kelas(): void
    {
        // Satu hari aktif sumber wali (dispen) + satu baris mapel yang
        // tidak boleh ikut terhitung di laporan wali.
        $tgl = now()->startOfMonth()->format('Y-m-d');
        Absensi::create([
            'siswa_id' => $this->siswa->id, 'tanggal' => $tgl,
            'status' => 'dispen', 'sumber' => Absensi::SUMBER_WALI,
            'kelas_id' => $this->siswa->kelas_id, 'guru_id' => $this->guru->id,
            'periode_id' => PeriodeAkademik::aktifId(),
        ]);
        Absensi::create([
            'siswa_id' => $this->siswa->id, 'tanggal' => $tgl,
            'status' => 'alpha', 'sumber' => Absensi::SUMBER_MAPEL,
            'kelas_id' => $this->siswa->kelas_id, 'guru_id' => $this->guru->id,
            'periode_id' => PeriodeAkademik::aktifId(),
        ]);

        $respons = $this->actingAs($this->guru)->get('/app/wali-kelas/laporan')
            ->assertOk()->assertSee('Laporan Presensi');
        $stats = $respons->viewData('stats');
        $this->assertSame(1, $stats['total_hari_aktif']);
        $this->assertSame(1, $stats['total_dispen']);
        $this->assertSame(0, $stats['total_alpha']);

        // Export PDF format presensi: kolom total H S I D A + Wali Kelas.
        $pdf = $this->actingAs($this->guru)->get('/app/wali-kelas/laporan/export')
            ->assertOk()->getContent();
        $this->assertStringStartsWith('%PDF', $pdf);
        $isi = '';
        if (preg_match_all('/stream\n(.*?)\nendstream/s', $pdf, $m)) {
            foreach ($m[1] as $stream) {
                $bongkar = @gzuncompress($stream);
                if ($bongkar !== false) {
                    $isi .= $bongkar;
                }
            }
        }
        foreach (['(H)', '(S)', '(I)', '(D)', '(A)', '(Wali Kelas,)'] as $teks) {
            $this->assertStringContainsString($teks, $isi);
        }

        // Export CSV rekap per siswa.
        $csv = $this->actingAs($this->guru)->get('/app/wali-kelas/laporan/export-csv')
            ->assertOk()->streamedContent();
        $this->assertStringContainsString('Dispen (D)', $csv);
        $this->assertStringContainsString('Total Hari Aktif', $csv);

        // Guru mapel bukan wali: menu tidak tampil, akses langsung 403.
        $bukanWali = User::create(['name' => 'Guru Mapel Uji', 'username' => 'guru-mapel-uji',
            'password' => bcrypt('rahasia-uji'), 'role' => 'guru']);
        $this->actingAs($bukanWali)->get('/app/wali-kelas/laporan')->assertForbidden();
        $this->actingAs($bukanWali)->get('/app/wali-kelas/laporan/export')->assertForbidden();
        $this->actingAs($bukanWali)->get('/app/wali-kelas/laporan/export-csv')->assertForbidden();
    }
}
