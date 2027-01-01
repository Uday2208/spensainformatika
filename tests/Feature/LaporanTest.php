<?php

namespace Tests\Feature;

use App\Models\Absensi;
use App\Models\HasilUjian;
use App\Models\JurnalMengajar;
use App\Models\Nilai;
use App\Models\PeriodeAkademik;
use App\Models\Siswa;
use App\Models\Ujian;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class LaporanTest extends TestCase
{
    use RefreshDatabase;

    private User $guru;

    private User $admin;

    private Siswa $siswa;

    private PeriodeAkademik $periode;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('db:seed');
        $this->guru = User::where('username', 'guru')->firstOrFail();
        $this->admin = User::create([
            'name' => 'Administrator', 'username' => 'admin-uji',
            'password' => Hash::make('password'), 'role' => 'admin',
        ]);
        $this->siswa = Siswa::firstOrFail();
        $this->guru->kelasMengajar()->syncWithoutDetaching([$this->siswa->kelas_id]);
        $this->periode = PeriodeAkademik::aktif();
    }

    private function csv($response): string
    {
        return $response->streamedContent();
    }

    public function test_menu_laporan_guru(): void
    {
        $this->actingAs($this->guru)->get('/app/dashboard-guru')
            ->assertOk()->assertSee('Rekap Nilai')->assertSee('Hasil & Koreksi Ujian', false)
            ->assertDontSee('Keaktifan');
        $this->actingAs($this->admin)->get('/app/dashboard-admin')
            ->assertOk()->assertDontSee('/app/admin/laporan');
    }

    public function test_rekap_nilai_filter_bulan_cetak_dan_export_komponen(): void
    {
        Nilai::create([
            'siswa_id' => $this->siswa->id, 'bab' => 'Bab 1', 'periode_id' => $this->periode->id,
            'tugas' => 80, 'quiz' => 70, 'proyek' => 90, 'ulangan' => 60, 'nilai_akhir' => 75.5,
        ]);
        $kelasId = $this->siswa->kelas_id;
        $bulanIni = now()->format('Y-m');
        $bulanLalu = now()->subMonths(2)->format('Y-m');

        $this->actingAs($this->guru)->get("/app/rekap-nilai?kelas_id={$kelasId}&bulan={$bulanIni}")
            ->assertOk()->assertSee('75,5')->assertSee('NISN')->assertDontSee('Nomer');
        $this->actingAs($this->guru)->get("/app/rekap-nilai?kelas_id={$kelasId}&bulan={$bulanLalu}")
            ->assertOk()->assertDontSee('75,5');
        $this->actingAs($this->guru)->get("/app/rekap-nilai?kelas_id={$kelasId}&cetak=1")
            ->assertOk()->assertSee('Rekap Nilai Akhir')->assertSee('Guru Mata Pelajaran Informatika');

        $res = $this->actingAs($this->guru)->get("/app/nilai/export?kelas_id={$kelasId}&bulan={$bulanIni}");
        $res->assertOk();
        $this->assertStringContainsString(str_replace('/', '-', $this->periode->tahun_ajaran), $res->headers->get('Content-Disposition'));
        $csv = $this->csv($res);
        foreach (['NISN', 'Periode', 'KKM', 'Bab 1 - Tugas', 'Bab 1 - Ulangan', 'Bab 1 - Nilai Akhir', '75,50'] as $teks) {
            $this->assertStringContainsString($teks, $csv);
        }
    }

    public function test_presensi_pdf_popup_jurnal_filter_rentang_dan_detail(): void
    {
        Absensi::create(['siswa_id' => $this->siswa->id, 'tanggal' => '2026-12-10', 'status' => 'hadir', 'periode_id' => $this->periode->id]);
        Absensi::create(['siswa_id' => $this->siswa->id, 'tanggal' => '2026-11-10', 'status' => 'alpha', 'periode_id' => $this->periode->id]);
        JurnalMengajar::create([
            'kelas_id' => $this->siswa->kelas_id, 'guru_id' => $this->guru->id, 'periode_id' => $this->periode->id,
            'tanggal' => '2026-12-10', 'pertemuan' => '1', 'materi' => 'Materi Desember',
        ]);
        $kelasId = $this->siswa->kelas_id;

        // Rekap presensi: tanpa filter bulan/rentang, detail berupa popup.
        $this->actingAs($this->guru)->get("/app/rekap-absensi?kelas_id={$kelasId}")
            ->assertOk()->assertSee('popupDetailPresensi')->assertDontSee('name="bulan"', false)
            ->assertDontSee('name="tanggal_mulai"', false)->assertDontSee('name="tanggal_selesai"', false);
        // Export presensi kini PDF landscape berkop.
        $pdf = $this->actingAs($this->guru)->get("/app/rekap-absensi/export?kelas_id={$kelasId}")->assertOk();
        $this->assertStringContainsString('application/pdf', $pdf->headers->get('Content-Type'));
        $this->assertStringStartsWith('%PDF', $pdf->getContent());
        $this->assertStringContainsString('841.89 595.28', $pdf->getContent());

        $this->actingAs($this->guru)
            ->get("/app/rekap-jurnal?kelas_id={$kelasId}&tanggal_mulai=2026-12-01&tanggal_selesai=2026-12-31&cetak=1")
            ->assertOk()->assertSee('Materi Desember')->assertSee('Rekap Jurnal Mengajar');
        $this->actingAs($this->guru)
            ->get("/app/rekap-jurnal?kelas_id={$kelasId}&bulan=2026-11")
            ->assertOk()->assertDontSee('Materi Desember');

        $detail = $this->csv($this->actingAs($this->guru)
            ->get("/app/rekap-absensi/siswa/{$this->siswa->id}/export")->assertOk());
        $this->assertStringContainsString('10 Desember 2026', $detail);
        $this->assertStringContainsString('10 November 2026', $detail);
    }

    public function test_export_hasil_ujian_termasuk_belum_mengerjakan(): void
    {
        $ujian = Ujian::create([
            'judul' => 'Ulangan Bab 1', 'bab' => 'Bab 1', 'guru_id' => $this->guru->id,
            'periode_id' => $this->periode->id, 'status' => 'selesai', 'durasi' => 60,
        ]);
        $ujian->kelasList()->attach($this->siswa->kelas_id);
        HasilUjian::create([
            'ujian_id' => $ujian->id, 'siswa_id' => $this->siswa->id,
            'nilai_pg' => 80, 'nilai_essay' => 70, 'nilai_akhir' => 76.5, 'status' => 'dinilai',
        ]);
        $user2 = User::create(['name' => 'Siswa Kedua', 'username' => 'siswa2', 'password' => Hash::make('password'), 'role' => 'siswa']);
        Siswa::create(['user_id' => $user2->id, 'kelas_id' => $this->siswa->kelas_id, 'nisn' => '2002']);

        $csv = $this->csv($this->actingAs($this->guru)
            ->get("/app/hasil-ujian/{$ujian->id}/export?kelas_id={$this->siswa->kelas_id}")->assertOk());
        foreach (['NISN', 'Nilai PG', '76,50', 'Siswa Kedua', 'BELUM MENGERJAKAN'] as $teks) {
            $this->assertStringContainsString($teks, $csv);
        }
    }

    public function test_export_siswa_pdf(): void
    {
        $this->actingAs($this->admin)
            ->get("/app/admin/export-siswa?kelas_id={$this->siswa->kelas_id}")
            ->assertOk()->assertHeader('Content-Type', 'application/pdf');
    }
}
