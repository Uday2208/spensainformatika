<?php

namespace App\Services\Ai;

use App\Models\JawabanSiswa;
use App\Models\AiKoreksiEssay;
use App\Services\Ai\Contracts\AiProviderInterface;
use App\Services\Ai\Providers\OpenAiProvider;
use App\Services\Ai\Providers\GeminiProvider;
use Illuminate\Support\Facades\Log;
use Exception;

class AiGradingService
{
    protected AiProviderInterface $provider;

    public const ALLOWED_SCORES = [0, 5, 10, 15, 20];
    public const MAX_RUBRIC_SCORE = 20;

    public const DEFAULT_RUBRIC = <<<RUBRIC
Skor 20: Jawaban sangat tepat, lengkap, relevan, analitis, dan memenuhi hampir seluruh indikator.
Skor 15: Jawaban benar dan relevan tetapi masih terdapat kekurangan.
Skor 10: Sebagian konsep benar tetapi masih terbatas atau terdapat beberapa kesalahan.
Skor 5: Jawaban sangat terbatas, kurang tepat, atau hanya menunjukkan sedikit pemahaman.
Skor 0: Tidak menjawab, tidak relevan, atau sepenuhnya salah.
RUBRIC;

    public const RUBRIK_POIN = <<<RUBRIC
Nilai tiap poin kunci berdasarkan MAKNA, bukan kata yang persis sama:
- "terpenuhi": makna poin ada di jawaban siswa, walau redaksi, sinonim, urutan, atau ejaannya berbeda dari kunci.
- "sebagian": makna poin disebut tetapi tidak lengkap, kabur, atau sebagian keliru.
- "tidak": makna poin tidak ada, atau hanya kata-katanya mirip kunci tanpa makna yang benar.
Skor akhir dihitung sistem dari status poin: poin wajib berbobot utama, poin pendukung hanya nilai tambah terbatas dan tidak bisa menggantikan poin wajib yang hilang. Jawaban benar dengan kalimat sendiri harus dinilai sama baiknya dengan jawaban yang meniru kata kunci.
RUBRIC;

    public function __construct(?AiProviderInterface $provider = null)
    {
        $this->provider = $provider ?? $this->resolveProvider();
    }

    /**
     * Resolve AI provider berdasarkan konfigurasi.
     */
    protected function resolveProvider(): AiProviderInterface
    {
        $providerName = config('services.ai.provider', 'gemini');

        return match ($providerName) {
            'gemini' => new GeminiProvider(),
            'openai' => new OpenAiProvider(),
            default => new OpenAiProvider(),
        };
    }

    /**
     * Mengecek apakah fitur AI grading aktif.
     */
    public function isEnabled(): bool
    {
        return (bool) config('services.ai.enabled', false);
    }

    /**
     * Menghitung persentase skala 100 secara deterministik dari skor rubrik skala 20.
     *
     * @param int $score Skor rubrik (0, 5, 10, 15, 20)
     * @param int $maxScore Skor maksimal rubrik (20)
     * @return float Nilai skala 100 (0, 25, 50, 75, 100)
     */
    public static function calculateScorePercentage(int $score, int $maxScore = self::MAX_RUBRIC_SCORE): float
    {
        if ($maxScore <= 0) {
            return 0.00;
        }

        return round(($score / $maxScore) * 100, 2);
    }

