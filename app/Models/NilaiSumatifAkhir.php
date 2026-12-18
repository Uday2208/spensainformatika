<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Nilai Sumatif Akhir Semester siswa per periode. */
class NilaiSumatifAkhir extends Model
{
    protected $fillable = ['siswa_id', 'periode_id', 'guru_id', 'nilai'];

    protected $casts = ['nilai' => 'float'];

    public function siswa()
    {
        return $this->belongsTo(Siswa::class);
    }
}
