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

    /**
     * Slug paket yang dipilih/diaktifkan guru untuk kelas ini.
     * Revisi Wahyu 18 Des 2026: tidak ada sakelar menu terpisah;
     * menu siswa aktif otomatis bila ada paket yang dipilih.
     * Kelas lama yang menunya sudah aktif sebelum revisi dan belum
     * punya baris paket dianggap semua paketnya aktif, agar siswa
     * yang sedang belajar tidak tiba-tiba kehilangan menu.
     */
    public static function kelompokAktif(?int $kelasId): array
    {
        if (!$kelasId || !self::tabelAda()) {
            return [];
        }
        $baris = LatihanSheetKelompokKelas::where('kelas_id', $kelasId)->get();
        if ($baris->isEmpty()) {
            return self::where('kelas_id', $kelasId)->value('aktif')
                ? array_keys(LatihanSheetSoal::kelompok()) : [];
        }
        return $baris->where('aktif', true)->pluck('kelompok')->all();
    }

    /** Menu Latihan tampil di HP siswa bila ada paket aktif untuk kelasnya. */
    public static function menuAktif(?int $kelasId): bool
    {
        return count(self::kelompokAktif($kelasId)) > 0;
    }

    /** Slug kelompok yang tidak dipilih guru untuk kelas ini. */
    public static function kelompokNonaktif(int $kelasId): array
    {
        return array_values(array_diff(array_keys(LatihanSheetSoal::kelompok()), self::kelompokAktif($kelasId)));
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
