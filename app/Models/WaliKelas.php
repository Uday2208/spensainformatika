<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

class WaliKelas extends Model
{
    protected $table = 'wali_kelas';

    protected $fillable = ['guru_id', 'kelas_id', 'periode_id', 'is_aktif'];

    protected $casts = ['is_aktif' => 'boolean'];

    public function guru()
    {
        return $this->belongsTo(User::class, 'guru_id');
    }

    public function kelas()
    {
        return $this->belongsTo(Kelas::class);
    }

    /** Wali aktif milik guru pada periode aktif (null bila tabel belum ada/bukan wali). */
    public static function aktifUntuk(int $guruId): ?self
    {
        if (! Schema::hasTable('wali_kelas')) {
            return null;
        }
        $pid = PeriodeAkademik::aktifId();

        return static::with('kelas')->where('guru_id', $guruId)->where('is_aktif', true)
            ->when($pid, fn ($q) => $q->where(fn ($w) => $w->where('periode_id', $pid)->orWhereNull('periode_id')))
            ->orderByDesc('periode_id')->first();
    }
}
