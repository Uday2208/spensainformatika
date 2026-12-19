<?php

namespace Tests\Feature;

use App\Models\LatihanSheetProgres;
use App\Models\LatihanSheetSoalGuru;
use App\Models\LatihanSheetSoalKelas;
use App\Models\Siswa;
use App\Models\User;
use App\Support\LatihanSheetRumus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Audit keamanan tahap 3 (18 Des 2026): butir 7 XSS popup presensi,
 * 8+28 Latihan tolak referensi sel target + fungsi wajib membungkus
 * sel data, 9 batas rentang rumus, 10 hapus penyesuaian bawaan tidak
 * menghapus progres siswa.
 */
class AuditTahap3Test extends TestCase
{
    use RefreshDatabase;

    private User $guru;
    private User $userSiswa;
    private Siswa $siswa;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->artisan('db:seed');
        $this->guru = User::where('role', 'guru')->firstOrFail();
        $this->siswa = Siswa::firstOrFail();
        $this->userSiswa = $this->siswa->user;
        $this->guru->kelasMengajar()->syncWithoutDetaching([$this->siswa->kelas_id]);
        foreach (array_keys(\App\Support\LatihanSheetSoal::kelompok()) as $slug) {
            $this->actingAs($this->guru)->post('/app/latihan-sheet-guru/kelompok', [
                'kelas_id' => $this->siswa->kelas_id, 'kelompok' => $slug, 'aktif' => 1,
            ])->assertRedirect();
        }
    }

    public function test_popup_presensi_nama_siswa_sebagai_teks_bukan_innerhtml(): void
    {
        // Implementasi popup kini satu di resources/js/halaman.js
        // (tahap 22); ketiga view hanya membawa config JSON.
        $js = file_get_contents(resource_path('js/halaman.js'));
        $this->assertStringNotContainsString("popupIsiPresensi').innerHTML", $js);
        $this->assertStringContainsString('textContent = d.nama', $js);
        foreach (['wali-kelas', 'laporan-presensi-wali', 'rekap-absensi'] as $view) {
            $isi = file_get_contents(resource_path("views/guru/{$view}.blade.php"));
            $this->assertStringContainsString('detail-presensi-config', $isi, $view);
        }
    }

    public function test_rumus_referensi_target_dan_fungsi_manual_ditolak(): void
    {
        // Unit penilai rumus.
        $this->assertTrue(LatihanSheetRumus::mereferensikan('=SUM(B6:B6)', ['B6']));
        $this->assertTrue(LatihanSheetRumus::mereferensikan('=SUM(B2:B6)', ['B6']));
        $this->assertTrue(LatihanSheetRumus::mereferensikan('=$B$6', ['B6']));
        $this->assertFalse(LatihanSheetRumus::mereferensikan('=SUM(B2:B5)', ['B6']));
        $this->assertFalse(LatihanSheetRumus::mereferensikan('=SUM(B2:B5)+B60', ['B6']));
        $this->assertFalse(LatihanSheetRumus::fungsiMembungkusSelData('=SUM(5000,7000,6000,8000)', 'SUM', ['B2', 'B3', 'B4', 'B5']));
        $this->assertTrue(LatihanSheetRumus::fungsiMembungkusSelData('=SUM(B2:B5)', 'SUM', ['B2', 'B3', 'B4', 'B5']));
        $this->assertFalse(LatihanSheetRumus::fungsiMembungkusSelData('=SUM(26000)+B2-B2', 'SUM', ['B2', 'B3']));
        $this->assertFalse(LatihanSheetRumus::fungsiMembungkusSelData('=IF(82>=75,"Tuntas","Belum")', 'IF', ['B2', 'B3']));
        $this->assertTrue(LatihanSheetRumus::fungsiMembungkusSelData('=IF(B2>=75,"Tuntas","Belum")', 'IF', ['B2', 'B3']));

        // Soal lama: target sum-uang-jajan di B6, data B2:B5.
        foreach (['=SUM(B6:B6)', '=SUM(B2:B6)', '=SUM(5000,7000,6000,8000)'] as $rumus) {
            $this->actingAs($this->userSiswa)->postJson('/app/latihan-sheet/sum-uang-jajan/cek', [
                'rumus' => $rumus,
            ])->assertOk()->assertJson(['benar' => false]);
        }
        $this->assertFalse((bool) LatihanSheetProgres::where('siswa_id', $this->siswa->id)
            ->where('soal_kode', 'sum-uang-jajan')->value('selesai'));
        // Rumus sungguhan tetap lolos.
        $this->actingAs($this->userSiswa)->postJson('/app/latihan-sheet/sum-uang-jajan/cek', [
            'rumus' => '=SUM(B2:B5)',
        ])->assertOk()->assertJson(['benar' => true]);
    }

    public function test_soal_tabel_referensi_sel_target_sendiri_ditolak(): void
    {
        $this->actingAs($this->guru)->post('/app/latihan-sheet-guru/soal-baru', [
            'kelompok' => 'Latihan SUM', 'judul' => 'Jumlah Uji Tahap3',
            'cerita' => 'Nilai dua mapel.', 'tugas' => 'Jumlahkan dengan SUM.',
            'mode_tabel' => 1,
            'kolom_judul' => ['Nama', 'MTK', 'Inggris', 'Jumlah'],
            'kolom_jenis' => ['data', 'data', 'data', 'hitung'],
            'kolom_fungsi' => ['', '', '', 'SUM'],
            'kolom_rumus' => ['', '', '', '=SUM(B2:C2)'],
            'sel_data' => [['Ani', '75', '65', ''], ['Budi', '90', '80', '']],
            'petunjuk' => 'Pakai SUM.', 'pembahasan' => '=SUM(B2:C2).', 'aksi' => 'terbit',
        ])->assertRedirect()->assertSessionHas('success');
        $soal = LatihanSheetSoalGuru::where('judul', 'Jumlah Uji Tahap3')->firstOrFail();
        $this->actingAs($this->guru)->post('/app/latihan-sheet-guru/soal-kelas', [
            'soal_kode' => $soal->kode(), 'kelas_ids' => [$this->siswa->kelas_id],
        ])->assertRedirect();

        // Referensi sel target sendiri, target lain, dan angka manual: salah.
        foreach ([
            ['D2' => '=SUM(D2:D2)', 'D3' => '=SUM(D3:D3)'],
            ['D2' => '=SUM(B2:D2)', 'D3' => '=SUM(B3:D3)'],
            ['D2' => '=SUM(75,65)', 'D3' => '=SUM(90,80)'],
        ] as $rumusSel) {
            $this->actingAs($this->userSiswa)->postJson('/app/latihan-sheet/' . $soal->kode() . '/cek', [
                'rumus_sel' => $rumusSel,
            ])->assertOk()->assertJson(['benar' => false])
                ->assertJsonPath('hasil_sel.D2.benar', false)
                ->assertJsonPath('hasil_sel.D3.benar', false);
        }
        $this->actingAs($this->userSiswa)->postJson('/app/latihan-sheet/' . $soal->kode() . '/cek', [
            'rumus_sel' => ['D2' => '=SUM(B2:C2)', 'D3' => '=SUM(B3:C3)'],
        ])->assertOk()->assertJson(['benar' => true]);
    }

    public function test_rentang_rumus_raksasa_ditolak_cepat(): void
    {
        $peta = ['B2' => 5000, 'B3' => 7000, 'B4' => 6000, 'B5' => 8000];
        $mulai = microtime(true);
        $this->assertNull(LatihanSheetRumus::nilai('=SUM(B2:B9999999)', $peta));
        $this->assertNull(LatihanSheetRumus::nilai('=SUM(A1:ZZZZ999999)', $peta));
        $this->assertNull(LatihanSheetRumus::nilai('=COUNTIF(B2:B9999999,">0")', $peta));
        $this->assertLessThan(2.0, microtime(true) - $mulai);
        // Rentang normal dan terbalik tetap jalan.
        $this->assertSame(26000.0, (float) LatihanSheetRumus::nilai('=SUM(B2:B5)', $peta));
        $this->assertSame(26000.0, (float) LatihanSheetRumus::nilai('=SUM(B5:B2)', $peta));
    }

    public function test_hapus_penyesuaian_bawaan_tidak_menghapus_progres(): void
    {
        // Siswa menyelesaikan soal bawaan, guru membuat penyesuaian.
        $this->actingAs($this->userSiswa)->postJson('/app/latihan-sheet/sum-uang-jajan/cek', [
            'rumus' => '=SUM(B2:B5)',
        ])->assertOk()->assertJson(['benar' => true]);
        LatihanSheetSoalKelas::updateOrCreate(
            ['kelas_id' => $this->siswa->kelas_id, 'soal_kode' => 'sum-uang-jajan'],
            ['aktif' => true]
        );
        $this->actingAs($this->guru)->post('/app/latihan-sheet-guru/soal-baru', [
            'bawaan_kode' => 'sum-uang-jajan', 'kelompok' => 'Latihan SUM',
            'judul' => 'Total Uang Jajan Versi Saya', 'cerita' => 'Rani mencatat uang jajan.',
            'tugas' => 'Gunakan SUM.', 'header_a' => 'Hari', 'header_b' => 'Jumlah',
            'data_keterangan' => ['Senin', 'Selasa'], 'data_nilai' => ['5000', '7000'],
            'jenis_jawaban' => 'angka', 'label_target' => 'Total', 'hasil' => '12000',
            'fungsi' => 'SUM', 'rumus_uji' => '=SUM(B2:B3)', 'aksi' => 'terbit',
        ])->assertRedirect()->assertSessionHas('success');
        $penyesuaian = LatihanSheetSoalGuru::where('bawaan_kode', 'sum-uang-jajan')->firstOrFail();

        // Hapus penyesuaian lewat jalur hapus soal guru: progres aman.
        $this->actingAs($this->guru)->delete('/app/latihan-sheet-guru/soal-baru/' . $penyesuaian->id)
            ->assertRedirect()->assertSessionHas('success');
        $this->assertNull(LatihanSheetSoalGuru::find($penyesuaian->id));
        $this->assertTrue((bool) LatihanSheetProgres::where('siswa_id', $this->siswa->id)
            ->where('soal_kode', 'sum-uang-jajan')->value('selesai'));
        $this->assertDatabaseHas('latihan_sheet_soal_kelas', [
            'kelas_id' => $this->siswa->kelas_id, 'soal_kode' => 'sum-uang-jajan',
        ]);
        // Soal bawaan asli kembali tampil untuk guru ini.
        $this->actingAs($this->guru)->get('/app/latihan-sheet-guru?kelompok=latihan-sum')
            ->assertOk()->assertSee('Total Uang Jajan Seminggu')
            ->assertSee('edit_bawaan=sum-uang-jajan', false);
    }
}
