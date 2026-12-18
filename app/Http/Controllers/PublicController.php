<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Komentar;
use App\Models\Setting;

class PublicController extends Controller
{
    public function index()
    {
        $limitSetting = Setting::where('key', 'komentar_homepage_limit')->first();
        $limit = max(1, min(50, $limitSetting ? (int)$limitSetting->value : 50));

        $komentars = Komentar::with('siswa.user')
            ->when(\Illuminate\Support\Facades\Schema::hasColumn('komentars', 'status'), fn ($q) => $q->where('status', 'disetujui'))
            ->latest()
            ->take($limit)
            ->get();
            
        // Statistik
        $stats = [
            'siswa' => \App\Models\Siswa::count(),
            'kelas' => \App\Models\Kelas::count(),
            'materi' => \App\Models\Materi::count(),
        ];

        // Artikel beranda dibatasi (audit butir 17): unggulan + daftar
        // ringkas; arsip lengkap ada di /artikel. Gambar Base64 artikel
        // lama tidak dimuat semua ke beranda.
        $artikels = \App\Models\Artikel::latest()->take(7)->get();

        return view('home', compact('komentars', 'stats', 'artikels'));
    }
}
