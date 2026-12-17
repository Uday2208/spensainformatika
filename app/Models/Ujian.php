<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Ujian extends Model
{
    use HasFactory;

    protected $fillable = [
        'judul', 'bab', 'bab_id', 'guru_id', 'periode_id', 'tanggal', 'durasi', 'status', 'token', 'token_expired_at', 'archived_at'
    ];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'token_expired_at' => 'datetime',
            'archived_at' => 'datetime',
        ];
    }

    public function guru()
    {
        return $this->belongsTo(User::class, 'guru_id');
    }

    public function babMaster()
    {
        return $this->belongsTo(Bab::class, 'bab_id');
    }

    public function periode()
    {
        return $this->belongsTo(PeriodeAkademik::class, 'periode_id');
    }

    public function kelasList()
    {
        return $this->belongsToMany(Kelas::class, 'ujian_kelas');
    }

    public function soals()
    {
        return $this->hasMany(Soal::class)->orderBy('urutan');
    }

    public function hasilUjians()
    {
        return $this->hasMany(HasilUjian::class);
    }

    public function logUjians()
    {
        return $this->hasMany(LogUjian::class);
    }

    public function isDraft()
    {
        return $this->status === 'draft';
    }

    public function isAktif()
    {
        return $this->status === 'aktif';
    }

    public function isSelesai()
    {
        return $this->status === 'selesai';
    }

    public function isArchived(): bool
    {
        return !empty($this->archived_at);
    }

    public function generateToken()
    {
        $this->token = collect(range(1, 6))->map(fn () => 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789'[random_int(0, 31)])->implode('');
        $this->save();
        return $this->token;
    }

    public function totalBobot()
    {
        return $this->soals()->sum('bobot');
    }

    public function soalPg()
    {
        return $this->soals()->where('tipe', 'pg');
    }

    public function soalEssay()
    {
        return $this->soals()->where('tipe', 'essay');
    }

    /** Essay yang diketik siswa di textbox dan dikoreksi di sistem. */
    public function soalEssayOtomatis()
    {
        $query = $this->soalEssay();
        if (\Illuminate\Support\Facades\Schema::hasColumn('soals', 'mode_essay')) {
            $query->where(function ($q) {
                $q->where('mode_essay', 'otomatis')->orWhereNull('mode_essay');
            });
        }
        return $query;
    }

    /** Essay manual di buku siswa; tidak dikoreksi/dinilai sistem. */
    public function soalEssayManual()
    {
        $query = $this->soalEssay();
        if (\Illuminate\Support\Facades\Schema::hasColumn('soals', 'mode_essay')) {
            return $query->where('mode_essay', 'manual');
        }
        return $query->whereRaw('1 = 0');
    }

    /** Bobot yang dinilai sistem: PG + essay otomatis (manual dikecualikan). */
    public function totalBobotSistem()
    {
        return $this->soalPg()->sum('bobot') + $this->soalEssayOtomatis()->sum('bobot');
    }
}
