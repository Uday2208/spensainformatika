<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Artikel;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Cache;

class ArtikelController extends Controller
{
    /**
     * Menampilkan daftar semua artikel.
     */
    public function index(\Illuminate\Http\Request $request)
    {
        // Cache 5 menit per halaman; dibuang saat artikel berubah
        // (lihat Artikel::booted). Menghemat 2 query paginasi/kunjungan.
        $halaman = max(1, (int) $request->query('page', 1));
        $artikels = Cache::remember('artikel_index_p' . $halaman, 300, fn () => Artikel::latest()
            ->select(['id', 'judul', 'slug', 'konten', 'gambar', 'created_at', 'updated_at'])
            ->paginate(9));
        return view('artikel.index', compact('artikels'));
    }

    /**
     * Menampilkan detail artikel berdasarkan slug.
     */
    public function show($slug)
    {
        // Cache 5 menit per slug; dibuang saat artikel berubah.
        // Cek kolom slug di-cache 1 jam agar tidak query skema tiap kunjungan.
        $data = Cache::remember('artikel_show_' . $slug, 300, function () use ($slug) {
            $artikel = null;
            $kolomSlugAda = Cache::remember('skema_artikels_slug', 3600,
                fn () => Schema::hasColumn('artikels', 'slug'));
            if ($kolomSlugAda) {
                $artikel = Artikel::where('slug', $slug)->first();
            }
            if (!$artikel && is_numeric($slug)) {
                $artikel = Artikel::find($slug);
            }
            if (!$artikel) {
                return null;
            }
            $artikelLainnya = Artikel::where('id', '!=', $artikel->id)
                ->latest()
                ->take(3)
                ->get(['id', 'judul', 'slug', 'konten', 'gambar', 'created_at', 'updated_at']);
            return compact('artikel', 'artikelLainnya');
        });

        if (!$data) {
            Cache::forget('artikel_show_' . $slug);
            abort(404, 'Artikel tidak ditemukan');
        }

        return view('artikel.detail', $data);
    }
}
