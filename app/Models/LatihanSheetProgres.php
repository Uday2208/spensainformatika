<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LatihanSheetProgres extends Model
{
    protected $table = 'latihan_sheet_progres';
    protected $fillable = [
        'siswa_id', 'soal_kode', 'selesai', 'percobaan',
        'petunjuk_dipakai', 'jawaban_terakhir', 'selesai_at',
    ];
    protected $casts = ['selesai' => 'boolean', 'selesai_at' => 'datetime'];

    public function siswa()
    {
        return $this->belongsTo(Siswa::class);
    }
}
