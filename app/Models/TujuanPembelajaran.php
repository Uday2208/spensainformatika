<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

/** Tujuan Pembelajaran (TP) dalam satu Lingkup Materi (bab master). */
class TujuanPembelajaran extends Model
{
    protected $fillable = ['bab_id', 'periode_id', 'guru_id', 'nama', 'urutan'];

    public static function tabelAda(): bool
    {
        return Schema::hasTable('tujuan_pembelajarans')
            && Schema::hasTable('nilai_formatifs')
            && Schema::hasTable('nilai_sumatif_lingkups')
            && Schema::hasTable('nilai_sumatif_akhirs');
    }

    public function bab()
    {
        return $this->belongsTo(Bab::class);
    }

    public function nilaiFormatifs()
    {
        return $this->hasMany(NilaiFormatif::class);
    }
}
