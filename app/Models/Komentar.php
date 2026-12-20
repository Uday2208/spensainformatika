<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Komentar extends Model
{
    use HasFactory;

    protected $fillable = [
        'siswa_id',
        'isi_komentar',
        'is_anonim',
        'status',
    ];

    protected static function booted(): void
    {
        $lupakan = fn () => \Illuminate\Support\Facades\Cache::forget(\App\Http\Controllers\PublicController::KUNCI_CACHE_BERANDA);
        static::saved($lupakan);
        static::deleted($lupakan);
    }

    public function siswa()
    {
        return $this->belongsTo(Siswa::class);
    }
}
