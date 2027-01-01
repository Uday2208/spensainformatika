<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Schema;

/**
 * Soft delete yang aman sebelum migrasi deleted_at dijalankan admin.
 *
 * Trait SoftDeletes bawaan selalu menyaring deleted_at, sehingga deploy
 * kode sebelum Pembaruan Database akan membuat query (termasuk login)
 * error karena kolom belum ada. Trait ini hanya mengaktifkan penyaringan
 * dan perilaku arsip bila kolomnya sudah ada; sebelumnya delete()
 * berperilaku seperti lama.
 */
trait ArsipAman
{
    protected static array $arsipKolomAda = [];

    public static function kolomArsipAda(): bool
    {
        $tabel = (new static)->getTable();
        if (! array_key_exists($tabel, static::$arsipKolomAda)) {
            try {
                static::$arsipKolomAda[$tabel] = Schema::hasColumn($tabel, 'deleted_at');
            } catch (\Throwable $e) {
                static::$arsipKolomAda[$tabel] = false;
            }
        }

        return static::$arsipKolomAda[$tabel];
    }

    protected static function bootArsipAman(): void
    {
        static::addGlobalScope('arsip', function (Builder $query) {
            if (static::kolomArsipAda()) {
                $query->whereNull($query->getModel()->getTable().'.deleted_at');
            }
        });

        static::deleting(function ($model) {
            if (! static::kolomArsipAda() || $model->forceDeleting ?? false) {
                return true;
            }
            if (is_null($model->deleted_at)) {
                $model->deleted_at = now();
                $model->saveQuietly();
            }

            return false; // batalkan hapus permanen; data menjadi arsip
        });
    }

    public function scopeWithTrashed(Builder $query): Builder
    {
        return $query->withoutGlobalScope('arsip');
    }

    public function scopeOnlyTrashed(Builder $query): Builder
    {
        $query->withoutGlobalScope('arsip');
        if (static::kolomArsipAda()) {
            $query->whereNotNull($query->getModel()->getTable().'.deleted_at');
        } else {
            $query->whereRaw('1 = 0');
        }

        return $query;
    }

    public function trashed(): bool
    {
        return static::kolomArsipAda() && ! is_null($this->deleted_at ?? null);
    }

    public function restore(): bool
    {
        if (! static::kolomArsipAda()) {
            return false;
        }
        $this->deleted_at = null;

        return $this->save();
    }

    public function forceDelete(): ?bool
    {
        $this->forceDeleting = true;
        try {
            return $this->delete();
        } finally {
            $this->forceDeleting = false;
        }
    }
}
