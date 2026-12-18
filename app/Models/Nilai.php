<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Nilai extends Model
{
    use HasFactory;

    protected $fillable = [
        'siswa_id',
        'bab',
        'tugas',
        'quiz',
        'proyek',
        'ulangan',
        'nilai_akhir',
        'bab_id',
        'periode_id',
    ];

    public function siswa()
    {
        return $this->belongsTo(Siswa::class);
    }

    public function remedials()
    {
        return $this->hasMany(Remedial::class);
    }
}
