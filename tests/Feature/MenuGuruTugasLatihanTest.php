<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Sidebar guru (keputusan Wahyu 18 Des 2026): seksi Penugasan menjadi
 * Tugas & Latihan, Latihan Sheet pindah ke dropdown Tugas Siswa.
 */
class MenuGuruTugasLatihanTest extends TestCase
{
    use RefreshDatabase;

    public function test_sidebar_guru_tugas_dan_latihan(): void
    {
        $this->withoutVite();
        $this->artisan('db:seed');
        $guru = User::where('role', 'guru')->firstOrFail();

        $html = $this->actingAs($guru)->get('/app/dashboard-guru')->assertOk()->getContent();

        $this->assertStringContainsString('Tugas &amp; Latihan', $html);
        $this->assertStringNotContainsString('>Penugasan</p>', $html);
        // Latihan Sheet guru hanya satu, di dalam dropdown Tugas Siswa.
        $this->assertSame(1, substr_count($html, '/app/latihan-sheet-guru'));
        $posisiDropdown = strpos($html, 'Tugas Siswa');
        $posisiLatihan = strpos($html, '/app/latihan-sheet-guru');
        $this->assertNotFalse($posisiDropdown);
        $this->assertGreaterThan($posisiDropdown, $posisiLatihan);
    }
}
