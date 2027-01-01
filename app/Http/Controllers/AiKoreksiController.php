<?php

namespace App\Http\Controllers;

use App\Models\AiKoreksiEssay;
use App\Models\HasilUjian;
use App\Models\JawabanSiswa;
use App\Models\Ujian;
use App\Services\Ai\AiGradingService;
use App\Support\Audit;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class AiKoreksiController extends Controller
{
    protected AiGradingService $aiService;

    public function __construct(AiGradingService $aiService)
    {
        $this->aiService = $aiService;
    }

    protected function assertPemilikUjian(?Ujian $ujian): void
    {
        if (! $ujian) {
            abort(404);
        }
        if ($ujian->guru_id) {
            if ((int) $ujian->guru_id !== (int) Auth::id()) {
                abort(403, 'Ujian ini milik guru lain.');
            }

            return;
        }
        $kelasIds = Auth::user()->kelasMengajar()->pluck('kelas.id')->map(fn ($i) => (int) $i)->all();
        $target = $ujian->kelasList()->pluck('kelas.id')->map(fn ($i) => (int) $i)->all();
        if (! empty($target) && empty(array_intersect($target, $kelasIds))) {
            abort(403, 'Ujian ini bukan untuk kelas ampuan Anda.');
        }
    }

    /**
     * Memproses koreksi 1 jawaban essay menggunakan AI.
     * Endpoint: POST /app/ujian/jawaban/{jawabanId}/koreksi-ai
     */
    public function gradeSingle(Request $request, $jawabanId)
    {
        try {
            $jawabanSiswa = JawabanSiswa::with(['soal', 'ujian'])->findOrFail($jawabanId);
            $this->assertPemilikUjian($jawabanSiswa->ujian);

            if ($jawabanSiswa->soal?->isEssayManual()) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Essay ini dikerjakan manual di buku siswa, jadi koreksi AI tidak aktif.',
                ], 422);
            }

            if ($jawabanSiswa->ujian?->isArchived()) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Ujian ini sudah diarsipkan. Pulihkan dari arsip untuk melanjutkan koreksi essay.',
                ], 422);
            }

            // Validasi otorisasi: hanya ujian yang sudah selesai yang bisa dikoreksi
            if ($jawabanSiswa->ujian && ! $jawabanSiswa->ujian->isSelesai()) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Ujian belum selesai. Harap akhiri ujian sebelum melakukan koreksi.',
                ], 422);
            }

            // Dedup koreksi AI (audit butir 33): jawaban yang skornya
            // sudah diterima tidak dikoreksi ulang; hasil review yang
            // baru dibuat (<10 menit, mis. klik ganda/retry) dipakai
            // lagi agar kuota AI tidak boros.
            $terakhir = AiKoreksiEssay::where('jawaban_siswa_id', $jawabanSiswa->id)
                ->latest('id')->first();
            if ($terakhir && $terakhir->status === 'approved') {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Skor AI jawaban ini sudah diterima guru. Gunakan koreksi manual bila nilai perlu diubah.',
                ], 422);
            }
            if ($terakhir && $terakhir->status === 'review'
                && $terakhir->created_at && $terakhir->created_at->gt(now()->subMinutes(10))) {
                return response()->json([
                    'status' => 'success',
                    'message' => 'Koreksi AI untuk jawaban ini baru saja dibuat; hasil yang sama ditampilkan lagi.',
                    'data' => $this->dataKoreksi($terakhir),
                ]);
            }

            $aiKoreksi = $this->aiService->gradeJawaban($jawabanSiswa, Auth::id());
            Audit::catat('koreksi_ai', 'ai_koreksi_essays', $aiKoreksi->id,
                'Koreksi AI jawaban '.$jawabanSiswa->id.' ujian '.$jawabanSiswa->ujian_id
                .' (tanpa nama/NISN siswa)');

            return response()->json([
                'status' => 'success',
                'message' => 'Koreksi AI berhasil diperoleh.',
                'data' => $this->dataKoreksi($aiKoreksi),
            ]);

        } catch (Exception $e) {
            // Pesan domain yang memang untuk guru diteruskan; detail
            // teknis lain hanya ke log (audit butir 24).
            $pesanDomain = ['Fitur AI', 'Jawaban ini bukan', 'Siswa tidak mengisi',
                'Kunci jawaban essay', 'API key', 'Model ', 'Google Gemini',
                'OpenAI', 'Autentikasi OpenAI', 'Respons ', 'Permintaan ke'];
            $untukGuru = collect($pesanDomain)->contains(
                fn ($awalan) => str_starts_with($e->getMessage(), $awalan));
            if (! $untukGuru) {
                Log::error('Koreksi AI gagal', ['error' => $e->getMessage()]);
            }

            return response()->json([
                'status' => 'error',
                'message' => $untukGuru ? $e->getMessage()
                    : 'Koreksi AI gagal. Coba lagi beberapa saat lagi atau koreksi manual.',
            ], 422);
        }
    }

    private function dataKoreksi(AiKoreksiEssay $aiKoreksi): array
    {
        return [
            'id' => $aiKoreksi->id,
            'jawaban_siswa_id' => $aiKoreksi->jawaban_siswa_id,
            'score' => $aiKoreksi->score,
            'max_score' => $aiKoreksi->max_score,
            'score_percentage' => (float) $aiKoreksi->score_percentage,
            'reason' => $aiKoreksi->reason,
            'strengths' => $aiKoreksi->strengths ?? [],
            'weaknesses' => $aiKoreksi->weaknesses ?? [],
            'feedback' => $aiKoreksi->feedback,
            'confidence' => (float) $aiKoreksi->confidence,
            'confidence_percent' => round(((float) $aiKoreksi->confidence) * 100),
            'status' => $aiKoreksi->status,
            'model' => $aiKoreksi->model,
            'created_at' => $aiKoreksi->created_at->locale('id')->translatedFormat('d M Y H:i'),
        ];
    }

    /**
     * Guru menerima rekomendasi skor AI.
     * Endpoint: POST /app/ujian/koreksi-ai/{id}/accept
     */
    public function acceptScore(Request $request, $id)
    {
        $aiKoreksi = AiKoreksiEssay::with(['jawabanSiswa.ujian', 'jawabanSiswa.soal'])->findOrFail($id);
        $jawabanSiswa = $aiKoreksi->jawabanSiswa;

        if (! $jawabanSiswa) {
            return response()->json([
                'status' => 'error',
                'message' => 'Data jawaban siswa tidak ditemukan.',
            ], 404);
        }

        $ujian = $jawabanSiswa->ujian;
        $this->assertPemilikUjian($ujian);
        if ($jawabanSiswa->soal?->isEssayManual()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Essay ini dikerjakan manual di buku siswa, jadi koreksi AI tidak aktif.',
            ], 422);
        }
        if ($ujian->isArchived()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Ujian ini sudah diarsipkan. Pulihkan dari arsip untuk menerapkan skor AI.',
            ], 422);
        }
        $siswaId = $jawabanSiswa->siswa_id;

        DB::beginTransaction();
        try {
            // Kunci baris koreksi (audit butir 33): terima berulang /
            // bersamaan tidak menerapkan skor dua kali, dan hasil yang
            // gagal/ditolak tidak bisa diterima.
            $aiKoreksi = AiKoreksiEssay::whereKey($aiKoreksi->id)->lockForUpdate()->firstOrFail();
            if (! in_array($aiKoreksi->status, ['review', 'pending'], true)) {
                DB::rollBack();

                return response()->json([
                    'status' => 'error',
                    'message' => $aiKoreksi->status === 'approved'
                        ? 'Skor AI ini sudah diterima sebelumnya.'
                        : 'Hasil koreksi AI ini tidak bisa diterima (status: '.$aiKoreksi->status.'). Jalankan koreksi AI lagi.',
                ], 422);
            }
            // Tandai AI Koreksi sebagai approved oleh guru
            $aiKoreksi->update([
                'status' => 'approved',
                'reviewed_by' => Auth::id(),
                'reviewed_at' => now(),
            ]);

            // Ambil score_percentage sebagai nilai essay rekomendasi (0-100)
            $acceptedScore = (float) $aiKoreksi->score_percentage;

            // Integrasi ke HasilUjian menggunakan business logic existing
            $hasil = HasilUjian::where('ujian_id', $ujian->id)
                ->where('siswa_id', $siswaId)
                ->first();

            $nilaiAkhir = null;
            $semuaEssayDinilai = true;
            if ($hasil) {
                $totalBobot = $ujian->totalBobotSistem();
                $bobotPg = $ujian->soalPg()->sum('bobot');
                $bobotEssay = $ujian->soalEssayOtomatis()->sum('bobot');

                // Skor AI berlaku per soal: nilai essay adalah rata-rata
                // berbobot dari skor AI yang sudah disetujui guru untuk
                // tiap soal essay otomatis siswa ini. Satu essay yang
                // diterima tidak lagi menimpa nilai essay keseluruhan,
                // dan status baru "dinilai" bila semua essay otomatis
                // sudah punya skor yang disetujui.
                $soalEssay = $ujian->soalEssayOtomatis()->get();
                $jawabanEssayIds = JawabanSiswa::where('ujian_id', $ujian->id)
                    ->where('siswa_id', $siswaId)
                    ->whereIn('soal_id', $soalEssay->pluck('id'))
                    ->pluck('id', 'soal_id');
                $skorDisetujui = AiKoreksiEssay::whereIn('jawaban_siswa_id', $jawabanEssayIds->values())
                    ->where('status', 'approved')
                    ->orderBy('id')
                    ->get()
                    ->keyBy('jawaban_siswa_id');

                $totalSkorEssay = 0.0;
                $totalBobotDinilai = 0.0;
                foreach ($soalEssay as $soal) {
                    $jawabanId = $jawabanEssayIds->get($soal->id);
                    $koreksi = $jawabanId ? $skorDisetujui->get($jawabanId) : null;
                    if (! $koreksi) {
                        $semuaEssayDinilai = false;

                        continue;
                    }
                    $totalSkorEssay += (float) $koreksi->score_percentage * (float) $soal->bobot;
                    $totalBobotDinilai += (float) $soal->bobot;
                }
                $nilaiEssay = $totalBobotDinilai > 0 ? $totalSkorEssay / $totalBobotDinilai : $acceptedScore;

                if ($totalBobot > 0 && $bobotEssay > 0) {
                    $nilaiAkhir = (($hasil->nilai_pg * $bobotPg) + ($nilaiEssay * $bobotEssay)) / $totalBobot;
                } else {
                    $nilaiAkhir = $hasil->nilai_pg;
                }

                $hasil->update([
                    'nilai_essay' => round($nilaiEssay, 2),
                    'nilai_akhir' => round($nilaiAkhir, 2),
                    'status' => $semuaEssayDinilai ? 'dinilai' : $hasil->status,
                ]);
            }

            DB::commit();
            Audit::catat('terima_skor_ai', 'ai_koreksi_essays', $aiKoreksi->id,
                'Menerima skor AI '.$acceptedScore.' untuk jawaban '.$jawabanSiswa->id);

            return response()->json([
                'status' => 'success',
                'message' => 'Skor rekomendasi AI berhasil diterima dan diterapkan.',
                'data' => [
                    'ai_koreksi_id' => $aiKoreksi->id,
                    'accepted_score' => $acceptedScore,
                    'score_rubrik' => $aiKoreksi->score,
                    'nilai_akhir' => $nilaiAkhir !== null ? round($nilaiAkhir, 2) : null,
                    'status' => 'approved',
                    'reviewed_by' => Auth::user()->name ?? 'Guru',
                    'reviewed_at' => $aiKoreksi->reviewed_at?->locale('id')->translatedFormat('d M Y H:i'),
                ],
            ]);

        } catch (Exception $e) {
            DB::rollBack();
            Log::error('Gagal menerima skor AI', ['error' => $e->getMessage()]);

            return response()->json([
                'status' => 'error',
                'message' => 'Skor AI gagal diterapkan. Coba lagi; bila tetap gagal hubungi admin.',
            ], 500);
        }
    }
}
