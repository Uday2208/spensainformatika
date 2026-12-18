<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LatihanSheetKelompokKelas extends Model
{
    protected $table = 'latihan_sheet_kelompok_kelas';
    protected $fillable = ['kelas_id', 'kelompok', 'aktif'];
    protected $casts = ['aktif' => 'boolean'];
}
