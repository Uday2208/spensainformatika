<?php

namespace Tests\Feature;

use App\Support\ExportPdfPresensi;
use Tests\TestCase;

class LaporanPresensiWaliBulananTest extends TestCase
{
    public function test_satu_lembar_per_bulan_32_siswa_rekapan_dan_tanda_tangan_wali(): void
    {
        $bulan = [];
        foreach ([['Desember 2026', '2026-12', 20], ['Januari 2027', '2027-01', 22]] as [$label, $ym, $n]) {
            $tanggal = [];
            for ($d = 1; $d <= $n; $d++) {
                $tanggal[] = sprintf('%s-%02d', $ym, $d);
            }
            $bulan[] = ['label' => $label, 'tanggal' => $tanggal];
        }
        $rows = [];
        for ($i = 1; $i <= 32; $i++) {
            $status = [];
            foreach ($bulan as $b) {
                foreach ($b['tanggal'] as $t) {
                    $status[$t] = 'H';
                }
            }
            $rows[] = ['no' => $i, 'nisn' => '01351987'.$i, 'nama' => "Siswa $i",
                'status' => $status, 'total' => ['H' => 42, 'S' => 0, 'I' => 0, 'D' => 0, 'A' => 0]];
        }

        $pdf = ExportPdfPresensi::buatPresensiWaliBulanan('Rekap Presensi Kelas VII K', $rows, $bulan, 'Wahyu Heryanto, S.Kom.');

        $this->assertStringStartsWith('%PDF', $pdf);
        // 2 lembar bulan + 1 lembar rekapan terakhir.
        $this->assertSame(3, substr_count($pdf, '/Type /Page '));
        // Tanpa data bulan tetap satu lembar rekapan + tanda tangan.
        $kosong = ExportPdfPresensi::buatPresensiWaliBulanan('Rekap Presensi Kelas VII K', $rows, [], 'Wahyu Heryanto, S.Kom.');
        $this->assertSame(1, substr_count($kosong, '/Type /Page '));

        $controller = file_get_contents(app_path('Http/Controllers/WaliKelasController.php'));
        // Dua endpoint wali, masing-masing Unduh PDF + Unduh Excel format sama.
        $this->assertSame(2, substr_count($controller, 'ExportPdfPresensi::buatPresensiWaliBulanan'));
        $this->assertSame(2, substr_count($controller, 'ExportExcelPresensi::buatPresensiWaliBulanan'));
    }
}
