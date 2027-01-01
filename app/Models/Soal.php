<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Soal extends Model
{
    use HasFactory;

    protected $fillable = [
        'ujian_id', 'tipe', 'mode_essay', 'poin_wajib', 'poin_pendukung', 'pertanyaan', 'opsi_a', 'opsi_b', 'opsi_c', 'opsi_d', 'jawaban_benar', 'bobot', 'urutan',
    ];

    public function ujian()
    {
        return $this->belongsTo(Ujian::class);
    }

    public function jawabanSiswas()
    {
        return $this->hasMany(JawabanSiswa::class);
    }

    public function isPg()
    {
        return $this->tipe === 'pg';
    }

    public function isEssay()
    {
        return $this->tipe === 'essay';
    }

    /** Essay manual dikerjakan siswa di buku, bukan textbox sistem. */
    public function isEssayManual(): bool
    {
        return $this->isEssay() && ($this->mode_essay ?? 'otomatis') === 'manual';
    }

    public function isEssayOtomatis(): bool
    {
        return $this->isEssay() && ! $this->isEssayManual();
    }

    /** Daftar poin wajib rubrik kunci essay (satu poin per baris). */
    public function poinWajibList(): array
    {
        return self::pecahPoin($this->poin_wajib ?? null);
    }

    /** Daftar poin pendukung rubrik kunci essay (satu poin per baris). */
    public function poinPendukungList(): array
    {
        return self::pecahPoin($this->poin_pendukung ?? null);
    }

    public static function pecahPoin(?string $teks): array
    {
        if (! $teks) {
            return [];
        }
        $baris = preg_split('/\r\n|\r|\n/', $teks) ?: [];
        $poin = [];
        foreach ($baris as $b) {
            $b = trim(preg_replace('/^[-*\x{2022}]\s*/u', '', trim($b)));
            if ($b !== '') {
                $poin[] = $b;
            }
        }

        return $poin;
    }
}
