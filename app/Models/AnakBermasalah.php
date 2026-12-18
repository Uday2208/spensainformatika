<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AnakBermasalah extends Model
{
    protected $fillable = [
        'siswa_id', 'kelas_id', 'guru_id', 'peran', 'periode_id',
        'tanggal', 'masalah', 'tindak_lanjut', 'status',
    ];

    protected $casts = ['tanggal' => 'date'];

    public function siswa()
    {
        return $this->belongsTo(Siswa::class)->withTrashed();
    }

    public function kelas()
    {
        return $this->belongsTo(Kelas::class)->withTrashed();
    }

    public function guru()
    {
        return $this->belongsTo(User::class, 'guru_id')->withTrashed();
    }
}
