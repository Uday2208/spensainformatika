<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

class PeriodeAkademik extends Model
{
    protected $table = 'periode_akademiks';

    protected $fillable = ['tahun_ajaran', 'semester', 'is_aktif'];

    protected $casts = ['is_aktif' => 'boolean'];

    public function label(): string
    {
        return $this->tahun_ajaran.' - Semester '.ucfirst($this->semester);
    }

    /** Periode berjalan menurut kalender akademik Indonesia. */
    public static function berjalan(): array
    {
        $now = now();
        if ($now->month >= 7) {
            return [$now->year.'/'.($now->year + 1), 'ganjil'];
        }

        return [($now->year - 1).'/'.$now->year, 'genap'];
    }

    protected static function booted(): void
    {
        $lupa = fn () => Cache::forget('periode_aktif') || Cache::forget('daftar_periode');
        static::saved($lupa);
        static::deleted($lupa);
    }

    public static function daftar()
    {
        if (! Schema::hasTable('periode_akademiks')) {
            return collect();
        }

        return Cache::remember('daftar_periode', 300, fn () => static::orderByDesc('tahun_ajaran')->orderBy('semester')->get());
    }

    /** Periode aktif; dibuat otomatis dari kalender bila belum ada. */
    public static function aktif(): ?self
    {
        if (! Schema::hasTable('periode_akademiks')) {
            return null;
        }
        $aktif = Cache::remember('periode_aktif', 300, fn () => static::where('is_aktif', true)->first());
        if ($aktif) {
            return $aktif;
        }
        [$tahun, $semester] = static::berjalan();

        return static::updateOrCreate(
            ['tahun_ajaran' => $tahun, 'semester' => $semester],
            ['is_aktif' => true]
        );
    }

    public static function aktifId(): ?int
    {
        return static::aktif()?->id;
    }

    /**
     * Periode menurut tanggal kejadian (Juli-Desember ganjil,
     * Januari-Juni genap), agar mengedit presensi tanggal lama tidak
     * memindahkan baris ke periode aktif baru. Bila periode tanggal itu
     * belum dibuat admin, pakai periode aktif.
     */
    public static function untukTanggal($tanggal): ?int
    {
        if (! Schema::hasTable('periode_akademiks')) {
            return null;
        }
        $tgl = Carbon::parse($tanggal);
        if ($tgl->month >= 7) {
            [$tahun, $semester] = [$tgl->year.'/'.($tgl->year + 1), 'ganjil'];
        } else {
            [$tahun, $semester] = [($tgl->year - 1).'/'.$tgl->year, 'genap'];
        }
        $periode = static::where('tahun_ajaran', $tahun)->where('semester', $semester)->first();

        return $periode?->id ?? static::aktifId();
    }
}
