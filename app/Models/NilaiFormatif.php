<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Nilai formatif siswa per TP. */
class NilaiFormatif extends Model
{
    protected $fillable = ['siswa_id', 'tujuan_pembelajaran_id', 'periode_id', 'guru_id', 'nilai'];

    protected $casts = ['nilai' => 'float'];

    public function siswa()
    {
        return $this->belongsTo(Siswa::class);
    }

    public function tujuanPembelajaran()
    {
        return $this->belongsTo(TujuanPembelajaran::class);
    }
}
