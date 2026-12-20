<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\Concerns\ArsipAman;
use Illuminate\Support\Facades\Cache;

class Kelas extends Model
{
    use HasFactory, ArsipAman;

    protected $casts = ['deleted_at' => 'datetime'];

    protected $fillable = [
        'nama_kelas',
        'tingkat',
    ];

    /** Daftar kelas jarang berubah: cache 1 jam (audit Ajeng 6). */
    public static function daftarTersimpan()
    {
        return Cache::remember('daftar_kelas', 3600, fn () => self::orderBy('nama_kelas')->get());
    }

    protected static function booted(): void
    {
        static::saved(fn () => Cache::forget('daftar_kelas'));
        static::deleted(fn () => Cache::forget('daftar_kelas'));
    }

    public function siswas()
    {
        return $this->hasMany(Siswa::class);
    }

    public function gurus()
    {
        return $this->belongsToMany(User::class, 'guru_kelas', 'kelas_id', 'user_id')->withTimestamps();
    }
}
