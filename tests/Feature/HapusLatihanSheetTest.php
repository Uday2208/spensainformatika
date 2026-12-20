<?php

namespace Tests\Feature;

use App\Models\Siswa;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * Fitur Latihan Sheet dihapus 20 Des 2026 atas perintah Wahyu:
 * menu guru/siswa dipertahankan, halaman kosong, tabel terkait dibuang.
 */
class HapusLatihanSheetTest extends TestCase
{
    use RefreshDatabase;

    public function test_menu_tetap_ada_halaman_kosong_dan_tabel_hilang(): void
    {
        $this->withoutVite();
        $this->artisan('db:seed');

        foreach (['latihan_sheet_pengaturans', 'latihan_sheet_soal_kelas', 'latihan_sheet_kelompok_kelas', 'latihan_sheet_progres', 'latihan_sheet_soal_gurus'] as $tabel) {
            $this->assertFalse(Schema::hasTable($tabel), $tabel);
        }

        $guru = User::where('role', 'guru')->firstOrFail();
        $htmlGuru = $this->actingAs($guru)->get('/app/latihan-sheet-guru')->assertOk()->getContent();
        $this->assertStringContainsString('Latihan Sheet', $htmlGuru);
        $this->assertStringNotContainsString('Buat Soal', $htmlGuru);

        $siswa = Siswa::firstOrFail()->user;
        $htmlSiswa = $this->actingAs($siswa)->get('/app/latihan-sheet')->assertOk()->getContent();
        $this->assertStringContainsString('Latihan Sheet', $htmlSiswa);
        $this->assertStringNotContainsString('Mulai Latihan', $htmlSiswa);
        // Menu bawah siswa tetap memuat Latihan.
        $this->assertStringContainsString('/app/latihan-sheet', $htmlSiswa);
    }
}
