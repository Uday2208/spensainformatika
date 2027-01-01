<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Schema;

class Ujian extends Model
{
    use HasFactory;

    protected $fillable = [
        'judul', 'bab', 'bab_id', 'guru_id', 'periode_id', 'tanggal', 'durasi', 'status', 'token', 'token_expired_at', 'archived_at',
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
        return ! empty($this->archived_at);
    }

    /** Token acak 6 karakter dari alfabet tanpa huruf/angka mirip (O/0, I/1). */
    public static function tokenAcak(): string
    {
        return collect(range(1, 6))
            ->map(fn () => 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789'[random_int(0, 31)])
            ->implode('');
    }

    /**
     * Kedaluwarsa token baru (audit butir 15): akhir hari tanggal ujian,
     * minimal 12 jam dari sekarang agar ujian yang diaktifkan terlambat
     * atau tanpa tanggal tetap bisa dimasuki hari itu juga.
     */
    public function tokenKedaluwarsaBaru(): Carbon
    {
        $minimal = now()->addHours(12);
        if (! $this->tanggal) {
            return $minimal;
        }
        $akhirTanggal = Carbon::parse($this->tanggal)->endOfDay();

        return $akhirTanggal->gt($minimal) ? $akhirTanggal : $minimal;
    }

    /**
     * Token buatan guru wajib cukup kuat: 6 karakter huruf+angka,
     * campuran huruf dan angka, bukan pengulangan/urutan/tebakan umum.
     */
    public static function tokenCustomKuat(string $token): bool
    {
        $token = strtoupper(trim($token));
        if (! preg_match('/^[A-Z0-9]{6}$/', $token)) {
            return false;
        }
        if (! preg_match('/[A-Z]/', $token) || ! preg_match('/[0-9]/', $token)) {
            return false;
        }
        if (count(array_unique(str_split($token))) < 4) {
            return false;
        }
        $lemah = ['123456', '654321', 'ABC123', '123ABC', 'QWERTY', 'UJIAN1', 'SEKOLA', 'AAAAAA', '111111'];
        if (in_array($token, $lemah, true)) {
            return false;
        }
        // Urutan naik/turun penuh (mis. BCDEFG, 234567) mudah ditebak.
        $naik = $turun = true;
        for ($i = 1; $i < 6; $i++) {
            if (ord($token[$i]) !== ord($token[$i - 1]) + 1) {
                $naik = false;
            }
            if (ord($token[$i]) !== ord($token[$i - 1]) - 1) {
                $turun = false;
            }
        }

        return ! $naik && ! $turun;
    }

    public function generateToken()
    {
        $this->token = static::tokenAcak();
        $this->token_expired_at = $this->tokenKedaluwarsaBaru();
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
        if (Schema::hasColumn('soals', 'mode_essay')) {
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
        if (Schema::hasColumn('soals', 'mode_essay')) {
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
