<?php

namespace App\Http\Controllers;

use App\Models\PeriodeAkademik;
use App\Models\Setting;
use App\Services\CloudinaryStorage;
use App\Services\FileStorageService;
use App\Services\MigrasiGambarCloudinary;
use App\Services\NisnService;
use App\Support\Audit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

/**
 * Pengaturan website admin. Diekstrak dari AdminController
 * (anti-slop tahap 9) tanpa mengubah perilaku, route, maupun nama route.
 */
class AdminPengaturanController extends Controller
{
    // ==========================================
    // PENGATURAN WEBSITE
    // ==========================================
    public function pengaturan()
    {
        $settings = Setting::pluck('value', 'key')->toArray();
        // Satu sumber API key: hanya setting terenkripsi di Pengaturan ini.
        $ai_key_terisi = !empty($settings['gemini_api_key'] ?? null);
        unset($settings['gemini_api_key']);
        // Database produksi bisa tertinggal satu migrasi dari kode yang ter-deploy.
        // Halaman ini tidak boleh crash karenanya: tampilkan peringatan ramah
        // dan tombol pembaruan, bukan halaman error teknis.
        $periode_tabel_ada = Schema::hasTable('periode_akademiks');
        $daftar_periode = collect();
        $periode_aktif = null;
        if ($periode_tabel_ada) {
            try {
                $daftar_periode = PeriodeAkademik::orderByDesc('tahun_ajaran')->orderBy('semester')->get();
                $periode_aktif = PeriodeAkademik::aktif();
            } catch (\Throwable $e) {
                Log::error('Pengaturan: gagal membaca periode akademik', ['error' => $e->getMessage()]);
                $periode_tabel_ada = false;
            }
        }
        $nisn_kolom_ada = Schema::hasTable('siswas') && Schema::hasColumn('siswas', 'nisn');
        // Tombol juga harus muncul bila kolom nisn sudah ada tetapi isinya
        // belum semua NISN (migrasi NISN sempat berhenti di tengah).
        $nisn_belum_selaras = false;
        if ($nisn_kolom_ada) {
            try {
                $nisn_belum_selaras = DB::table('siswas')
                    ->join('users', 'users.id', '=', 'siswas.user_id')
                    ->where('users.role', 'siswa')
                    ->whereRaw("users.username REGEXP '^[0-9]{10}$'")
                    ->whereColumn('siswas.nisn', '!=', 'users.username')
                    ->exists();
            } catch (\Throwable $e) {
                Log::error('Pengaturan: gagal memeriksa keselarasan NISN', ['error' => $e->getMessage()]);
            }
        }
        // Password = NISN diproses bertahap per klik (bcrypt per siswa),
        // jadi tombol tetap muncul selama masih ada sisa yang belum diproses.
        $sisa_password_nisn = 0;
        try {
            $sisa_password_nisn = NisnService::sisaPasswordNisn();
        } catch (\Throwable $e) {
            Log::error('Pengaturan: gagal memeriksa sisa password NISN', ['error' => $e->getMessage()]);
        }
        $jk_kolom_ada = Schema::hasTable('siswas') && Schema::hasColumn('siswas', 'jenis_kelamin');
        $wali_tabel_ada = Schema::hasTable('wali_kelas');
        $tugas_periode_kolom_ada = Schema::hasTable('tugas') && Schema::hasColumn('tugas', 'periode_id');
        $ujian_arsip_kolom_ada = Schema::hasTable('ujians') && Schema::hasColumn('ujians', 'archived_at');
        $mode_essay_kolom_ada = Schema::hasTable('soals') && Schema::hasColumn('soals', 'mode_essay');
        $rubrik_essay_kolom_ada = Schema::hasTable('soals') && Schema::hasColumn('soals', 'poin_wajib');
        $tahap2_ada = Schema::hasTable('audit_logs') && Schema::hasColumn('absensis', 'sumber') && Schema::hasColumn('siswas', 'deleted_at');
        $moderasi_komentar_ada = Schema::hasTable('komentars') && Schema::hasColumn('komentars', 'status');
        $anak_bermasalah_ada = Schema::hasTable('anak_bermasalahs');
        $daftar_nilai_ada = Schema::hasTable('tujuan_pembelajarans') && Schema::hasTable('nilai_formatifs')
            && Schema::hasTable('nilai_sumatif_lingkups') && Schema::hasTable('nilai_sumatif_akhirs')
            && Schema::hasColumn('babs', 'periode_id');
        $latihan_sheet_ada = Schema::hasTable('latihan_sheet_pengaturans')
            && Schema::hasTable('latihan_sheet_soal_kelas') && Schema::hasTable('latihan_sheet_kelompok_kelas')
            && Schema::hasTable('latihan_sheet_progres')
            && Schema::hasTable('latihan_sheet_soal_gurus')
            && Schema::hasColumn('latihan_sheet_soal_gurus', 'bawaan_kode');
        $wajib_ganti_password_ada = Schema::hasColumn('users', 'must_change_password');
        $sesi_aktif_ujian_ada = Schema::hasTable('hasil_ujians') && Schema::hasColumn('hasil_ujians', 'sesi_aktif');
        $pembaruan_perlu = !$sesi_aktif_ujian_ada || !$wajib_ganti_password_ada || !$periode_tabel_ada || !$nisn_kolom_ada || !$jk_kolom_ada || !$wali_tabel_ada || !$tugas_periode_kolom_ada || !$ujian_arsip_kolom_ada || !$mode_essay_kolom_ada || !$rubrik_essay_kolom_ada || !$tahap2_ada || !$moderasi_komentar_ada || !$anak_bermasalah_ada || !$daftar_nilai_ada || !$latihan_sheet_ada || $nisn_belum_selaras || $sisa_password_nisn > 0;
        $cloudinary_terkonfigurasi = CloudinaryStorage::terkonfigurasi();
        try { $gambar_base64_sisa = MigrasiGambarCloudinary::sisa(); } catch (\Throwable) { $gambar_base64_sisa = 0; }
        return view('admin.pengaturan', compact('settings', 'daftar_periode', 'periode_aktif', 'periode_tabel_ada', 'nisn_kolom_ada', 'pembaruan_perlu', 'sisa_password_nisn', 'ai_key_terisi', 'cloudinary_terkonfigurasi', 'gambar_base64_sisa'));
    }

