<?php

namespace App\Http\Controllers\Concerns;

use App\Models\PeriodeAkademik;
use App\Models\Siswa;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Kepemilikan kelas ampuan guru login + filter periode.
 * Dipakai bersama controller guru agar aturan 403 tidak terduplikasi.
 */
trait KelasAmpuan
{
    /**
     * Mengambil daftar kelas yang diampu oleh guru yang sedang login.
     */
    protected function getKelasGuru()
    {
        return Auth::user()->kelasMengajar()->orderBy('nama_kelas', 'asc')->get();
    }

    protected function kelasIdsGuru(): array
    {
        return $this->getKelasGuru()->pluck('id')->map(fn ($i) => (int) $i)->all();
    }

    protected function assertKelasAmpuan($kelasId): void
    {
        if (! in_array((int) $kelasId, $this->kelasIdsGuru(), true)) {
            abort(403, 'Kelas ini bukan kelas ampuan Anda.');
        }
    }

    /** Semua siswa pada daftar harus dari kelas ampuan guru login. */
    protected function assertSiswaAmpuan(array $siswaIds): void
    {
        $siswaIds = array_values(array_unique(array_map('intval', $siswaIds)));
        if (empty($siswaIds)) {
            return;
        }
        $valid = Siswa::whereIn('id', $siswaIds)
            ->whereIn('kelas_id', $this->kelasIdsGuru())->count();
        if ($valid !== count($siswaIds)) {
            abort(403, 'Ada siswa di luar kelas ampuan Anda.');
        }
    }

    protected function periodeFilter(Request $request): ?int
    {
        $v = $request->input('periode_id');
        if ($v === 'semua') {
            return null;
        }
        if ($v) {
            return (int) $v;
        }

        return PeriodeAkademik::aktifId();
    }
}
