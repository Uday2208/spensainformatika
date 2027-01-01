<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

class Absensi extends Model
{
    use HasFactory;

    public const SUMBER_WALI = 'wali';

    public const SUMBER_MAPEL = 'mapel';

    protected $fillable = [
        'siswa_id',
        'tanggal',
        'status',
        'periode_id',
        'sumber',
        'kelas_id',
        'guru_id',
    ];

    protected static ?bool $kolomSumberAda = null;

    /** Kolom sumber baru ada setelah Pembaruan Database dijalankan admin. */
    public static function kolomSumberAda(): bool
    {
        if (self::$kolomSumberAda === null) {
            try {
                self::$kolomSumberAda = Schema::hasColumn('absensis', 'sumber');
            } catch (\Throwable $e) {
                self::$kolomSumberAda = false;
            }
        }

        return self::$kolomSumberAda;
    }

    /** Saring satu sumber presensi; tanpa kolom sumber = perilaku lama. */
    public function scopeSumber($query, string $sumber)
    {
        if (self::kolomSumberAda()) {
            $query->where('absensis.sumber', $sumber);
        }

        return $query;
    }

    /**
     * Kehadiran utama untuk siswa: baris wali bila ada, selain itu baris
     * mapel (termasuk data lama berlabel mapel). Mencegah hari yang sama
     * terhitung dua kali setelah presensi dipisah.
     */
    public function scopeUtamaUntukSiswa($query)
    {
        if (self::kolomSumberAda()) {
            $query->where(function ($q) {
                $q->where('absensis.sumber', self::SUMBER_WALI)
                    ->orWhereNotExists(function ($sub) {
                        $sub->selectRaw('1')->from('absensis as w')
                            ->whereColumn('w.siswa_id', 'absensis.siswa_id')
                            ->whereColumn('w.tanggal', 'absensis.tanggal')
                            ->where('w.sumber', self::SUMBER_WALI);
                    });
            });
        }

        return $query;
    }

    public function siswa()
    {
        return $this->belongsTo(Siswa::class)->withTrashed();
    }

    public function kelas()
    {
        return $this->belongsTo(Kelas::class)->withTrashed();
    }

    public function guru()
    {
        return $this->belongsTo(User::class, 'guru_id')->withTrashed();
    }
}
