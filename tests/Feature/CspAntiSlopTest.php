<?php

namespace Tests\Feature;

use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use Tests\TestCase;

/**
 * Gerbang CSP anti-slop: tidak ada handler inline (onclick/onsubmit/...),
 * tidak ada script inline yang dieksekusi di Blade (data server lewat
 * script application/json), dan ekspresi Alpine hanya path titik agar
 * build CSP (@alpinejs/csp) jalan dengan script-src 'self' enforcing
 * tanpa 'unsafe-inline'/'unsafe-eval'.
 */
class CspAntiSlopTest extends TestCase
{
    public function test_csp_enforcing_ketat_terpasang(): void
    {
        $respons = $this->get('/login')->assertOk();
        $csp = $respons->headers->get('Content-Security-Policy');
        $this->assertNotNull($csp);
        $this->assertMatchesRegularExpression("/script-src 'self'(;|$)/", $csp);
        $this->assertMatchesRegularExpression("/style-src 'self'(;|$)/", $csp);
        $this->assertStringNotContainsString('unsafe-inline', $csp);
        $this->assertStringNotContainsString('unsafe-eval', $csp);
    }

    public function test_ekspresi_alpine_hanya_path_titik(): void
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
            preg_match_all('/(@[\w.\-]+|x-[\w.\-:]+|:[a-zA-Z][\w\-]*)\s*=\s*"([^"]*)"/s', $isi, $cocok, PREG_SET_ORDER);
            foreach ($cocok as $m) {
                [$penuh, $nama, $expr] = $m;
                $expr = trim($expr);
                if (str_starts_with($nama, 'x-transition') || $nama === 'x-cloak') {
                    continue;
                }
                if ($nama === 'x-for') {
                    if (! preg_match('/^\w+ in [\w.]+$/', $expr)) {
                        $pelanggaran[] = $file->getFilename().": x-for \"$expr\"";
                    }

                    continue;
                }
                if (! preg_match('/^[A-Za-z_$][\w$]*(\.[A-Za-z_$][\w$]*)*$/', $expr)) {
                    $pelanggaran[] = $file->getFilename().": $nama=\"$expr\"";
                }
            }
        }
        $this->assertSame([], $pelanggaran);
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
            if (preg_match('/<script(?![^>]*(application\/json|src=))[^>]*>\s*\S/', $isi)) {
                $pelanggaran[] = $file->getFilename().': script inline';
            }
            // style-src 'self': tanpa blok <style> dan atribut style=
            // (komentar Blade dibuang dulu agar penunjuk tidak kena).
            $tanpaKomentar = preg_replace('/\{\{--.*?--\}\}/s', '', $isi);
            if (preg_match('/<style[\s>]/', $tanpaKomentar)) {
                $pelanggaran[] = $file->getFilename().': blok style inline';
            }
            if (preg_match('/\s:?style\s*=\s*"/', $tanpaKomentar)) {
                $pelanggaran[] = $file->getFilename().': atribut style inline';
            }
        }
        $this->assertSame([], $pelanggaran);
    }
}
