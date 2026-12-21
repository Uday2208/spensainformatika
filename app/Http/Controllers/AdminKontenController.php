<?php

namespace App\Http\Controllers;

use App\Models\Artikel;
use App\Models\Komentar;
use App\Models\Setting;
use App\Services\FileStorageService;
use App\Support\Audit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Konten admin: moderasi komentar dan artikel. Diekstrak dari
 * AdminController (anti-slop tahap 13) tanpa mengubah perilaku,
 * route, maupun nama route.
 */
class AdminKontenController extends Controller
{

    public function kelolaKomentar()
    {
        $komentars = Komentar::with(['siswa.user', 'siswa.kelas'])->latest()->paginate(50)->withQueryString();
        $limitSetting = Setting::where('key', 'komentar_homepage_limit')->first();
        $limit = $limitSetting ? $limitSetting->value : 50;

        return view('admin.kelola-komentar', compact('komentars', 'limit'));
    }

    public function destroyKomentar($id)
    {
        Komentar::findOrFail($id)->delete();
        Audit::catat('hapus_komentar', 'komentars', $id, 'Menghapus komentar siswa');
        return back()->with('success', 'Komentar siswa berhasil dihapus!');
    }

    public function moderasiKomentar($id, $status)
    {
        abort_unless(in_array($status, ['disetujui', 'ditolak', 'menunggu'], true), 404);
        abort_unless(Schema::hasColumn('komentars', 'status'), 404);
        $komentar = Komentar::findOrFail($id);
        $komentar->update(['status' => $status]);
        \Illuminate\Support\Facades\Cache::forget(PublicController::KUNCI_CACHE_BERANDA);
        Audit::catat('moderasi_komentar', 'komentars', $komentar->id, 'Komentar ' . $status);
        return back()->with('success', 'Komentar ' . $status . '.');
    }

    /**
     * Unduh backup database terenkripsi (audit butir 4): hanya POST,
     * wajib konfirmasi password admin, route di-throttle, dan file
     * yang diunduh terenkripsi APP_KEY (.json.gz.enc).
     */

    // ==========================================
    // MANAJEMEN ARTIKEL WEB
    // ==========================================
    public function artikel()
    {
        $artikels = Artikel::latest()->paginate(15);
        return view('admin.artikel', compact('artikels'));
    }

    public function storeArtikel(Request $request)
    {
        $request->validate([
            'judul' => 'required|string|max:255',
            'konten' => 'required|string|max:20000',
            // Batas gambar Base64 di database (audit butir 16).
            'gambar' => 'nullable|array|max:5',
            'gambar.*' => 'image|mimes:jpeg,png,jpg,gif|max:2048'
        ]);

        $gambarPaths = [];
        if ($request->hasFile('gambar')) {
            foreach ($request->file('gambar') as $file) {
                $gambarPaths[] = FileStorageService::upload($file, 'artikels');
            }
        }

        $artikelBaru = Artikel::create([
            'judul' => $request->judul,
            'konten' => $request->konten,
            'gambar' => !empty($gambarPaths) ? $gambarPaths : null
        ]);
        Audit::catat('tambah_artikel', 'artikels', $artikelBaru->id, 'Menerbitkan artikel ' . $artikelBaru->judul);

        return back()->with('success', 'Artikel berhasil diterbitkan!');
    }

    public function updateArtikel(Request $request, $id)
    {
        $request->validate([
            'judul' => 'required|string|max:255',
            'konten' => 'required|string|max:20000',
            // Batas gambar Base64 di database (audit butir 16).
            'gambar' => 'nullable|array|max:5',
            'gambar.*' => 'image|mimes:jpeg,png,jpg,gif|max:2048'
        ]);

        $artikel = Artikel::findOrFail($id);

        $gambarPaths = $artikel->gambar ?? [];
        if ($request->hasFile('gambar')) {
            if (!empty($gambarPaths) && is_array($gambarPaths)) {
                foreach ($gambarPaths as $oldGbr) {
                    FileStorageService::delete($oldGbr, 'artikels');
                }
            }
            $gambarPaths = [];
            foreach ($request->file('gambar') as $file) {
                $gambarPaths[] = FileStorageService::upload($file, 'artikels');
            }
        }

        $artikel->update([
            'judul' => $request->judul,
            'konten' => $request->konten,
            'gambar' => !empty($gambarPaths) ? $gambarPaths : null
        ]);
        Audit::catat('ubah_artikel', 'artikels', $artikel->id, 'Mengubah artikel ' . $artikel->judul);

        return back()->with('success', 'Artikel berhasil diperbarui!');
    }

    public function destroyArtikel($id)
    {
        $artikel = Artikel::findOrFail($id);
        if (!empty($artikel->gambar) && is_array($artikel->gambar)) {
            foreach ($artikel->gambar as $gbr) {
                FileStorageService::delete($gbr, 'artikels');
            }
        }
        $judulArtikel = $artikel->judul;
        $artikel->delete();
        \Illuminate\Support\Facades\Cache::forget(PublicController::KUNCI_CACHE_BERANDA);
        Audit::catat('hapus_artikel', 'artikels', $id, 'Menghapus artikel ' . $judulArtikel);

        return back()->with('success', 'Artikel berhasil dihapus!');
    }
}
