<?php

namespace App\Models;

use App\Support\LatihanSheetSoal;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

class LatihanSheetPengaturan extends Model
{
    protected $fillable = ['kelas_id', 'guru_id', 'aktif'];
    protected $casts = ['aktif' => 'boolean'];

    public static function tabelAda(): bool
    {
        try {
            return Schema::hasTable('latihan_sheet_pengaturans')
                && Schema::hasTable('latihan_sheet_soal_kelas')
                && Schema::hasTable('latihan_sheet_kelompok_kelas')
                && Schema::hasTable('latihan_sheet_progres')
                && Schema::hasTable('latihan_sheet_soal_gurus');
        } catch (\Throwable $e) {
            return false;
        }
    }

    /** Menu Latihan aktif untuk kelas ini? Bawaan nonaktif sampai guru mengaktifkan. */
    public static function menuAktif(?int $kelasId): bool
    {
        if (!$kelasId || !self::tabelAda()) {
            return false;
        }
        return (bool) self::where('kelas_id', $kelasId)->value('aktif');
    }

    /** Slug kelompok yang dinonaktifkan guru untuk kelas ini. */
    public static function kelompokNonaktif(int $kelasId): array
    {
        if (!self::tabelAda()) {
            return [];
        }
        return LatihanSheetKelompokKelas::where('kelas_id', $kelasId)
            ->where('aktif', false)->pluck('kelompok')->all();
    }

    /** Kode soal yang aktif untuk kelas (bawaan semua aktif). */
    public static function soalAktifKode(int $kelasId): array
    {
        $semua = array_column(LatihanSheetSoal::semua($kelasId), 'kode');
        if (!self::tabelAda()) {
            return $semua;
        }
        $nonaktif = LatihanSheetSoalKelas::where('kelas_id', $kelasId)
            ->where('aktif', false)->pluck('soal_kode')->all();
        $kelompokNonaktif = self::kelompokNonaktif($kelasId);
        $hasil = [];
        foreach (LatihanSheetSoal::semua($kelasId) as $soal) {
            if (in_array($soal['kode'], $nonaktif, true)) continue;
            if (in_array(LatihanSheetSoal::slugKelompok($soal['kelompok']), $kelompokNonaktif, true)) continue;
            $hasil[] = $soal['kode'];
        }
        return $hasil;
    }
}
