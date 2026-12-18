<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Invalidasi session lama saat password direset/diganti (audit butir 5):
 * session database milik pengguna dihapus dan remember token dicabut,
 * sehingga perangkat lain (termasuk penyerang yang sudah login)
 * benar-benar tertendang. Aman sebelum tabel sessions ada.
 */
class SesiPengguna
{
    public static function tendangSemua(User $user, ?string $kecualiSessionId = null): void
    {
        try {
            if (Schema::hasTable('sessions')) {
                DB::table('sessions')
                    ->where('user_id', $user->id)
                    ->when($kecualiSessionId, fn ($q) => $q->where('id', '!=', $kecualiSessionId))
                    ->delete();
            }
        } catch (\Throwable $e) {
            // Kegagalan menghapus session tidak boleh menggagalkan
            // reset/ganti password itu sendiri.
        }
        if ($user->remember_token !== null) {
            $user->forceFill(['remember_token' => null])->saveQuietly();
        }
    }
}
