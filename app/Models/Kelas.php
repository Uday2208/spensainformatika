<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\Concerns\ArsipAman;

class Kelas extends Model
{
    use HasFactory, ArsipAman;

    protected $casts = ['deleted_at' => 'datetime'];

    protected $fillable = [
        'nama_kelas',
        'tingkat',
    ];

    public function siswas()
    {
        return $this->hasMany(Siswa::class);
    }

    public function gurus()
    {
        return $this->belongsToMany(User::class, 'guru_kelas', 'kelas_id', 'user_id')->withTimestamps();
    }
}