    /** Pindahkan gambar base64 lama ke Cloudinary, bertahap per klik. */
    public function migrasiGambarCloudinary()
    {
        if (!CloudinaryStorage::terkonfigurasi()) {
            return back()->withErrors(['cloudinary' => 'Cloudinary belum terkonfigurasi. Isi CLOUDINARY_CLOUD_NAME, CLOUDINARY_API_KEY, dan CLOUDINARY_API_SECRET di Vercel Environment Variables (Production), redeploy, lalu tekan tombol ini lagi. Gambar lama tetap aman sebagai data URI.']);
        }
        $hasil = MigrasiGambarCloudinary::jalankan(20);
        Audit::catat('migrasi_gambar_cloudinary', null, null, "Berhasil {$hasil['berhasil']}, gagal {$hasil['gagal']}, sisa {$hasil['sisa']}");
        $pesan = "Migrasi gambar ke Cloudinary: {$hasil['berhasil']} berhasil, {$hasil['gagal']} gagal, sisa base64 {$hasil['sisa']}."
            . ($hasil['sisa'] > 0 ? ' Tekan tombol lagi untuk melanjutkan.' : ' Semua gambar lama sudah di object storage.');
        return back()->with($hasil['gagal'] > 0 ? 'error' : 'success', $pesan);
    }

