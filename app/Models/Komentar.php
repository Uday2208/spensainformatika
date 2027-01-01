<?php

namespace App\Models;

use App\Http\Controllers\PublicController;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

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
        $lupakan = fn () => Cache::forget(PublicController::KUNCI_CACHE_BERANDA);
        static::saved($lupakan);
        static::deleted($lupakan);
    }

    public function siswa()
    {
        return $this->belongsTo(Siswa::class);
    }
}
