<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Nilai Sumatif Lingkup Materi siswa per bab (manual atau ujian online). */
class NilaiSumatifLingkup extends Model
{
    protected $fillable = ['siswa_id', 'bab_id', 'periode_id', 'guru_id', 'nilai', 'sumber'];

    protected $casts = ['nilai' => 'float'];

    public function siswa()
    {
        return $this->belongsTo(Siswa::class);
    }

    public function bab()
    {
        return $this->belongsTo(Bab::class);
    }
}
