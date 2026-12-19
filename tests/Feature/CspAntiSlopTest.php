<?php

namespace Tests\Feature;

use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use Tests\TestCase;

/**
 * Gerbang CSP anti-slop tahap 21-22: tidak ada handler inline
 * (onclick/onsubmit/...) dan tidak ada script inline yang dieksekusi
 * di Blade; data server lewat script application/json.
 */
class CspAntiSlopTest extends TestCase
{
    public function test_csp_report_only_ketat_terpasang(): void
    {
        $respons = $this->get('/login')->assertOk();
        $reportOnly = $respons->headers->get('Content-Security-Policy-Report-Only');
        $this->assertNotNull($reportOnly);
        $this->assertStringContainsString("script-src 'self'", $reportOnly);
        $this->assertStringNotContainsString('unsafe-eval', $reportOnly);
        $this->assertStringNotContainsString("script-src 'self' 'unsafe-inline'", $reportOnly);
    }

    public function test_tidak_ada_handler_dan_script_inline_di_blade(): void
    {
        $pelanggaran = [];
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator(resource_path('views'))
        );
        foreach ($iterator as $file) {
            if (! $file->isFile() || ! str_ends_with($file->getFilename(), '.blade.php')) {
                continue;
            }
            $isi = file_get_contents($file->getPathname());
            if (preg_match('/\son(click|change|submit|input|error|load|keydown|keyup)="/', $isi)) {
                $pelanggaran[] = $file->getFilename().': handler inline';
            }
            if (preg_match('/<script(?![^>]*application\/json)[^>]*>\s*\S/', $isi)) {
                $pelanggaran[] = $file->getFilename().': script inline';
            }
        }
        $this->assertSame([], $pelanggaran);
    }
}
