<?php

namespace Tests\Feature;

use App\Support\ExportPdfPresensi;
use Tests\TestCase;

class LaporanPresensiSemuaKelasTest extends TestCase
{
    public function test_satu_lembar_per_kelas_tanda_tangan_guru_mapel(): void
    {
        $kelasList = [];
        foreach (['VII A', 'VII B', 'VII K'] as $namaKelas) {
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
            $kelasList[] = ['nama_kelas' => $namaKelas, 'rows' => $rows, 'bulan' => $bulan];
        }

        $pdf = ExportPdfPresensi::buatPresensiSemuaKelas($kelasList, 'Wahyu Heryanto, S.Kom.');
        // Stream halaman terkompresi FlateDecode; buka untuk memeriksa isi.
        preg_match_all('/stream\n(.*?)\nendstream/s', $pdf, $m);
        $isi = '';
        foreach ($m[1] as $z) {
            $isi .= @gzuncompress($z) ?: '';
        }

        $this->assertStringStartsWith('%PDF', $pdf);
        // Tiga kelas = tiga lembar, masing-masing satu kelas penuh.
        $this->assertSame(3, substr_count($pdf, '/Type /Page '));
        foreach (['REKAP PRESENSI KELAS VII A', 'REKAP PRESENSI KELAS VII B', 'REKAP PRESENSI KELAS VII K'] as $judul) {
            $this->assertStringContainsString($judul, $isi);
        }
        // Tanda tangan guru mata pelajaran di tiap lembar.
        $this->assertSame(3, substr_count($isi, 'Guru Mata Pelajaran'));
        $this->assertSame(3, substr_count($isi, 'Wahyu Heryanto, S.Kom.'));
        // Judul 11pt, bukan 13pt seperti format lama.
        $this->assertStringContainsString('/F2 11 Tf', $isi);
        $this->assertStringNotContainsString('REKAP PRESENSI KELAS SEMUA', $isi);

        // Tanpa kelas tetap satu lembar.
        $kosong = ExportPdfPresensi::buatPresensiSemuaKelas([], 'Wahyu Heryanto, S.Kom.');
        $this->assertSame(1, substr_count($kosong, '/Type /Page '));

        $controller = file_get_contents(app_path('Http/Controllers/Concerns/GuruRekapAbsensi.php'));
        $this->assertStringContainsString('buatPresensiSemuaKelas', $controller);
        $this->assertStringContainsString("groupBy('kelas_id')", $controller);
    }
}
