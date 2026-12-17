<?php

namespace Tests\Feature;

use App\Services\Ai\AiGradingService;
use ReflectionMethod;
use Tests\TestCase;

class AuditPerbaikanTahap1Test extends TestCase
{
    public function test_poin_ai_yang_kurang_dihitung_tidak_bukan_skor_penuh(): void
    {
        $service = app(AiGradingService::class);
        $method = new ReflectionMethod($service, 'validateAiOutput');
        $method->setAccessible(true);

        // AI hanya mengembalikan 1 dari 5 poin wajib, status terpenuhi.
        // Skor harus 1/5 = 20% -> rubrik 5, bukan 20 (penuh).
        $hasil = $method->invoke($service, [
            'poin_wajib' => [['poin' => 'A', 'status' => 'terpenuhi']],
            'poin_pendukung' => [],
        ], 5, 0);

        $this->assertSame(5, $hasil['score']);
    }

    public function test_timezone_aplikasi_jakarta(): void
    {
        $this->assertSame('Asia/Jakarta', config('app.timezone'));
    }
}