    /**
     * Memproses koreksi 1 jawaban essay siswa dengan AI.
     *
     * @param JawabanSiswa $jawabanSiswa
     * @param int|null $authUserId ID user guru yang memicu koreksi
     * @return AiKoreksiEssay
     * @throws Exception
     */
    public function gradeJawaban(JawabanSiswa $jawabanSiswa, ?int $authUserId = null): AiKoreksiEssay
    {
        if (!$this->isEnabled()) {
            throw new Exception('Fitur AI Koreksi Essay dinonaktifkan (AI_GRADING_ENABLED=false).');
        }

        // Validasi soal bertipe essay
        $soal = $jawabanSiswa->soal;
        if (!$soal || !$soal->isEssay()) {
            throw new Exception('Jawaban ini bukan merupakan soal bertipe essay/uraian.');
        }

        $jawabanText = trim((string) $jawabanSiswa->jawaban);
        if ($jawabanText === '') {
            throw new Exception('Siswa tidak mengisi jawaban untuk soal essay ini.');
        }

        $providerName = config('services.ai.provider', 'openai');
        $modelName = $providerName === 'gemini'
            ? (string) config('services.ai.gemini.model', 'gemini-3.5-flash-lite')
            : (string) config('services.ai.openai.model', 'gpt-4o-mini');

        $pertanyaan = $soal->pertanyaan;
        // Rubrik berasal dari kunci jawaban guru: poin wajib + pendukung.
        // AI menilai MAKNA tiap poin, bukan kecocokan kata persis.
        $poinWajib = method_exists($soal, 'poinWajibList') ? $soal->poinWajibList() : [];
        $poinPendukung = method_exists($soal, 'poinPendukungList') ? $soal->poinPendukungList() : [];
        if ($poinWajib === []) {
            throw new Exception('Kunci jawaban essay belum diisi guru. Buka soal ini (saat ujian masih draft) dan isi poin wajib kunci jawaban, satu poin per baris, agar AI bisa mengoreksi berdasarkan kunci.');
        }
        $indikator = "POIN WAJIB (harus ada maknanya di jawaban siswa):\n"
            . implode("\n", array_map(fn ($p, $i) => ($i + 1) . '. ' . $p, $poinWajib, array_keys($poinWajib)));
        if ($poinPendukung !== []) {
            $indikator .= "\n\nPOIN PENDUKUNG (pelengkap, nilai tambah terbatas):\n"
                . implode("\n", array_map(fn ($p, $i) => ($i + 1) . '. ' . $p, $poinPendukung, array_keys($poinPendukung)));
        }
        $rubrik = self::RUBRIK_POIN;

        $startTime = microtime(true);

        try {
            // Panggil provider
            $rawResult = $this->provider->gradeEssay($pertanyaan, $indikator, $rubrik, $jawabanText);

            // Validasi Output AI
            $validated = $this->validateAiOutput($rawResult, count($poinWajib), count($poinPendukung));

            $score = $validated['score'];
            $maxScore = $validated['max_score'];
            $scorePercentage = self::calculateScorePercentage($score, $maxScore);

            $duration = round(microtime(true) - $startTime, 2);

            // Simpan record baru sebagai riwayat (tidak menimpa record lama)
            $aiKoreksi = AiKoreksiEssay::create([
                'jawaban_siswa_id' => $jawabanSiswa->id,
                'provider' => $providerName,
                'model' => $modelName,
                'score' => $score,
                'max_score' => $maxScore,
                'score_percentage' => $scorePercentage,
                'reason' => $validated['reason'],
                'strengths' => $validated['strengths'],
                'weaknesses' => $validated['weaknesses'],
                'feedback' => $validated['feedback'],
                'confidence' => $validated['confidence'],
                'status' => 'review',
                'raw_response' => $rawResult['raw_response'] ?? null,
            ]);

            Log::info('AI Grading Success', [
                'jawaban_siswa_id' => $jawabanSiswa->id,
                'guru_id' => $authUserId,
                'provider' => $providerName,
                'model' => $modelName,
                'score' => $score,
                'score_percentage' => $scorePercentage,
                'confidence' => $validated['confidence'],
                'duration_seconds' => $duration,
            ]);

            return $aiKoreksi;

        } catch (Exception $e) {
            $duration = round(microtime(true) - $startTime, 2);

            Log::error('AI Grading Failed', [
                'jawaban_siswa_id' => $jawabanSiswa->id,
                'guru_id' => $authUserId,
                'provider' => $providerName,
                'model' => $modelName,
                'duration_seconds' => $duration,
                'error_message' => $e->getMessage(),
            ]);

            // Catat kegagalan ke database agar terlihat statusnya tanpa merusak nilai existing
            $failedRecord = AiKoreksiEssay::create([
                'jawaban_siswa_id' => $jawabanSiswa->id,
                'provider' => $providerName,
                'model' => $modelName,
                'score' => 0,
                'max_score' => self::MAX_RUBRIC_SCORE,
                'score_percentage' => 0,
                'reason' => 'Koreksi AI gagal: ' . $e->getMessage(),
                'strengths' => [],
                'weaknesses' => [],
                'feedback' => 'Silakan lakukan koreksi manual atau ulangi koreksi AI beberapa saat lagi.',
                'confidence' => 0.00,
                'status' => 'failed',
                'error_message' => $e->getMessage(),
            ]);

            throw $e;
        }
    }

