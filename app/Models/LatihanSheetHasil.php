<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LatihanSheetHasil extends Model
{
    protected $fillable = ['siswa_id', 'soal_id', 'benar', 'percobaan', 'petunjuk_dipakai', 'rumus_siswa', 'mulai_at', 'selesai_at'];

    protected $casts = ['benar' => 'boolean', 'mulai_at' => 'datetime', 'selesai_at' => 'datetime'];

    public function soal()
    {
        return $this->belongsTo(LatihanSheetSoal::class, 'soal_id');
    }

    public function siswa()
    {
        return $this->belongsTo(Siswa::class, 'siswa_id');
    }
}
