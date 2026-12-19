<?php

namespace App\Http\Controllers\Concerns;

/** Format hasil rumus Latihan Sheet, dipakai guru dan siswa. */
trait FormatHasilLatihan
{
    protected function formatHasil(mixed $hasil): string
    {
        return is_numeric($hasil)
            ? number_format((float) $hasil, fmod((float) $hasil, 1.0) === 0.0 ? 0 : 2, ',', '.')
            : (string) $hasil;
    }
}
