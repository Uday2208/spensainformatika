<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

class Bab extends Model
{
    protected $table = 'babs';

    protected $fillable = ['nama', 'tingkat', 'periode_id', 'guru_id', 'urutan'];

    public static function kolomPeriodeAda(): bool
    {
        return Schema::hasTable('babs') && Schema::hasColumn('babs', 'periode_id');
    }

    /** Cari bab master dengan nama persis (abaikan kapital/spasi tepi), buat bila belum ada. */
    public static function resolve(?string $nama): ?self
    {
        $nama = trim((string) $nama);
        if ($nama === '' || ! Schema::hasTable('babs')) {
            return null;
        }
        $existing = static::whereRaw('LOWER(TRIM(nama)) = ?', [mb_strtolower($nama)])->first();

        return $existing ?: static::create(['nama' => $nama]);
    }

    /** Cari tanpa membuat baru (untuk penarikan nilai: tidak ketemu = peringatan). */
    public static function cari(?string $nama): ?self
    {
        $nama = trim((string) $nama);
        if ($nama === '' || ! Schema::hasTable('babs')) {
            return null;
        }

        return static::whereRaw('LOWER(TRIM(nama)) = ?', [mb_strtolower($nama)])->first();
    }
}
