<?php

namespace App\Http\Controllers;

use App\Models\Artikel;
use App\Models\Kelas;
use App\Models\Komentar;
use App\Models\Materi;
use App\Models\Setting;
use App\Models\Siswa;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

class PublicController extends Controller
{
    public const KUNCI_CACHE_BERANDA = 'beranda_publik';

    public function index()
    {
        // Data beranda di-cache 5 menit (audit Ajeng 7): TTFB publik
        // >1 detik karena 6 query tiap kunjungan. Cache dibuang saat
        // artikel/komentar berubah; presensi tidak ikut di-cache.
        $data = Cache::remember(self::KUNCI_CACHE_BERANDA, 300, function () {
            $limitSetting = Setting::where('key', 'komentar_homepage_limit')->first();
            $limit = max(1, min(50, $limitSetting ? (int) $limitSetting->value : 50));

            return [
                'komentars' => Komentar::with('siswa.user')
                    ->when(Schema::hasColumn('komentars', 'status'), fn ($q) => $q->where('status', 'disetujui'))
                    ->latest()->take($limit)->get(),
                'stats' => [
                    'siswa' => Siswa::count(),
                    'kelas' => Kelas::count(),
                    'materi' => Materi::count(),
                ],
                'artikels' => Artikel::latest()->take(7)->get(),
            ];
        });

        return view('home', $data);
    }
}