    /**
     * Memvalidasi struktur dan rentang nilai dari output AI.
     *
     * @param array $output
     * @return array
     * @throws Exception
     */
    /**
     * Skor deterministik dari status poin kunci.
     * Wajib berbobot 85 (100 bila tidak ada pendukung), pendukung 15.
     * terpenuhi = 1, sebagian = 0.5, tidak = 0. Hasil dibulatkan ke
     * kelipatan rubrik terdekat (0, 5, 10, 15, 20).
     */
    public static function scoreFromPoin(array $poinWajib, array $poinPendukung): ?int
    {
        $nilai = function (array $daftar): ?float {
            if ($daftar === []) {
                return null;
            }
            $total = 0.0;
            foreach ($daftar as $item) {
                $status = strtolower(trim((string) (is_array($item) ? ($item['status'] ?? '') : $item)));
                $total += match ($status) {
                    'terpenuhi', 'penuh', 'ada' => 1.0,
                    'sebagian', 'parsial' => 0.5,
                    default => 0.0,
                };
            }
            return $total / count($daftar);
        };
        $wajib = $nilai($poinWajib);
        if ($wajib === null) {
            return null;
        }
        $pendukung = $nilai($poinPendukung);
        $proporsi = $pendukung === null ? $wajib : (0.85 * $wajib + 0.15 * $pendukung);
        $skor = (int) round($proporsi * self::MAX_RUBRIC_SCORE / 5) * 5;
        return max(0, min(self::MAX_RUBRIC_SCORE, $skor));
    }

    protected function validateAiOutput(array $output, int $jumlahWajib = 0, int $jumlahPendukung = 0): array
    {
        $poinWajibAi = isset($output['poin_wajib']) && is_array($output['poin_wajib']) ? $output['poin_wajib'] : [];
        $poinPendukungAi = isset($output['poin_pendukung']) && is_array($output['poin_pendukung']) ? $output['poin_pendukung'] : [];
        // Jumlah poin dari AI harus sama dengan rubrik guru: poin yang
        // tidak dikembalikan AI dihitung "tidak", kelebihan dibuang.
        // Tanpa ini AI yang mengembalikan 1 poin "terpenuhi" dari 5 poin
        // wajib akan menghasilkan skor penuh.
        $samakan = function (array $daftar, int $jumlah): array {
            if ($jumlah <= 0) return $daftar;
            $daftar = array_slice(array_values($daftar), 0, $jumlah);
            while (count($daftar) < $jumlah) {
                $daftar[] = ['poin' => '', 'status' => 'tidak'];
            }
            return $daftar;
        };
        $poinWajibAi = $samakan($poinWajibAi, $jumlahWajib);
        $poinPendukungAi = $samakan($poinPendukungAi, $jumlahPendukung);
        $skorDariPoin = self::scoreFromPoin($poinWajibAi, $poinPendukungAi);
        if ($skorDariPoin !== null) {
            $output['score'] = $skorDariPoin;
        }
        if (!isset($output['score']) || !in_array((int) $output['score'], self::ALLOWED_SCORES, true)) {
            $scoreVal = $output['score'] ?? 'null';
            throw new Exception("Output AI menghasilkan skor tidak valid ($scoreVal). Skor harus salah satu dari: " . implode(', ', self::ALLOWED_SCORES));
        }

        $score = (int) $output['score'];
        $maxScore = (int) ($output['max_score'] ?? self::MAX_RUBRIC_SCORE);
        if ($maxScore !== self::MAX_RUBRIC_SCORE) {
            $maxScore = self::MAX_RUBRIC_SCORE;
        }

        $confidence = isset($output['confidence']) ? (float) $output['confidence'] : 0.85;
        if ($confidence < 0.0 || $confidence > 1.0) {
            $confidence = max(0.0, min(1.0, $confidence));
        }

        $reason = isset($output['reason']) ? trim((string) $output['reason']) : 'Penilaian sesuai kriteria rubrik.';
        if ($reason === '') {
            $reason = 'Penilaian sesuai kriteria rubrik.';
        }

        $strengths = isset($output['strengths']) && is_array($output['strengths']) ? array_values(array_filter($output['strengths'])) : [];
        $weaknesses = isset($output['weaknesses']) && is_array($output['weaknesses']) ? array_values(array_filter($output['weaknesses'])) : [];
        foreach (array_merge($poinWajibAi, $poinPendukungAi) as $item) {
            if (!is_array($item) || empty($item['poin'])) {
                continue;
            }
            $status = strtolower(trim((string) ($item['status'] ?? '')));
            if ($status === 'terpenuhi') {
                $strengths[] = 'Poin terpenuhi: ' . $item['poin'];
            } elseif ($status === 'sebagian') {
                $weaknesses[] = 'Poin sebagian: ' . $item['poin'];
            } else {
                $weaknesses[] = 'Poin belum ada: ' . $item['poin'];
            }
        }
        $strengths = array_values(array_unique($strengths));
        $weaknesses = array_values(array_unique($weaknesses));
        $feedback = isset($output['feedback']) ? trim((string) $output['feedback']) : 'Pertahankan pemahaman konsep dan lengkapi rincian penjelasan.';

        return [
            'score' => $score,
            'max_score' => $maxScore,
            'confidence' => round($confidence, 2),
            'reason' => $reason,
            'strengths' => $strengths,
            'weaknesses' => $weaknesses,
            'feedback' => $feedback,
        ];
    }
}