    /**
     * Jalankan migrasi database yang tertinggal, khusus admin.
     * Deploy Vercel tidak menjalankan migrasi, jadi admin menjalankannya
     * sekali dari sini setelah deploy. Migrasi bersifat menambah kolom/tabel.
     */
    public function jalankanPembaruanDatabase()
    {
        // Jalankan HANYA migrasi Desember 2026. Migrasi awal (0001-0006)
        // tabelnya sudah ada di produksi tetapi tidak tercatat di tabel
        // migrations, sehingga `migrate` penuh gagal di migrasi pertama
        // ("table already exists") sebelum mencapai migrasi baru dan
        // tombol terasa tidak bereaksi. Kedua migrasi ini idempoten.
        $paths = [
            'database/migrations/2026_12_17_000000_periode_akademik_master_bab_dan_pemilik_ujian.php',
            'database/migrations/2026_12_17_100000_indeks_optimasi_laporan.php',
            'database/migrations/2026_12_17_200000_nis_menjadi_nisn.php',
            'database/migrations/2026_12_17_210000_perbaiki_isi_nisn.php',
            'database/migrations/2026_12_17_220000_password_nisn_bertahap.php',
            'database/migrations/2026_12_17_230000_struktur_data_siswa_jk_ttl.php',
            'database/migrations/2026_12_17_240000_wali_kelas_dan_hari_libur.php',
            'database/migrations/2026_12_17_250000_periode_pada_tugas.php',
            'database/migrations/2026_12_17_260000_arsip_ujian.php',
            'database/migrations/2026_12_17_270000_mode_essay_pada_soal.php',
            'database/migrations/2026_12_17_280000_rubrik_kunci_essay_pada_soal.php',
            'database/migrations/2026_12_17_290000_pisah_presensi_soft_delete_audit_log.php',
            'database/migrations/2026_12_17_300000_moderasi_komentar.php',
            'database/migrations/2026_12_18_000000_anak_bermasalah_manual.php',
            'database/migrations/2026_12_18_010000_nilai_formatif_sumatif_sas.php',
            'database/migrations/2026_12_18_020000_latihan_sheet_kelas7.php',
            'database/migrations/2026_12_18_030000_latihan_sheet_soal_guru.php',
            'database/migrations/2026_12_18_040000_latihan_sheet_soal_tanpa_kelas_tujuan.php',
            'database/migrations/2026_12_18_050000_latihan_sheet_soal_bawaan_per_guru.php',
            'database/migrations/2026_12_18_060000_latihan_sheet_tabel_fleksibel.php',
            'database/migrations/2026_12_18_070000_wajib_ganti_password_guru_admin.php',
            'database/migrations/2026_12_18_080000_sesi_aktif_ujian_siswa.php',
            'database/migrations/2026_12_19_010000_lingkup_materi_manual_per_periode.php',
            'database/migrations/2026_12_19_020000_settings_value_longtext.php',
        ];
        // Kembali ke kartu Tahun Ajaran agar pesan hasil terlihat di
        // dekat tombol, bukan hanya flash di puncak halaman.
        $kembali = redirect()->to(route('admin.pengaturan') . '#tahun-ajaran');
        try {
            foreach ($paths as $path) {
                $exit = Artisan::call('migrate', ['--force' => true, '--path' => $path, '--realpath' => false]);
                $output = trim(Artisan::output());
                Log::info('Pembaruan database dari admin', ['path' => $path, 'exit' => $exit, 'output' => mb_substr($output, 0, 500)]);
                if ($exit !== 0) {
                    return $kembali->withErrors(['pembaruan' => 'Pembaruan database gagal (' . basename($path) . '): ' . mb_substr($output !== '' ? $output : 'exit code ' . $exit, 0, 300)]);
                }
            }
        } catch (\Throwable $e) {
            Log::error('Pembaruan database dari admin gagal', ['error' => $e->getMessage()]);
            return $kembali->withErrors(['pembaruan' => 'Pembaruan database gagal: ' . mb_substr($e->getMessage(), 0, 300)]);
        }
        if (!Schema::hasTable('periode_akademiks') || !Schema::hasColumn('siswas', 'nisn')) {
            return $kembali->withErrors(['pembaruan' => 'Pembaruan selesai tetapi tabel periode atau kolom NISN belum terbentuk. Hubungi pengelola teknis.']);
        }
        // Password = NISN: satu bcrypt per siswa, ratusan siswa sekaligus
        // membuat request timeout (504). Proses sebagian dalam anggaran
        // waktu; sisanya dilanjutkan klik berikutnya sampai habis.
        Audit::catat('pembaruan_database', null, null, 'Menjalankan Pembaruan Database');
        $hasil = NisnService::prosesPasswordNisnBertahap(20.0);
        if ($hasil['sisa'] > 0) {
            return $kembali->with('success', "Pembaruan database berjalan bertahap: {$hasil['diproses']} password siswa disamakan dengan NISN pada klik ini, masih tersisa {$hasil['sisa']} siswa. Tekan tombol Jalankan Pembaruan Database lagi untuk melanjutkan sampai selesai.");
        }
        return $kembali->with('success', 'Pembaruan database berhasil. Tahun ajaran, semester, dan NISN siswa sekarang berlaku. Username dan password login siswa adalah NISN.');
    }

