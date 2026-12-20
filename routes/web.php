<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\PublicController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\AdminPengaturanController;
use App\Http\Controllers\AdminKontenController;
use App\Http\Controllers\GuruController;
use App\Http\Controllers\WaliKelasController;
use App\Http\Controllers\TugasGuruController;
use App\Http\Controllers\JurnalController;
use App\Http\Controllers\SiswaController;
use App\Http\Controllers\UjianController;
use App\Http\Controllers\HasilUjianController;
use App\Http\Controllers\UjianSiswaController;
use App\Http\Controllers\ArtikelController;
use App\Http\Controllers\AiKoreksiController;
use App\Http\Controllers\DaftarNilaiController;
use App\Http\Controllers\LatihanSheetController;
use App\Http\Controllers\LatihanSheetSiswaController;
use App\Http\Controllers\PwaController;
use App\Http\Controllers\TugasFileController;

// PWA Spensa Informatika (ikon logo SMP 1 Sumedang, layar penuh)
Route::get('/manifest.webmanifest', [PwaController::class, 'manifest'])->name('pwa.manifest');
Route::get('/pwa/icon-{size}.png', [PwaController::class, 'icon'])->where('size', '192|512')->name('pwa.icon');
Route::get('/pwa/offline', [PwaController::class, 'offline'])->name('pwa.offline');

// Public Routes
Route::get('/', [PublicController::class, 'index']);
Route::get('/artikel', [ArtikelController::class, 'index'])->name('artikel.index');
Route::get('/artikel/{slug}', [ArtikelController::class, 'show'])->name('artikel.show');
Route::redirect('/blog', '/artikel', 301);
Route::get('/sitemap.xml', function () {
    $urls = [url('/'), url('/artikel')];
    try {
        foreach (\App\Models\Artikel::latest()->take(200)->get(['slug', 'updated_at']) as $a) {
            $urls[] = url('/artikel/' . $a->slug);
        }
    } catch (\Throwable) {}
    $xml = '<?xml version="1.0" encoding="UTF-8"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';
    foreach ($urls as $u) { $xml .= '<url><loc>' . e($u) . '</loc></url>'; }
    return response($xml . '</urlset>', 200, ['Content-Type' => 'application/xml', 'Cache-Control' => 'public, max-age=3600']);
})->name('sitemap');
Route::redirect('/favicon.ico', '/favicon.svg', 301);

