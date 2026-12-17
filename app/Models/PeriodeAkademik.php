<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

class PeriodeAkademik extends Model
{
    protected $table = 'periode_akademiks';

    protected $fillable = ['tahun_ajaran', 'semester', 'is_aktif'];

    protected $casts = ['is_aktif' => 'boolean'];

    public function label(): string
    {
        return $this->tahun_ajaran . ' - Semester ' . ucfirst($this->semester);
    }

    /** Periode berjalan menurut kalender akademik Indonesia. */
    public static function berjalan(): array
    {
        $now = now();
        if ($now->month >= 7) {
            return [$now->year . '/' . ($now->year + 1), 'ganjil'];
        }
        return [($now->year - 1) . '/' . $now->year, 'genap'];
    }

    /** Periode aktif; dibuat otomatis dari kalender bila belum ada. */
    public static function aktif(): ?self
    {
        if (!Schema::hasTable('periode_akademiks')) {
            return null;
        }
        $aktif = static::where('is_aktif', true)->first();
        if ($aktif) {
            return $aktif;
        }
        [$tahun, $semester] = static::berjalan();
        return static::updateOrCreate(
            ['tahun_ajaran' => $tahun, 'semester' => $semester],
            ['is_aktif' => true]
        );
    }

    public static function aktifId(): ?int
    {
        return static::aktif()?->id;
    }
}
