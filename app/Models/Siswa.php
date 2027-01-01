<?php

namespace App\Models;

use App\Models\Concerns\ArsipAman;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

class Siswa extends Model
{
    use ArsipAman, HasFactory;

    protected $fillable = [
        'user_id',
        'kelas_id',
        'nisn',
        'nis',
        'jenis_kelamin',
        'tempat_lahir',
        'tanggal_lahir',
    ];

    protected $casts = ['tanggal_lahir' => 'date', 'deleted_at' => 'datetime'];

    /** TTL tampil: "Kota, 28 Oktober 2013" (kosong bila belum diisi). */
    public function getTtlAttribute(): string
    {
        $tgl = $this->tanggal_lahir ? Carbon::parse($this->tanggal_lahir)->translatedFormat('d F Y') : null;

        return trim(($this->tempat_lahir ?? '').($tgl ? ', '.$tgl : ''), ', ');
    }

    /** Nama kolom NISN di database; 'nis' hanya sebelum migrasi NIS->NISN dijalankan admin. */
    public static function kolomNisn(): string
    {
        static $kolom = null;
        if ($kolom === null) {
            try {
                $kolom = Schema::hasColumn('siswas', 'nisn') ? 'nisn' : 'nis';
            } catch (\Throwable $e) {
                $kolom = 'nisn';
            }
        }

        return $kolom;
    }

    public function getNisnAttribute($value)
    {
        return $value ?? ($this->attributes['nis'] ?? null);
    }

    public function setNisnAttribute($value)
    {
        $this->attributes[self::kolomNisn()] = $value;
    }

    public function user()
    {
        return $this->belongsTo(User::class)->withTrashed();
    }

    public function kelas()
    {
        return $this->belongsTo(Kelas::class)->withTrashed();
    }

    public function absensis()
    {
        return $this->hasMany(Absensi::class);
    }

    public function nilais()
    {
        return $this->hasMany(Nilai::class);
    }

    public function komentars()
    {
        return $this->hasMany(Komentar::class);
    }

    public function penilaianHarians()
    {
        return $this->hasMany(PenilaianHarian::class);
    }
}
