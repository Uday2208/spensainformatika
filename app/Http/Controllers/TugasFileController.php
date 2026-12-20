<?php

namespace App\Http\Controllers;

use App\Models\Tugas;
use App\Services\FileStorageService;
use Illuminate\Http\Request;

/**
 * Unduh file tugas lewat rute terotorisasi, agar daftar tugas tidak
 * perlu memuat kolom file_tugas (bisa data URI base64 besar) dari database.
 */
class TugasFileController extends Controller
{
    public function __invoke(Request $request, int $id)
    {
        $tugas = Tugas::findOrFail($id);
        $user = $request->user();
        $boleh = $user->role === 'admin'
            || ($user->role === 'guru' && (int) $tugas->guru_id === (int) $user->id);
        if (!$boleh && $user->role === 'siswa') {
            $siswa = $user->siswa;
            $boleh = $siswa && (
                (int) $tugas->siswa_id === (int) $siswa->id
                || $tugas->siswas()->where('siswas.id', $siswa->id)->exists()
                || (int) $tugas->kelas_id === (int) $siswa->kelas_id
                || $tugas->kelases()->where('kelas.id', $siswa->kelas_id)->exists()
            );
        }
        abort_unless($boleh, 403);
        abort_if(empty($tugas->file_tugas), 404);

        $nilai = (string) $tugas->file_tugas;
        if (str_starts_with($nilai, 'data:')) {
            $koma = strpos($nilai, ',');
            $meta = $koma === false ? '' : substr($nilai, 5, $koma - 5);
            $mime = explode(';', $meta)[0] ?: 'application/octet-stream';
            $isi = $koma === false ? '' : base64_decode(substr($nilai, $koma + 1), true);
            abort_if($isi === false || $isi === '', 404);
            $ekstensi = match ($mime) {
                'application/pdf' => 'pdf',
                'image/png' => 'png',
                'image/jpeg' => 'jpg',
                default => 'bin',
            };
            return response($isi, 200, [
                'Content-Type' => $mime,
                'Content-Disposition' => 'attachment; filename="file-tugas-' . $tugas->id . '.' . $ekstensi . '"',
                'X-Content-Type-Options' => 'nosniff',
            ]);
        }
        return redirect()->away(FileStorageService::url($nilai, 'tugas'));
    }
}
