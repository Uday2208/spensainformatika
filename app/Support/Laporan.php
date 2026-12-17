<?php

namespace App\Support;

use App\Models\PeriodeAkademik;
use Carbon\Carbon;
use Illuminate\Http\Request;

/** Pembantu bersama laporan guru/admin: filter bulan-rentang, label, desimal Indonesia. */
class Laporan
{
    /**
     * Rentang tanggal dari parameter bulan (YYYY-MM) atau tanggal_mulai/tanggal_selesai.
     * Rentang eksplisit menang atas bulan. Mengembalikan [mulai, selesai, label] atau [null,null,null].
     */
    public static function rentang(Request $request): array
    {
        $mulai = $request->input('tanggal_mulai');
        $selesai = $request->input('tanggal_selesai');
        if ($mulai || $selesai) {
            try {
                $m = $mulai ? Carbon::parse($mulai)->toDateString() : null;
                $s = $selesai ? Carbon::parse($selesai)->toDateString() : null;
            } catch (\Throwable $e) {
                return [null, null, null];
            }
            if ($m && $s && $m > $s) {
                [$m, $s] = [$s, $m];
            }
            $label = trim(
                ($m ? Carbon::parse($m)->translatedFormat('d F Y') : 'awal') .
                ' s.d. ' .
                ($s ? Carbon::parse($s)->translatedFormat('d F Y') : 'sekarang')
            );
            return [$m, $s, $label];
        }

        $bulan = $request->input('bulan');
        if ($bulan && preg_match('/^\d{4}-\d{2}$/', $bulan)) {
            try {
                $awal = Carbon::createFromFormat('Y-m-d', $bulan . '-01');
            } catch (\Throwable $e) {
                return [null, null, null];
            }
            return [
                $awal->toDateString(),
                $awal->copy()->endOfMonth()->toDateString(),
                $awal->translatedFormat('F Y'),
            ];
        }

        return [null, null, null];
    }

    /** Terapkan rentang ke query pada kolom tanggal/datetime. */
    public static function terapkanRentang($query, string $kolom, ?string $mulai, ?string $selesai)
    {
        if ($mulai) {
            $query->whereDate($kolom, '>=', $mulai);
        }
        if ($selesai) {
            $query->whereDate($kolom, '<=', $selesai);
        }
        return $query;
    }

    public static function labelPeriode(?int $periodeId): string
    {
        if (!$periodeId) {
            return 'Semua Periode';
        }
        $periode = PeriodeAkademik::find($periodeId);
        return $periode ? $periode->label() : 'Semua Periode';
    }

    /** Potongan nama file dari periode/rentang, mis. 2026-2027-ganjil_2026-12. */
    public static function slugPeriodeRentang(Request $request, ?int $periodeId): string
    {
        if (!$periodeId) {
            $slug = 'semua-periode';
        } else {
            $periode = PeriodeAkademik::find($periodeId);
            $slug = $periode
                ? str_replace('/', '-', $periode->tahun_ajaran) . '-' . $periode->semester
                : 'semua-periode';
        }
        [$mulai, $selesai] = self::rentang($request);
        if ($mulai || $selesai) {
            $slug .= '_' . ($mulai ?? 'awal') . '_sd_' . ($selesai ?? 'sekarang');
        }
        return $slug;
    }

    /** Angka desimal Indonesia untuk tampilan dan CSV pemisah titik koma. */
    public static function desimal($nilai, int $digit = 1): string
    {
        if ($nilai === null || $nilai === '') {
            return '-';
        }
        return number_format((float) $nilai, $digit, ',', '.');
    }

    public static function csvHeaders(string $filename): array
    {
        return [
            'Content-type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename=' . $filename,
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Expires' => '0',
        ];
    }
}
