<?php

namespace Tests\Feature;

use Tests\TestCase;

/** Regresi audit menyeluruh 21 Des 2026 (P1/P2). */
class Audit21DesPerbaikanTest extends TestCase
{
    private function isi(string $path): string
    {
        return file_get_contents(base_path($path));
    }

    public function test_gambar_artikel_import_file_storage(): void
    {
        $this->assertStringContainsString(
            'use App\Services\FileStorageService;',
            $this->isi('app/Http/Controllers/AdminKontenController.php')
        );
    }

    public function test_bank_jurnal_ter_scope_guru_dan_dibatasi(): void
    {
        $isi = $this->isi('resources/views/guru/absensi.blade.php');
        $this->assertStringContainsString("JurnalMengajar::where('guru_id', auth()->id())", $isi);
        $this->assertStringContainsString('->limit(100)->get()', $isi);
    }

    public function test_rekap_presensi_agregasi_sql_dan_paginasi_query(): void
    {
        $isi = $this->isi('app/Http/Controllers/Concerns/GuruRekapAbsensi.php');
        $this->assertStringContainsString("selectRaw('status, COUNT(*) as total')", $isi);
        $this->assertStringContainsString('$query->paginate(35)', $isi);
        $this->assertStringNotContainsString('$allSiswas = $query->get();', $isi);
    }

    public function test_latihan_sheet_idor_dan_csv_aman(): void
    {
        $isi = $this->isi('app/Http/Controllers/LatihanSheetController.php');
        $this->assertStringContainsString('soalMilikGuru', $isi);
        $this->assertStringContainsString("preg_match('/^[=+\\-@\\t\\r]/'", $isi);
        $this->assertStringContainsString("whereHas('siswa', fn (\$q) => \$q->whereIn('kelas_id', \$kelasIds))", $isi);
    }

    public function test_session_siswa_ditendang_saat_reset_dan_ganti_password(): void
    {
        $this->assertStringContainsString(
            'SesiPengguna::tendangSemua($siswa->user);',
            $this->isi('app/Http/Controllers/Concerns/AdminSiswa.php')
        );
        $this->assertStringContainsString(
            'SesiPengguna::tendangSemua($user, $request->session()->getId())',
            $this->isi('app/Http/Controllers/SiswaController.php')
        );
    }

    public function test_cache_periode_pagination_dan_target_sentuh(): void
    {
        $this->assertStringContainsString("Cache::remember('periode_aktif', 300", $this->isi('app/Models/PeriodeAkademik.php'));
        $this->assertStringContainsString('->paginate(20)', $this->isi('app/Http/Controllers/SiswaController.php'));
        $this->assertStringContainsString('min-height:44px;min-width:44px', $this->isi('resources/css/app.css'));
    }
}