    /** Buat/aktifkan tahun ajaran + semester. Data lama tidak dipindah. */
    public function storePeriodeAkademik(Request $request)
    {
        if (!Schema::hasTable('periode_akademiks')) {
            return back()->withErrors(['pembaruan' => 'Database belum diperbarui. Jalankan tombol Pembaruan Database di halaman Pengaturan terlebih dahulu.']);
        }
        $request->validate([
            'tahun_ajaran' => ['required', 'regex:/^\d{4}\/\d{4}$/'],
            'semester' => 'required|in:ganjil,genap',
        ], [
            'tahun_ajaran.regex' => 'Format tahun ajaran contoh: 2026/2027',
        ]);

        \Illuminate\Support\Facades\DB::transaction(function () use ($request) {
            PeriodeAkademik::query()->update(['is_aktif' => false]);
            PeriodeAkademik::updateOrCreate(
                ['tahun_ajaran' => $request->tahun_ajaran, 'semester' => $request->semester],
                ['is_aktif' => true]
            );
        });

        Audit::catat('ubah_periode_aktif', 'periode_akademiks', null, 'Periode aktif ' . $request->tahun_ajaran . ' ' . $request->semester);
        return back()->with('success', 'Periode aktif: ' . $request->tahun_ajaran . ' semester ' . $request->semester . '. Presensi, nilai, jurnal, dan ujian baru masuk periode ini.');
    }

