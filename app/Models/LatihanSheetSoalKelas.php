<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LatihanSheetSoalKelas extends Model
{
    protected $table = 'latihan_sheet_soal_kelas';
    protected $fillable = ['kelas_id', 'soal_kode', 'aktif'];
    protected $casts = ['aktif' => 'boolean'];
}
