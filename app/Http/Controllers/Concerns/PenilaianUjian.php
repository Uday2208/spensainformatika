<?php

namespace App\Http\Controllers\Concerns;

use App\Models\HasilUjian;
use App\Models\Ujian;

/**
 * Hitung nilai PG bersama finish dan finalisasi. Diekstrak dari
 * UjianController (anti-slop tahap 8) tanpa mengubah perilaku.
 */
trait PenilaianUjian
{
    protected function hitungNilaiPg(Ujian $ujian, HasilUjian $hasil, $soalPg = null, $totalBobotPg = null, $hasEssay = null, $jawabanMap = null, &$correctIds = null, &$incorrectIds = null)
    {
        $soalPg = $soalPg ?? $ujian->soals()->where('tipe', 'pg')->get();
        $totalBobotPg = $totalBobotPg ?? $soalPg->sum('bobot');

        if ($totalBobotPg == 0) {
            return ['nilai_pg' => 0];
        }

        $bobotBenar = 0;
        foreach ($soalPg as $soal) {
            if ($jawabanMap !== null) {
                $jawaban = $jawabanMap[$hasil->siswa_id . '_' . $soal->id] ?? null;
            } else {
                $jawaban = JawabanSiswa::where('siswa_id', $hasil->siswa_id)
                    ->where('soal_id', $soal->id)
                    ->first();
            }

            if ($jawaban && strtolower(trim($jawaban->jawaban)) === strtolower(trim($soal->jawaban_benar))) {
                if ($correctIds !== null) {
                    $correctIds[] = $jawaban->id;
                } else {
                    $jawaban->update(['is_correct' => true]);
                }
                $bobotBenar += $soal->bobot;
            } else if ($jawaban) {
                if ($incorrectIds !== null) {
                    $incorrectIds[] = $jawaban->id;
                } else {
                    $jawaban->update(['is_correct' => false]);
                }
            }
        }

        $nilaiPg = ($bobotBenar / $totalBobotPg) * 100;
        
        // Jika tidak ada essay, nilai_akhir = nilai_pg
        $hasEssay = $hasEssay ?? ($ujian->soalEssayOtomatis()->count() > 0);
        $updateData = ['nilai_pg' => round($nilaiPg, 2)];
        
        if (!$hasEssay) {
            $updateData['nilai_akhir'] = round($nilaiPg, 2);
        }

        return $updateData;
    }

    // ==================== HASIL & KOREKSI UJIAN ====================

}