    public function storePengaturan(Request $request)
    {
        $request->validate([
            'app_name'    => 'nullable|string|max:255',
            'app_subname' => 'nullable|string|max:255',
            'app_logo'    => 'nullable|image|mimes:png,jpg,jpeg|max:2048',
        ]);

        if ($request->hasFile('app_logo')) {
            try {
                // Logo disimpan sebagai data URI di settings.value. Kolom
                // lama bertipe TEXT (maks ~64 KB) dan runtime Vercel tidak
                // punya ekstensi GD, jadi kompresi server tidak berjalan
                // dan logo besar membuat query gagal ("Terjadi gangguan").
                // Pastikan kolom LONGTEXT sebelum menyimpan, tanpa
                // menunggu tombol Pembaruan Database ditekan.
                try {
                    $tipe = DB::selectOne(
                        "SELECT DATA_TYPE AS tipe FROM information_schema.COLUMNS
                         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'settings' AND COLUMN_NAME = 'value'"
                    );
                    if ($tipe && strtolower((string) $tipe->tipe) !== 'longtext') {
                        DB::statement('ALTER TABLE settings MODIFY value LONGTEXT NULL');
                    }
                } catch (\Throwable $e) {
                    Log::warning('Pengaturan: gagal memastikan settings.value LONGTEXT', ['error' => $e->getMessage()]);
                }

                $oldLogo = Setting::where('key', 'app_logo')->first()?->value;
                $logoFileName = \App\Services\FileStorageService::upload($request->file('app_logo'), 'logo');

                Setting::updateOrCreate(
                    ['key' => 'app_logo'],
                    ['value' => $logoFileName]
                );
                if ($oldLogo && $oldLogo !== $logoFileName && !str_starts_with($oldLogo, 'data:image')) {
                    \App\Services\FileStorageService::delete($oldLogo, 'logo');
                }
                Setting::lupakanCachePublik();
            } catch (\Throwable $e) {
                Log::error('Pengaturan: gagal menyimpan logo', ['error' => $e->getMessage()]);
                return back()->withInput()->withErrors([
                    'app_logo' => 'Logo gagal disimpan. Coba gambar PNG yang lebih kecil, atau tekan Jalankan Pembaruan Database di halaman ini lalu ulangi.',
                ]);
            }
        }

        if ($request->filled('app_name')) {
            Setting::updateOrCreate(
                ['key' => 'app_name'],
                ['value' => $request->app_name]
            );
        }

        if ($request->filled('app_subname')) {
            Setting::updateOrCreate(
                ['key' => 'app_subname'],
                ['value' => $request->app_subname]
            );
        }

        Setting::lupakanCachePublik();
        Audit::catat('ubah_pengaturan_web', 'settings', null, 'Mengubah pengaturan aplikasi/logo');

        return back()->with('success', 'Pengaturan aplikasi berhasil diperbarui!');
    }

    public function updateSettingKkm(Request $request)
    {
        $request->validate([
            'kkm_nilai' => 'required|numeric|min:0|max:100',
        ]);

        Setting::updateOrCreate(
            ['key' => 'kkm_nilai'],
            ['value' => $request->kkm_nilai]
        );
        Setting::lupakanCachePublik();
        Audit::catat('ubah_setting_kkm', 'settings', null, 'KKM diubah menjadi ' . $request->kkm_nilai);

        return back()->with('success', 'Nilai KKM berhasil diperbarui!');
    }

    public function updateSettingKomentar(Request $request)
    {
        $request->validate([
            'komentar_homepage_limit' => 'required|integer|min:1|max:500',
        ]);

        Setting::updateOrCreate(
            ['key' => 'komentar_homepage_limit'],
            ['value' => $request->komentar_homepage_limit]
        );
        Setting::lupakanCachePublik();
        Audit::catat('ubah_setting_komentar', 'settings', null, 'Batas komentar beranda diubah menjadi ' . $request->komentar_homepage_limit);

        return back()->with('success', 'Pengaturan komentar berhasil diperbarui!');
    }

    public function updateSettingAi(Request $request)
    {
        $request->validate(['gemini_api_key' => 'nullable|string|max:255']);
        if ($request->boolean('hapus_gemini_api_key')) {
            Setting::where('key', 'gemini_api_key')->delete();
            Setting::lupakanCachePublik();
            Audit::catat('hapus_api_key_gemini', 'settings', null, 'API key Gemini dihapus dari Pengaturan');
            return back()->with('success', 'API key Gemini dihapus. Koreksi essay AI nonaktif sampai key baru diisi.');
        }
        if (!$request->filled('gemini_api_key')) {
            return back()->withErrors(['gemini_api_key' => 'Isi API key Gemini terlebih dahulu (gratis dari Google AI Studio).']);
        }
        Setting::updateOrCreate(['key' => 'gemini_api_key'],
            ['value' => \Illuminate\Support\Facades\Crypt::encryptString(trim($request->gemini_api_key))]);
        Setting::lupakanCachePublik();
        Audit::catat('ubah_api_key_gemini', 'settings', null, 'API key Gemini diganti di Pengaturan (nilai tidak dicatat)');
        return back()->with('success', 'API key Gemini tersimpan terenkripsi dan langsung berlaku. Koreksi essay AI siap dipakai.');
    }

    // ==========================================
    // MODERASI KOMENTAR
    // ==========================================
}
