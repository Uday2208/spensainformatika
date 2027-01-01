<?php

namespace App\Support;

use App\Models\AuditLog;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

/**
 * Pencatat audit aksi penting. Aman sebelum migrasi audit_logs
 * dijalankan (diam-diam dilewati) dan tidak pernah menggagalkan
 * aksi utama hanya karena pencatatan gagal.
 */
class Audit
{
    public static function catat(string $aksi, ?string $objekType = null, $objekId = null, ?string $keterangan = null): void
    {
        try {
            if (! Schema::hasTable('audit_logs')) {
                return;
            }
            $user = auth()->user();
            AuditLog::create([
                'user_id' => $user?->id,
                'user_name' => $user?->name,
                'aksi' => $aksi,
                'objek_type' => $objekType,
                'objek_id' => $objekId !== null ? (int) $objekId : null,
                'keterangan' => $keterangan !== null ? mb_substr($keterangan, 0, 1000) : null,
                'ip' => request()?->ip(),
            ]);
        } catch (\Throwable $e) {
            // Audit tidak boleh menggagalkan aksi utama, tetapi
            // kegagalannya tidak boleh diam-diam (audit butir 23).
            Log::warning('Audit log gagal dicatat', [
                'aksi' => $aksi, 'error' => $e->getMessage(),
            ]);
        }
    }
}
