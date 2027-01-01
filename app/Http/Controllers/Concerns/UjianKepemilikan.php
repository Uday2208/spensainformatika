<?php

namespace App\Http\Controllers\Concerns;

use App\Models\Ujian;
use App\Support\Audit;
use Illuminate\Support\Facades\Schema;

/**
 * Kepemilikan dan arsip ujian guru. Diekstrak dari UjianController
 * (anti-slop tahap 8) tanpa mengubah perilaku.
 */
trait UjianKepemilikan
{
    protected function kelasIdsGuru(): array
    {
        return auth()->user()->kelasMengajar()->pluck('kelas.id')->map(fn ($i) => (int) $i)->all();
    }

    /** Ujian milik guru login; ujian lama tanpa pemilik hanya untuk guru kelas targetnya. */
    protected function assertPemilik(Ujian $ujian): void
    {
        if ($ujian->guru_id) {
            if ((int) $ujian->guru_id !== (int) auth()->id()) {
                abort(403, 'Ujian ini milik guru lain.');
            }

            return;
        }
        $kelasTarget = $ujian->kelasList()->pluck('kelas.id')->map(fn ($i) => (int) $i)->all();
        if (! empty($kelasTarget) && empty(array_intersect($kelasTarget, $this->kelasIdsGuru()))) {
            abort(403, 'Ujian ini bukan untuk kelas ampuan Anda.');
        }
    }

    /**
     * Ujian lama tanpa pemilik (audit butir 21): guru kelas target yang
     * pertama mengubah/mengaktifkan/mengakhiri menjadi pemiliknya,
     * sesudah itu guru lain tidak bisa lagi menimpanya. Tercatat audit.
     */
    protected function klaimBilaTanpaPemilik(Ujian $ujian): void
    {
        if (! $ujian->guru_id) {
            $ujian->update(['guru_id' => auth()->id()]);
            Audit::catat('klaim_ujian_tanpa_pemilik', 'ujians', $ujian->id,
                'Ujian lama tanpa pemilik kini milik guru ini');
        }
    }

    protected function scopeMilik($query)
    {
        $kelasIds = $this->kelasIdsGuru();

        return $query->where(function ($q) use ($kelasIds) {
            $q->where('guru_id', auth()->id())
                ->orWhere(function ($q2) use ($kelasIds) {
                    $q2->whereNull('guru_id')->where(function ($q3) use ($kelasIds) {
                        $q3->whereDoesntHave('kelasList')
                            ->orWhereHas('kelasList', fn ($qk) => $qk->whereIn('kelas.id', $kelasIds));
                    });
                });
        });
    }

    protected function kolomArsipAda(): bool
    {
        return Schema::hasTable('ujians') && Schema::hasColumn('ujians', 'archived_at');
    }

    /** Sembunyikan arsip secara bawaan; filter arsip hanya menampilkan arsip. */
    protected function filterArsip($query, bool $arsip)
    {
        if (! $this->kolomArsipAda()) {
            return $arsip ? $query->whereRaw('1 = 0') : $query;
        }

        return $arsip
            ? $query->whereNotNull('ujians.archived_at')
            : $query->whereNull('ujians.archived_at');
    }

    protected function assertKelasAmpuanList(array $kelasIds): void
    {
        foreach ($kelasIds as $kid) {
            if (! in_array((int) $kid, $this->kelasIdsGuru(), true)) {
                abort(403, 'Ada kelas di luar kelas ampuan Anda.');
            }
        }
    }
}
