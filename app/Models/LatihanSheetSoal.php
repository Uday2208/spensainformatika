<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LatihanSheetSoal extends Model
{
    protected $fillable = ['judul', 'kelas', 'tingkat', 'fungsi', 'urutan', 'cerita', 'tabel', 'sel_target', 'rumus_diharapkan', 'pemeriksaan', 'petunjuk1', 'petunjuk2', 'petunjuk3', 'aktif', 'guru_id'];

    protected $casts = ['tabel' => 'array', 'aktif' => 'boolean'];

    public function hasils()
    {
        return $this->hasMany(LatihanSheetHasil::class, 'soal_id');
    }
}
