<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class Setting extends Model
{
    use HasFactory;

    protected $fillable = [
        'key',
        'value',
    ];

    /**
     * Satu-satunya setting yang boleh dimuat ke halaman (audit butir 18).
     * Setting lain (mis. gemini_api_key terenkripsi, kkm_nilai) tidak
     * pernah ikut ke view/cache publik.
     */
    public const KUNCI_PUBLIK = ['app_name', 'app_subname', 'app_logo'];

    /** Kunci cache setting publik; versi baru agar cache lama yang
     *  memuat seluruh setting tidak terpakai lagi setelah deploy. */
    public const KUNCI_CACHE_PUBLIK = 'app_settings_publik_v2';

    /** @return array<string, string> */
    public static function publik(): array
    {
        return Cache::remember(self::KUNCI_CACHE_PUBLIK, 3600, function () {
            return self::whereIn('key', self::KUNCI_PUBLIK)->pluck('value', 'key')->toArray();
        });
    }

    public static function lupakanCachePublik(): void
    {
        Cache::forget(self::KUNCI_CACHE_PUBLIK);
        Cache::forget('app_settings'); // cache format lama
    }
}
