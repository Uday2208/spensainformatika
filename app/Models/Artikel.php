<?php

namespace App\Models;

use App\Http\Controllers\PublicController;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class Artikel extends Model
{
    use HasFactory;

    protected $fillable = ['judul', 'slug', 'konten', 'gambar'];

    protected $casts = [
        'gambar' => 'array',
    ];

    /**
     * Auto generate slug sebelum menyimpan ke database jika kolom slug ada di DB.
     */
    protected static function booted(): void
    {
        $lupakan = function ($artikel) {
            $cache = Cache::class;
            $cache::forget(PublicController::KUNCI_CACHE_BERANDA);
            for ($i = 1; $i <= 20; $i++) {
                $cache::forget('artikel_index_p'.$i);
            }
            $cache::forget('artikel_show_'.$artikel->slug);
            $cache::forget('artikel_show_'.$artikel->id);
        };
        static::saved($lupakan);
        static::deleted($lupakan);
    }

    protected static function boot()
    {
        parent::boot();

        static::saving(function ($artikel) {
            if (Schema::hasColumn('artikels', 'slug')) {
                if (empty($artikel->slug)) {
                    $slug = Str::slug($artikel->judul);
                    $originalSlug = $slug;
                    $count = 1;
                    while (static::where('slug', $slug)->where('id', '!=', $artikel->id ?? 0)->exists()) {
                        $slug = "{$originalSlug}-".$count++;
                    }
                    $artikel->slug = $slug ?: 'artikel-'.time();
                }
            }
        });
    }

    /**
     * Accessor fallback untuk slug jika kolom slug di DB bernilai null.
     */
    /** Judul tampil: judul kapital semua diubah jadi huruf judul biasa. */
    public function getJudulTampilAttribute(): string
    {
        $judul = trim((string) $this->judul);

        return $judul !== '' && $judul === mb_strtoupper($judul)
            ? mb_convert_case(mb_strtolower($judul), MB_CASE_TITLE, 'UTF-8')
            : $judul;
    }

    /** Cuplikan kabar kelas: buang penanda bab buku teks di awal. */
    public function cuplikan(int $panjang = 140): string
    {
        $teks = trim(preg_replace('/\s+/', ' ', strip_tags((string) $this->konten)));
        $teks = preg_replace('/^[A-Z]\.\s*/', '', $teks);
        $teks = preg_replace('/^(Pengertian|Definisi|Pendahuluan)\b[^.]*\.\s*/i', '', $teks);
        $teks = preg_replace('/(?:^|\s)\d{1,2}\.\s+(?=[A-Z])/', ' ', $teks);

        return Str::limit(trim($teks), $panjang);
    }

    public function getSlugAttribute($value)
    {
        if (! empty($value)) {
            return $value;
        }

        return Str::slug($this->judul) ?: 'artikel-'.$this->id;
    }
}
