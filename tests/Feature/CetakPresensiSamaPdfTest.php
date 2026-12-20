<?php

namespace Tests\Feature;

use App\Models\Absensi;
use App\Models\PeriodeAkademik;
use App\Models\Siswa;
use App\Models\User;
use App\Models\WaliKelas;
use App\Support\ExportExcelPresensi;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Tombol Cetak Resmi presensi diganti Unduh Excel (keputusan Wahyu
 * 20 Des 2026); format Excel sama dengan Unduh PDF: kop sekolah,
 * judul, tabel tanggal + centang hadir, rekap H S I D A, tanda tangan.
 */
class CetakPresensiSamaPdfTest extends TestCase
{
    use RefreshDatabase;

    /** Isi semua lembar .xlsx sebagai teks XML gabungan. */
    private function isiXlsx(string $binary): string
    {
        $this->assertStringStartsWith('PK', $binary);
        $tmp = tempnam(sys_get_temp_dir(), 'xlsx-test-');
        file_put_contents($tmp, $binary);
        $zip = new \ZipArchive();
        $this->assertTrue($zip->open($tmp));
        $isi = '';
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $isi .= $zip->getFromIndex($i);
        }
        $zip->close();
        unlink($tmp);

        return $isi;
    }

    public function test_unduh_excel_presensi_kelas_dan_wali_format_sama_pdf(): void
    {
        $this->withoutVite();
        $this->artisan('db:seed');
        $guru = User::where('role', 'guru')->firstOrFail();
        $siswa = Siswa::firstOrFail();
        $guru->kelasMengajar()->syncWithoutDetaching([$siswa->kelas_id]);
        WaliKelas::updateOrCreate(
            ['kelas_id' => $siswa->kelas_id, 'periode_id' => PeriodeAkademik::aktifId()],
            ['guru_id' => $guru->id, 'is_aktif' => true]
        );
        foreach ([Absensi::SUMBER_MAPEL, Absensi::SUMBER_WALI] as $sumber) {
            Absensi::create([
                'siswa_id' => $siswa->id, 'tanggal' => now()->startOfMonth()->format('Y-m-d'),
                'status' => 'hadir', 'sumber' => $sumber,
                'kelas_id' => $siswa->kelas_id, 'guru_id' => $guru->id,
                'periode_id' => PeriodeAkademik::aktifId(),
            ]);
        }

        foreach ([
            "/app/rekap-absensi/export?kelas_id={$siswa->kelas_id}" => 'Guru Mata Pelajaran',
            '/app/wali-kelas/laporan/export' => 'Wali Kelas',
            '/app/wali-kelas/export' => 'Wali Kelas',
        ] as $url => $jabatan) {
            // Unduh PDF tetap seperti sebelumnya.
            $pdf = $this->actingAs($guru)->get($url)->assertOk();
            $this->assertStringContainsString('attachment', $pdf->headers->get('Content-Disposition'));
            $this->assertStringStartsWith('%PDF', $pdf->getContent());

            $excel = $this->actingAs($guru)->get($url . (str_contains($url, '?') ? '&' : '?') . 'format=excel')->assertOk();
            $this->assertStringContainsString('spreadsheetml.sheet', $excel->headers->get('Content-Type'));
            $this->assertStringContainsString('.xlsx', $excel->headers->get('Content-Disposition'));
            $isi = $this->isiXlsx($excel->getContent());
            // Format sama PDF: kop, judul, header tabel, centang, rekap, tanda tangan.
            foreach (['SMP NEGERI 1 SUMEDANG', 'REKAP PRESENSI KELAS', 'Nama Siswa', 'REKAP', '✓', $jabatan, $guru->name] as $teks) {
                $this->assertStringContainsString($teks, $isi, "Excel $url tidak memuat: $teks");
            }
        }

        // Tombol Cetak Resmi hilang, diganti Unduh Excel di tiga halaman presensi.
        foreach (["/app/rekap-absensi?kelas_id={$siswa->kelas_id}", '/app/wali-kelas/laporan', '/app/wali-kelas'] as $halaman) {
            $this->actingAs($guru)->get($halaman)->assertOk()
                ->assertSee('Unduh Excel')->assertSee('format=excel', false)
                ->assertDontSee('Cetak Resmi');
        }
    }

    public function test_excel_wali_satu_lembar_per_bulan_plus_rekapan_dan_kelas_satu_lembar_per_kelas(): void
    {
        $rows = [
            ['no' => 1, 'nisn' => '0012345678', 'nama' => 'Siswa Satu',
                'status' => ['2026-12-01' => 'H', '2026-12-02' => 'S', '2027-01-05' => 'H'],
                'total' => ['H' => 2, 'S' => 1, 'I' => 0, 'D' => 0, 'A' => 0]],
            ['no' => 2, 'nisn' => '0012345679', 'nama' => 'Siswa Dua',
                'status' => ['2026-12-01' => 'A', '2027-01-05' => 'H'],
                'total' => ['H' => 1, 'S' => 0, 'I' => 0, 'D' => 0, 'A' => 1]],
        ];
        $bulan = [
            ['label' => 'December 2026', 'tanggal' => ['2026-12-01', '2026-12-02']],
            ['label' => 'January 2027', 'tanggal' => ['2027-01-05']],
        ];

        $wali = $this->isiXlsx(ExportExcelPresensi::buatPresensiWaliBulanan('Rekap Presensi Kelas VII K', $rows, $bulan, 'Wahyu Heryanto'));
        // Lembar per bulan + rekapan, nama bulan Indonesia, jumlah kelas, tanda tangan wali.
        foreach (['Desember 2026', 'Januari 2027', 'Rekapan', 'REKAPAN JUMLAH TIAP BULAN', 'JUMLAH KELAS', 'Wali Kelas', 'Wahyu Heryanto', '0012345678'] as $teks) {
            $this->assertStringContainsString($teks, $wali, "Excel wali tidak memuat: $teks");
        }

        $kelas = $this->isiXlsx(ExportExcelPresensi::buatPresensiSemuaKelas([
            ['nama_kelas' => 'VII A', 'rows' => $rows, 'bulan' => $bulan],
            ['nama_kelas' => 'VII B', 'rows' => $rows, 'bulan' => $bulan],
        ], 'Wahyu Heryanto'));
        foreach (['VII A', 'VII B', 'BULAN', 'DESEMBER 2026', 'JANUARI 2027', 'Guru Mata Pelajaran'] as $teks) {
            $this->assertStringContainsString($teks, $kelas, "Excel kelas tidak memuat: $teks");
        }
    }
}