// Auth Routes
Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:login');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// App Routes (Must be logged in)
Route::prefix('app')->middleware(['auth', 'wajib-ganti-password'])->group(function () {
    
    // Universal App Routes
    Route::get('/tugas/{id}/file', TugasFileController::class)->name('tugas.file');
    Route::post('/avatar', [AuthController::class, 'updateAvatar']);
    // Ganti password sendiri untuk guru & admin (siswa lewat Profil Saya).
    Route::get('/ganti-password', [AuthController::class, 'showGantiPassword'])->name('ganti-password');
    Route::post('/ganti-password', [AuthController::class, 'updatePassword'])->name('ganti-password.update');

    // ============ ADMIN ROUTES ============
    Route::middleware('role:admin')->group(function () {
        Route::get('/dashboard-admin', [AdminController::class, 'dashboard'])->name('admin.dashboard');

        // Manajemen Guru
        Route::get('/admin/data-guru', [AdminController::class, 'dataGuru'])->name('admin.guru.index');
        Route::post('/admin/data-guru', [AdminController::class, 'storeGuru'])->name('admin.guru.store');
        Route::put('/admin/data-guru/{id}', [AdminController::class, 'updateGuru'])->name('admin.guru.update');
        Route::delete('/admin/data-guru/{id}', [AdminController::class, 'destroyGuru'])->name('admin.guru.destroy');
        Route::post('/admin/data-guru/{id}/pulihkan', [AdminController::class, 'restoreGuru'])->name('admin.guru.restore');
        Route::post('/admin/data-guru/{id}/reset-password', [AdminController::class, 'resetPasswordGuru'])->name('admin.guru.reset-password');
        Route::post('/admin/guru/{id}/pengampu', [AdminController::class, 'updateGuruPengampu'])->name('admin.guru.pengampu');

        // Manajemen Kelas
        Route::get('/admin/data-kelas', [AdminController::class, 'dataKelas'])->name('admin.kelas.index');
        Route::post('/admin/data-kelas', [AdminController::class, 'storeKelas'])->name('admin.kelas.store');
        Route::delete('/admin/data-kelas/{id}', [AdminController::class, 'destroyKelas'])->name('admin.kelas.destroy');
        Route::post('/admin/data-kelas/{id}/pulihkan', [AdminController::class, 'restoreKelas'])->name('admin.kelas.restore');
        Route::post('/admin/data-kelas/{id}/wali', [AdminController::class, 'updateWaliKelas'])->name('admin.kelas.wali');

        // Manajemen Siswa
        Route::get('/admin/data-siswa', [AdminController::class, 'dataSiswa'])->name('admin.siswa.index');
        Route::post('/admin/data-siswa', [AdminController::class, 'storeSiswa'])->name('admin.siswa.store');
        Route::put('/admin/data-siswa/{id}', [AdminController::class, 'updateSiswa'])->name('admin.siswa.update');
        Route::delete('/admin/data-siswa/{id}', [AdminController::class, 'destroySiswa'])->name('admin.siswa.destroy');
        Route::post('/admin/data-siswa/{id}/pulihkan', [AdminController::class, 'restoreSiswa'])->name('admin.siswa.restore');
        Route::post('/admin/data-siswa/{id}/reset-password', [AdminController::class, 'resetPasswordSiswa'])->name('admin.siswa.reset-password');
        Route::post('/admin/import-siswa', [AdminController::class, 'importSiswa'])->name('admin.siswa.import');
        Route::get('/admin/export-siswa', [AdminController::class, 'exportSiswa'])->name('admin.siswa.export');

        // Moderasi Komentar
        Route::get('/admin/kelola-komentar', [AdminKontenController::class, 'kelolaKomentar'])->name('admin.komentar.index');
        Route::delete('/admin/komentar/{id}', [AdminKontenController::class, 'destroyKomentar'])->name('admin.komentar.destroy');
        Route::post('/admin/komentar/{id}/moderasi/{status}', [AdminKontenController::class, 'moderasiKomentar'])->name('admin.komentar.moderasi');
        // Backup: POST + konfirmasi password + throttle (audit butir 4).
        Route::post('/admin/backup-database', [AdminController::class, 'unduhBackupDatabase'])
            ->middleware('throttle:5,10')->name('admin.backup-database');

        // Artikel Web
        Route::get('/admin/artikel', [AdminKontenController::class, 'artikel'])->name('admin.artikel.index');
        Route::post('/admin/artikel', [AdminKontenController::class, 'storeArtikel'])->name('admin.artikel.store');
        Route::put('/admin/artikel/{id}', [AdminKontenController::class, 'updateArtikel'])->name('admin.artikel.update');
        Route::delete('/admin/artikel/{id}', [AdminKontenController::class, 'destroyArtikel'])->name('admin.artikel.destroy');

        // Pengaturan
        Route::get('/admin/pengaturan', [AdminPengaturanController::class, 'pengaturan'])->name('admin.pengaturan');
        Route::post('/admin/pengaturan', [AdminPengaturanController::class, 'storePengaturan'])->name('admin.pengaturan.store');
        Route::post('/admin/setting-kkm', [AdminPengaturanController::class, 'updateSettingKkm'])->name('admin.setting-kkm');
        Route::post('/admin/periode-akademik', [AdminPengaturanController::class, 'storePeriodeAkademik'])->name('admin.periode.store');
        Route::post('/admin/pembaruan-database', [AdminPengaturanController::class, 'jalankanPembaruanDatabase'])->name('admin.pembaruan-database');
        Route::post('/admin/migrasi-gambar-cloudinary', [AdminPengaturanController::class, 'migrasiGambarCloudinary'])->middleware('throttle:10,10')->name('admin.migrasi-gambar-cloudinary');
        Route::post('/admin/setting-komentar', [AdminPengaturanController::class, 'updateSettingKomentar'])->name('admin.setting-komentar');
        Route::post('/admin/setting-ai', [AdminPengaturanController::class, 'updateSettingAi'])->name('admin.setting-ai');
        Route::get('/admin/audit-log', [AdminController::class, 'auditLog'])->name('admin.audit-log');
    });

    // Guru Routes
    Route::middleware('role:guru')->group(function () {
        Route::get('/dashboard-guru', [GuruController::class, 'dashboard']);

        // ============ TUGAS SISWA (GURU) ============
        Route::get('/tugas', function() { return redirect('/app/tugas/kelas'); });
        Route::get('/tugas/kelas', [TugasGuruController::class, 'tugasKelas'])->name('guru.tugas.kelas');
        Route::post('/tugas/kelas', [TugasGuruController::class, 'storeTugasKelas'])->name('guru.tugas.kelas.store');
        Route::get('/tugas/individu', [TugasGuruController::class, 'tugasIndividu'])->name('guru.tugas.individu');
        Route::post('/tugas/individu', [TugasGuruController::class, 'storeTugasIndividu'])->name('guru.tugas.individu.store');
        Route::delete('/tugas/{id}', [TugasGuruController::class, 'destroyTugas'])->name('guru.tugas.destroy');

        Route::get('/absensi', [GuruController::class, 'absensi']);
        Route::post('/absensi', [GuruController::class, 'storeAbsensi']);
        Route::delete('/absensi/delete-by-date', [GuruController::class, 'destroyAbsensiByDate']);
        // Menu keaktifan dihapus (keputusan 17 Des 2026); data lama tetap, URL lama dialihkan.
        Route::get('/penilaian-harian', fn () => redirect('/app/absensi'));
        Route::get('/rekap-keaktifan', fn () => redirect('/app/rekap-absensi'));
        Route::get('/rekap-keaktifan/export', fn () => redirect('/app/rekap-absensi'));
        Route::get('/nilai', [GuruController::class, 'nilai']);
        Route::get('/nilai/export', [GuruController::class, 'exportNilai'])->name('guru.nilai.export');
        Route::get('/nilai/rata-ujian', [GuruController::class, 'getRataUjian'])->name('guru.nilai.rata-ujian');
        Route::post('/nilai', [GuruController::class, 'storeNilai']);
        Route::put('/nilai/{id}', [GuruController::class, 'updateNilai']);
        Route::delete('/nilai/{id}', [GuruController::class, 'destroyNilai']);
        Route::delete('/nilai-by-bab', [GuruController::class, 'destroyNilaiByBab'])->name('guru.nilai.destroy-by-bab');
        // Daftar Nilai: Formatif TP + Sumatif LM + SAS (struktur baru,
        // data nilai lama di /app/nilai tidak dihapus).
        Route::get('/daftar-nilai', [DaftarNilaiController::class, 'index'])->name('guru.daftar-nilai');
        Route::post('/daftar-nilai', [DaftarNilaiController::class, 'storeNilai'])->name('guru.daftar-nilai.store');
        Route::get('/daftar-nilai/export', [DaftarNilaiController::class, 'exportPdf'])->name('guru.daftar-nilai.export');
        Route::post('/daftar-nilai/lingkup', [DaftarNilaiController::class, 'storeLingkup'])->name('guru.daftar-nilai.lingkup.store');
        Route::put('/daftar-nilai/lingkup/{id}', [DaftarNilaiController::class, 'updateLingkup'])->name('guru.daftar-nilai.lingkup.update');
        Route::delete('/daftar-nilai/lingkup/{id}', [DaftarNilaiController::class, 'destroyLingkup'])->name('guru.daftar-nilai.lingkup.destroy');
        Route::post('/daftar-nilai/tp', [DaftarNilaiController::class, 'storeTp'])->name('guru.daftar-nilai.tp.store');
        Route::put('/daftar-nilai/tp/{id}', [DaftarNilaiController::class, 'updateTp'])->name('guru.daftar-nilai.tp.update');
        Route::delete('/daftar-nilai/tp/{id}', [DaftarNilaiController::class, 'destroyTp'])->name('guru.daftar-nilai.tp.destroy');
        // Latihan Sheet kelas 7: guru mengatur aktif/nonaktif per kelas & soal.
        Route::get('/latihan-sheet-guru', [LatihanSheetController::class, 'guruIndex'])->name('guru.latihan-sheet');
        Route::post('/latihan-sheet-guru/soal', [LatihanSheetController::class, 'guruToggleSoal'])->name('guru.latihan-sheet.soal');
        Route::post('/latihan-sheet-guru/kelompok', [LatihanSheetController::class, 'guruToggleKelompok'])->name('guru.latihan-sheet.kelompok');
        Route::post('/latihan-sheet-guru/kelompok-kelas', [LatihanSheetController::class, 'guruSimpanKelompokKelas'])->name('guru.latihan-sheet.kelompok-kelas');
        Route::post('/latihan-sheet-guru/soal-kelas', [LatihanSheetController::class, 'guruSimpanSoalKelas'])->name('guru.latihan-sheet.soal-kelas');
        Route::post('/latihan-sheet-guru/soal-baru', [LatihanSheetController::class, 'guruSimpanSoal'])->name('guru.latihan-sheet.soal-baru');
        Route::post('/latihan-sheet-guru/soal-baru/{id}', [LatihanSheetController::class, 'guruSimpanSoal'])->name('guru.latihan-sheet.soal-edit');
        Route::delete('/latihan-sheet-guru/soal-bawaan/{kode}', [LatihanSheetController::class, 'guruHapusSoalBawaan'])->name('guru.latihan-sheet.soal-bawaan-hapus');
        Route::delete('/latihan-sheet-guru/soal-baru/{id}', [LatihanSheetController::class, 'guruHapusSoal'])->name('guru.latihan-sheet.soal-hapus');
        Route::get('/wali-kelas', [WaliKelasController::class, 'waliKelas'])->name('guru.wali-kelas');
        Route::post('/wali-kelas/presensi', [WaliKelasController::class, 'storePresensiWaliKelas'])->name('guru.wali-kelas.presensi');
        Route::delete('/wali-kelas/presensi', [WaliKelasController::class, 'destroyPresensiWaliKelas'])->name('guru.wali-kelas.presensi.hapus');
        Route::get('/wali-kelas/export', [WaliKelasController::class, 'exportWaliKelas'])->name('guru.wali-kelas.export');
        Route::get('/wali-kelas/laporan', [WaliKelasController::class, 'laporanPresensiWali'])->name('guru.wali-kelas.laporan');
        Route::get('/wali-kelas/laporan/export', [WaliKelasController::class, 'exportLaporanPresensiWali'])->name('guru.wali-kelas.laporan.export');
        Route::get('/wali-kelas/laporan/export-csv', [WaliKelasController::class, 'exportCsvLaporanPresensiWali'])->name('guru.wali-kelas.laporan.export-csv');
        Route::get('/anak-bermasalah', [WaliKelasController::class, 'anakBermasalah'])->name('guru.anak-bermasalah');
        Route::post('/anak-bermasalah', [WaliKelasController::class, 'storeAnakBermasalah'])->name('guru.anak-bermasalah.store');
        Route::put('/anak-bermasalah/{id}', [WaliKelasController::class, 'updateAnakBermasalah'])->name('guru.anak-bermasalah.update');
        Route::delete('/anak-bermasalah/{id}', [WaliKelasController::class, 'destroyAnakBermasalah'])->name('guru.anak-bermasalah.destroy');
        Route::get('/rekap-absensi', [GuruController::class, 'rekapAbsensi']);
        Route::get('/rekap-absensi/export', [GuruController::class, 'exportRekapAbsensi']);
        Route::get('/rekap-absensi/siswa/{id}', [GuruController::class, 'rekapAbsensiSiswa']);
        Route::get('/rekap-absensi/siswa/{id}/export', [GuruController::class, 'exportRekapAbsensiSiswa']);
        Route::get('/rekap-nilai', [GuruController::class, 'rekapNilai'])->name('guru.rekap-nilai');
        Route::get('/rekap-jurnal', [JurnalController::class, 'rekapJurnal']);
        Route::get('/jurnal/get-template', [JurnalController::class, 'getJurnalTemplate'])->name('guru.jurnal.get-template');
        Route::post('/jurnal', [JurnalController::class, 'storeJurnal'])->name('guru.jurnal.store');
        Route::delete('/jurnal/{id}', [JurnalController::class, 'destroyJurnal'])->name('guru.jurnal.destroy');
        Route::get('/rekap-jurnal/export', [JurnalController::class, 'exportRekapJurnal'])->name('guru.rekap-jurnal.export');

        // ============ UJIAN HARIAN (GURU) ============
        Route::get('/ujian', [UjianController::class, 'index'])->name('guru.ujian.index');
        Route::get('/ujian/create', [UjianController::class, 'create'])->name('guru.ujian.create');
        Route::post('/ujian', [UjianController::class, 'store'])->name('guru.ujian.store');
        Route::get('/ujian/{id}', [UjianController::class, 'show'])->name('guru.ujian.show');
        Route::put('/ujian/{id}', [UjianController::class, 'update'])->name('guru.ujian.update');
        Route::delete('/ujian/{id}', [UjianController::class, 'destroy'])->name('guru.ujian.destroy');
        Route::post('/ujian/{id}/soal', [UjianController::class, 'storeSoal'])->name('guru.ujian.soal.store');
        Route::put('/ujian/{id}/soal/{soalId}', [UjianController::class, 'updateSoal'])->name('guru.ujian.soal.update');
        Route::delete('/ujian/{id}/soal/{soalId}', [UjianController::class, 'destroySoal'])->name('guru.ujian.soal.destroy');
        Route::post('/ujian/{id}/activate', [UjianController::class, 'activate'])->name('guru.ujian.activate');
        Route::post('/ujian/{id}/setting', [UjianController::class, 'saveSetting'])->name('guru.ujian.setting');
        Route::post('/ujian/{id}/finish', [UjianController::class, 'finish'])->name('guru.ujian.finish');
        Route::post('/ujian/{id}/arsip', [UjianController::class, 'archive'])->name('guru.ujian.archive');
        Route::post('/ujian/{id}/pulihkan-arsip', [UjianController::class, 'restoreArchive'])->name('guru.ujian.restore-archive');
        Route::get('/ujian/{id}/monitoring', [UjianController::class, 'monitoring'])->name('guru.ujian.monitoring');
        Route::get('/ujian/{id}/koreksi', [UjianController::class, 'koreksiEssay'])->name('guru.ujian.koreksi');
        Route::post('/ujian/{id}/koreksi', [UjianController::class, 'storeKoreksi'])->name('guru.ujian.koreksi.store');
        Route::post('/ujian/{id}/finalisasi', [HasilUjianController::class, 'finalisasi'])->name('guru.ujian.finalisasi');

        // ============ HASIL & KOREKSI UJIAN (GURU) ============
        Route::get('/hasil-ujian', [HasilUjianController::class, 'indexHasil'])->name('guru.hasil.index');
        Route::get('/hasil-ujian/{id}', [HasilUjianController::class, 'showHasil'])->name('guru.hasil.show');
        Route::get('/hasil-ujian/{id}/export', [HasilUjianController::class, 'exportHasil'])->name('guru.hasil.export');
        Route::get('/hasil-ujian/{id}/siswa/{siswaId}', [HasilUjianController::class, 'detailJawabanSiswa'])->name('guru.hasil.detail-siswa');
        Route::post('/hasil-ujian/{id}/siswa/{siswaId}/nilai', [HasilUjianController::class, 'updateNilaiSiswaIndividu'])->name('guru.hasil.update-siswa');

        // ============ AI KOREKSI ESSAY (GURU) ============
        Route::post('/ujian/jawaban/{jawabanId}/koreksi-ai', [AiKoreksiController::class, 'gradeSingle'])->middleware('throttle:30,1')->name('guru.ujian.koreksi-ai');
        Route::post('/ujian/koreksi-ai/{id}/accept', [AiKoreksiController::class, 'acceptScore'])->name('guru.ujian.koreksi-ai.accept');

        // Alias URL menu agar bookmark/tautan lama tidak 404 (query string diteruskan).
        foreach ([
            'input-pembelajaran' => '/app/absensi',
            'input-presensi' => '/app/absensi',
            'presensi' => '/app/absensi',
            'presensi-kelas' => '/app/absensi',
            'laporan-presensi' => '/app/rekap-absensi',
            'input-nilai' => '/app/nilai',
            'input-nilai-akhir' => '/app/nilai',
            'ujian-harian' => '/app/ujian',
            'hasil-koreksi' => '/app/hasil-ujian',
            'koreksi-ujian' => '/app/hasil-ujian',
            'jurnal' => '/app/rekap-jurnal',
            'jurnal-mengajar' => '/app/rekap-jurnal',
        ] as $alias => $tujuan) {
            Route::get('/' . $alias, function (\Illuminate\Http\Request $request) use ($tujuan) {
                $qs = $request->getQueryString();
                return redirect($tujuan . ($qs ? '?' . $qs : ''));
            });
        }
    });

    // Siswa Routes
    Route::middleware('role:siswa')->group(function () {
        Route::get('/dashboard-siswa', [SiswaController::class, 'dashboard'])->name('siswa.dashboard');
        Route::get('/kehadiran-saya', [SiswaController::class, 'kehadiranSaya'])->name('siswa.kehadiran');
        Route::get('/tugas-siswa', [SiswaController::class, 'tugas'])->name('siswa.tugas');
        Route::get('/materi-siswa', [SiswaController::class, 'tugas'])->name('siswa.materi');
        Route::get('/kesan-masukan', [SiswaController::class, 'kesanMasukan'])->name('siswa.kesan-masukan');
        // Latihan Sheet kelas 7 (menu tampil bila diaktifkan guru kelasnya).
        Route::get('/latihan-sheet', [LatihanSheetSiswaController::class, 'siswaIndex'])->name('siswa.latihan-sheet');
        Route::get('/latihan-sheet/kelompok/{slug}', [LatihanSheetSiswaController::class, 'siswaKelompok'])->name('siswa.latihan-sheet.kelompok');
        Route::get('/latihan-sheet/{kode}', [LatihanSheetSiswaController::class, 'siswaSoal'])->name('siswa.latihan-sheet.soal');
        Route::post('/latihan-sheet/{kode}/cek', [LatihanSheetSiswaController::class, 'siswaCek'])->middleware('throttle:60,1')->name('siswa.latihan-sheet.cek');
        Route::post('/latihan-sheet/{kode}/petunjuk', [LatihanSheetSiswaController::class, 'siswaPetunjuk'])->middleware('throttle:60,1')->name('siswa.latihan-sheet.petunjuk');
        Route::get('/profil-saya', [SiswaController::class, 'profilSaya'])->name('siswa.profil');
        Route::put('/profil', [SiswaController::class, 'updateProfil'])->name('siswa.profil.update');
        Route::post('/komentar', [SiswaController::class, 'storeKomentar'])->name('siswa.komentar.store');

        // ============ UJIAN HARIAN (SISWA) ============
        Route::get('/ujian-siswa', [UjianSiswaController::class, 'index'])->name('siswa.ujian.index');
        Route::post('/ujian-siswa/{id}/masuk', [UjianSiswaController::class, 'masuk'])->middleware('throttle:20,1')->name('siswa.ujian.masuk'); // audit butir 15: batas percobaan token
        Route::get('/ujian-siswa/{id}/kerjakan', [UjianSiswaController::class, 'kerjakan'])->name('siswa.ujian.kerjakan');
        Route::post('/ujian-siswa/{id}/simpan-jawaban', [UjianSiswaController::class, 'simpanJawaban'])->name('siswa.ujian.simpan');
        Route::post('/ujian-siswa/{id}/submit', [UjianSiswaController::class, 'submit'])->name('siswa.ujian.submit');
        Route::get('/ujian-siswa/{id}/hasil', [UjianSiswaController::class, 'hasil'])->name('siswa.ujian.hasil');
        Route::post('/ujian-siswa/log-kecurangan', [UjianSiswaController::class, 'logKecurangan'])->middleware('throttle:30,1')->name('siswa.ujian.log');
    });
});
