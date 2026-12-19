<?php

namespace Tests\Feature;

use App\Models\Absensi;
use App\Models\AiKoreksiEssay;
use App\Models\Artikel;
use App\Models\AuditLog;
use App\Models\HasilUjian;
use App\Models\JawabanSiswa;
use App\Models\JurnalMengajar;
use App\Models\Kelas;
use App\Models\LatihanSheetPengaturan;
use App\Models\LogUjian;
use App\Models\PeriodeAkademik;
use App\Models\Siswa;
use App\Models\Soal;
use App\Models\TujuanPembelajaran;
use App\Models\Ujian;
use App\Models\User;
use App\Models\WaliKelas;
use App\Support\CsvAman;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Audit tahap 5 (18 Des 2026): butir 16, 17, 20, 21, 23, 24, 27, 29,
 * 30, 31, 33, 34, 35, 36, 37, 38, 39, 40, 41, dan rendah.
 */
class AuditTahap5Test extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $guru;
    private User $guruLain;
    private Siswa $siswa;
    private int $nomor = 0;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->artisan('db:seed');
        $this->admin = User::firstOrCreate(['username' => 'admin-uji'],
            ['name' => 'Admin Uji', 'password' => bcrypt('rahasia-uji'), 'role' => 'admin']);
        $this->guru = User::where('role', 'guru')->firstOrFail();
        $this->siswa = Siswa::with('user')->firstOrFail();
        $this->guru->kelasMengajar()->syncWithoutDetaching([$this->siswa->kelas_id]);
        $this->guruLain = User::create([
            'name' => 'Guru Lain', 'username' => 'guru-lain-uji',
            'password' => bcrypt('rahasia-uji'), 'role' => 'guru',
        ]);
        $this->guruLain->kelasMengajar()->syncWithoutDetaching([$this->siswa->kelas_id]);
    }

    private function buatSiswa(?int $kelasId = null): Siswa
    {
        $this->nomor++;
        $user = User::create([
            'name' => 'Siswa Tahap5 ' . $this->nomor,
            'username' => 'siswa-t5-' . $this->nomor,
            'password' => bcrypt('rahasia-uji'), 'role' => 'siswa',
        ]);
        return Siswa::create([
            'user_id' => $user->id,
            'kelas_id' => $kelasId ?? $this->siswa->kelas_id,
            'nisn' => '00991000' . $this->nomor,
        ]);
    }

    private function buatUjianAktif(): Ujian
    {
        $ujian = Ujian::create([
            'judul' => 'Ulangan Tahap 5', 'bab' => 'Bab 1',
            'guru_id' => $this->guru->id,
            'periode_id' => PeriodeAkademik::aktifId(),
            'tanggal' => now()->format('Y-m-d'), 'durasi' => 60,
            'status' => 'aktif', 'token' => 'K7M2PX',
            'token_expired_at' => now()->addHours(5),
        ]);
        $ujian->kelasList()->attach($this->siswa->kelas_id);
        Soal::create([
            'ujian_id' => $ujian->id, 'tipe' => 'pg', 'pertanyaan' => 'Soal?',
            'pilihan_a' => 'A', 'pilihan_b' => 'B', 'pilihan_c' => 'C', 'pilihan_d' => 'D',
            'jawaban_benar' => 'A', 'bobot' => 1, 'urutan' => 1,
        ]);
        return $ujian;
    }

    public function test_beranda_artikel_dibatasi_dan_gambar_artikel_dibatasi(): void
    {
        for ($i = 1; $i <= 10; $i++) {
            Artikel::create(['judul' => "Artikel $i", 'konten' => 'Isi', 'gambar' => null]);
        }
        $respons = $this->get('/')->assertOk();
        $this->assertCount(7, $respons->viewData('artikels'));

        // Lebih dari 5 gambar ditolak validasi (butir 16).
        $gambar = [];
        for ($i = 0; $i < 6; $i++) {
            $gambar[] = UploadedFile::fake()->image("g$i.jpg", 10, 10);
        }
        $this->actingAs($this->admin)->post('/app/admin/artikel', [
            'judul' => 'Terlalu banyak gambar', 'konten' => 'Isi', 'gambar' => $gambar,
        ])->assertSessionHasErrors('gambar');
    }

    public function test_audit_login_dan_halaman_audit_admin(): void
    {
        $this->post('/login', ['username' => $this->guru->username, 'password' => 'salah-total']);
        $this->assertDatabaseHas('audit_logs', ['aksi' => 'login_gagal']);

        $this->actingAs($this->admin)->get('/app/admin/audit-log')
            ->assertOk()->assertSee('login_gagal');
        // Guru tidak bisa membuka halaman audit (403, bukan redirect).
        $this->actingAs($this->guru)->get('/app/admin/audit-log')->assertForbidden();
    }

    public function test_jurnal_milik_guru_lain_tidak_ditimpa(): void
    {
        JurnalMengajar::create([
            'kelas_id' => $this->siswa->kelas_id, 'guru_id' => $this->guruLain->id,
            'periode_id' => PeriodeAkademik::aktifId(),
            'tanggal' => now()->format('Y-m-d'), 'pertemuan' => '1',
            'materi' => 'Materi guru lain',
        ]);
        $this->actingAs($this->guru)->post('/app/jurnal', [
            'kelas_id' => $this->siswa->kelas_id,
            'tanggal' => now()->format('Y-m-d'), 'pertemuan' => '1',
            'materi' => 'Timpaan saya',
        ])->assertSessionHasErrors();
        $this->assertSame('Materi guru lain',
            JurnalMengajar::where('kelas_id', $this->siswa->kelas_id)->value('materi'));
    }

    public function test_presensi_mapel_milik_guru_lain_dan_hapus_wali_dan_input_sebagian(): void
    {
        $tanggal = now()->format('Y-m-d');
        Absensi::create([
            'siswa_id' => $this->siswa->id, 'tanggal' => $tanggal, 'status' => 'sakit',
            'sumber' => Absensi::SUMBER_MAPEL, 'kelas_id' => $this->siswa->kelas_id,
            'guru_id' => $this->guruLain->id, 'periode_id' => PeriodeAkademik::aktifId(),
        ]);
        $this->actingAs($this->guru)->post('/app/absensi', [
            'tanggal' => $tanggal, 'absensi' => [$this->siswa->id => 'hadir'],
        ])->assertSessionHas('success');
        $this->assertSame('sakit', Absensi::where('siswa_id', $this->siswa->id)
            ->where('sumber', Absensi::SUMBER_MAPEL)->value('status'));

        // Hapus per tanggal tidak menghapus milik guru lain.
        $this->actingAs($this->guru)->delete('/app/absensi/delete-by-date', [
            'tanggal_hapus' => $tanggal, 'kelas_id_hapus' => $this->siswa->kelas_id,
        ]);
        $this->assertDatabaseHas('absensis', ['siswa_id' => $this->siswa->id, 'status' => 'sakit']);

        // Wali: input sebagian ditolak, lengkap tersimpan, lalu bisa dihapus.
        WaliKelas::updateOrCreate(
            ['kelas_id' => $this->siswa->kelas_id, 'periode_id' => PeriodeAkademik::aktifId()],
            ['guru_id' => $this->guru->id, 'is_aktif' => true]);
        $siswa2 = $this->buatSiswa();
        $this->actingAs($this->guru)->post('/app/wali-kelas/presensi', [
            'tanggal' => $tanggal, 'absensi' => [$this->siswa->id => 'hadir'],
        ])->assertSessionHasErrors();
        $semua = Siswa::where('kelas_id', $this->siswa->kelas_id)->pluck('id')
            ->mapWithKeys(fn ($id) => [$id => 'hadir'])->all();
        $this->actingAs($this->guru)->post('/app/wali-kelas/presensi', [
            'tanggal' => $tanggal, 'absensi' => $semua,
        ])->assertSessionHas('success');
        $this->assertDatabaseHas('absensis', [
            'siswa_id' => $siswa2->id, 'sumber' => Absensi::SUMBER_WALI]);
        $this->actingAs($this->guru)->delete('/app/wali-kelas/presensi', [
            'tanggal' => $tanggal,
        ])->assertSessionHas('success');
        $this->assertDatabaseMissing('absensis', [
            'siswa_id' => $siswa2->id, 'sumber' => Absensi::SUMBER_WALI]);
    }

    public function test_laporan_historis_memakai_roster_periode(): void
    {
        $periodeLama = PeriodeAkademik::create([
            'tahun_ajaran' => '2025/2026', 'semester' => 'genap', 'is_aktif' => false,
        ]);
        WaliKelas::updateOrCreate(
            ['kelas_id' => $this->siswa->kelas_id, 'periode_id' => PeriodeAkademik::aktifId()],
            ['guru_id' => $this->guru->id, 'is_aktif' => true]);
        $kelasBaru = Kelas::create(['nama_kelas' => 'VIII Z', 'tingkat' => 'VIII']);
        $pindah = $this->buatSiswa($kelasBaru->id);
        Absensi::create([
            'siswa_id' => $pindah->id, 'tanggal' => '2026-02-02', 'status' => 'hadir',
            'sumber' => Absensi::SUMBER_WALI, 'kelas_id' => $this->siswa->kelas_id,
            'guru_id' => $this->guru->id, 'periode_id' => $periodeLama->id,
        ]);
        $respons = $this->actingAs($this->guru)
            ->get('/app/wali-kelas/laporan?periode_id=' . $periodeLama->id)->assertOk();
        $ids = collect($respons->viewData('siswas'))->pluck('id')->all();
        $this->assertContains($pindah->id, $ids);
    }

    public function test_satu_sesi_aktif_ujian_dan_log_kecurangan(): void
    {
        $ujian = $this->buatUjianAktif();
        $siswaUser = $this->siswa->user;
        $this->actingAs($siswaUser)->post("/app/ujian-siswa/{$ujian->id}/masuk", [
            'token' => 'K7M2PX',
        ])->assertRedirect();
        $this->actingAs($siswaUser)->get("/app/ujian-siswa/{$ujian->id}/kerjakan")->assertOk();

        // Perangkat lain mengambil alih sesi di database: sesi ini ditolak.
        HasilUjian::where('ujian_id', $ujian->id)
            ->update(['sesi_aktif' => hash('sha256', 'token-perangkat-lain')]);
        $this->actingAs($siswaUser)->get("/app/ujian-siswa/{$ujian->id}/kerjakan")
            ->assertRedirect()->assertSessionHasErrors();

        // Masuk lagi memakai token = ambil alih yang sah.
        $this->actingAs($siswaUser)->post("/app/ujian-siswa/{$ujian->id}/masuk", [
            'token' => 'K7M2PX',
        ]);
        $this->actingAs($siswaUser)->get("/app/ujian-siswa/{$ujian->id}/kerjakan")->assertOk();

        // Log kecurangan: event asing ditolak, duplikat 5 detik dihitung sekali.
        $this->actingAs($siswaUser)->postJson('/app/ujian-siswa/log-kecurangan', [
            'ujian_id' => $ujian->id, 'event' => 'event_palsu', 'detail' => 'x',
        ])->assertStatus(422);
        $this->actingAs($siswaUser)->postJson('/app/ujian-siswa/log-kecurangan', [
            'ujian_id' => $ujian->id, 'event' => 'tab_switch', 'detail' => 'pindah tab',
        ])->assertOk()->assertJson(['switch_count' => 1]);
        $this->actingAs($siswaUser)->postJson('/app/ujian-siswa/log-kecurangan', [
            'ujian_id' => $ujian->id, 'event' => 'tab_switch', 'detail' => 'pindah tab lagi',
        ])->assertOk()->assertJson(['switch_count' => 1, 'duplikat' => true]);
        $this->assertSame(1, LogUjian::where('event', 'tab_switch')->count());
    }

    public function test_ai_accept_tidak_berulang_dan_gagal_tidak_bisa_diterima(): void
    {
        $ujian = $this->buatUjianAktif();
        $ujian->update(['status' => 'selesai']);
        $soalEssay = Soal::create([
            'ujian_id' => $ujian->id, 'tipe' => 'essay', 'pertanyaan' => 'Jelaskan',
            'jawaban_benar' => "poin wajib", 'bobot' => 1, 'urutan' => 2,
        ]);
        HasilUjian::create([
            'siswa_id' => $this->siswa->id, 'ujian_id' => $ujian->id,
            'status' => 'selesai', 'nilai_pg' => 100,
        ]);
        $jawaban = JawabanSiswa::create([
            'siswa_id' => $this->siswa->id, 'soal_id' => $soalEssay->id,
            'ujian_id' => $ujian->id, 'jawaban' => 'Jawaban essay siswa',
        ]);
        $gagal = AiKoreksiEssay::create([
            'jawaban_siswa_id' => $jawaban->id, 'status' => 'failed', 'model' => 'uji',
            'score' => 0, 'max_score' => 20, 'score_percentage' => 0,
        ]);
        $this->actingAs($this->guru)
            ->postJson("/app/ujian/koreksi-ai/{$gagal->id}/accept")->assertStatus(422);

        $review = AiKoreksiEssay::create([
            'jawaban_siswa_id' => $jawaban->id, 'status' => 'review', 'model' => 'uji',
            'score' => 15, 'max_score' => 20, 'score_percentage' => 75,
        ]);
        $this->actingAs($this->guru)
            ->postJson("/app/ujian/koreksi-ai/{$review->id}/accept")->assertOk();
        $this->actingAs($this->guru)
            ->postJson("/app/ujian/koreksi-ai/{$review->id}/accept")->assertStatus(422);
        $this->assertDatabaseHas('audit_logs', ['aksi' => 'terima_skor_ai']);
    }

    public function test_csv_injection_dinetralkan(): void
    {
        $this->assertSame("'=2+5", CsvAman::sel('=2+5'));
        $this->assertSame("'+SUM(A1:A2)", CsvAman::sel('+SUM(A1:A2)'));
        $this->assertSame("'@cmd", CsvAman::sel('@cmd'));
        $this->assertSame('-', CsvAman::sel('-'));
        $this->assertSame('-5', CsvAman::sel('-5'));
        $this->assertSame('Budi', CsvAman::sel('Budi'));
    }

    public function test_csp_dan_sri_terpasang(): void
    {
        $respons = $this->get('/login')->assertOk();
        $csp = $respons->headers->get('Content-Security-Policy');
        $this->assertStringContainsString("script-src 'self'", $csp);
        $this->assertStringContainsString("object-src 'none'", $csp);
        // Alpine/Chart.js self-host lewat bundel Vite: tidak ada script
        // eksternal/CDN di layout dan CSP tidak mengizinkan jsDelivr.
        $layout = file_get_contents(resource_path('views/layouts/app.blade.php'));
        $this->assertStringNotContainsString('cdn.jsdelivr.net', $layout);
        $this->assertStringNotContainsString('cdn.jsdelivr.net', $csp);
        $paket = json_decode(file_get_contents(base_path('package.json')), true);
        $this->assertSame('3.17.6', $paket['dependencies']['alpinejs'] ?? null);
        $this->assertSame('3.17.6', $paket['dependencies']['@alpinejs/csp'] ?? null);
        $this->assertSame('4.5.1', $paket['dependencies']['chart.js'] ?? null);
    }

    public function test_import_batas_validasi_dan_edit_siswa_tidak_reset_diam_diam(): void
    {
        // Baris NISN tidak valid membatalkan seluruh import.
        $csv = UploadedFile::fake()->createWithContent('siswa.csv',
            "nisn;nama\n123;Budi\n0123456789;Siti\n");
        $this->actingAs($this->admin)->post('/app/admin/import-siswa', [
            'kelas_id' => $this->siswa->kelas_id, 'file' => $csv,
        ])->assertSessionHasErrors();
        $this->assertDatabaseMissing('users', ['username' => '0123456789']);

        // Import valid jalan dan tercatat audit.
        $csv = UploadedFile::fake()->createWithContent('siswa.csv',
            "nisn;nama\n0123456789;Siti\n");
        $this->actingAs($this->admin)->post('/app/admin/import-siswa', [
            'kelas_id' => $this->siswa->kelas_id, 'file' => $csv,
        ])->assertSessionHas('success');
        $this->assertDatabaseHas('audit_logs', ['aksi' => 'import_siswa']);

        // Edit siswa tanpa centang reset: username+password tidak berubah.
        $user = $this->siswa->user;
        $passwordLama = $user->password;
        $this->actingAs($this->admin)->put('/app/admin/data-siswa/' . $this->siswa->id, [
            'nisn' => '0199999999', 'name' => 'Nama Baru',
            'kelas_id' => $this->siswa->kelas_id,
        ])->assertSessionHas('success');
        $user->refresh();
        $this->assertSame('0100120231', $user->username);
        $this->assertSame($passwordLama, $user->password);

        // Dengan centang eksplisit baru direset ke NISN.
        $this->actingAs($this->admin)->put('/app/admin/data-siswa/' . $this->siswa->id, [
            'nisn' => '0199999999', 'name' => 'Nama Baru',
            'kelas_id' => $this->siswa->kelas_id, 'reset_kredensial' => 1,
        ])->assertSessionHas('success');
        $user->refresh();
        $this->assertSame('0199999999', $user->username);
        $this->assertTrue(Hash::check('0199999999', $user->password));
    }

    public function test_ganti_username_siswa_wajib_password(): void
    {
        $user = $this->siswa->user;
        $user->update(['password' => Hash::make('sandi-siswa-123')]);
        $this->actingAs($user)->put('/app/profil', [
            'username' => 'username-baru',
        ])->assertSessionHasErrors('current_password');
        $this->actingAs($user)->put('/app/profil', [
            'username' => 'username-baru', 'current_password' => 'sandi-siswa-123',
        ])->assertSessionHasNoErrors();
        $this->assertSame('username-baru', $user->fresh()->username);
    }

    public function test_tabrakan_paket_latihan_antar_guru(): void
    {
        LatihanSheetPengaturan::create([
            'kelas_id' => $this->siswa->kelas_id,
            'guru_id' => $this->guruLain->id, 'aktif' => true,
        ]);
        $kelompok = array_key_first(\App\Support\LatihanSheetSoal::kelompok());
        $this->actingAs($this->guru)->post('/app/latihan-sheet-guru/kelompok', [
            'kelas_id' => $this->siswa->kelas_id, 'kelompok' => $kelompok, 'aktif' => 1,
        ])->assertSessionHas('peringatan_tabrakan_latihan');
        // Konfirmasi menerapkan.
        $this->actingAs($this->guru)->post('/app/latihan-sheet-guru/kelompok', [
            'kelas_id' => $this->siswa->kelas_id, 'kelompok' => $kelompok,
            'aktif' => 1, 'konfirmasi_tabrakan' => 1,
        ])->assertSessionHas('success');
    }

    public function test_script_latihan_tidak_terduplikasi_dan_aksesibilitas_dasar(): void
    {
        // Script latihan kini di JS terpisah (anti-slop tahap 15).
        $view = file_get_contents(resource_path('js/latihan-sheet-soal.js'));
        $this->assertSame(1, substr_count($view, "getElementById('btn-salin-bawah').addEventListener"));
        $this->assertSame(1, substr_count($view, "querySelectorAll('.pegangan-drag')"));
        $css = file_get_contents(resource_path('views/partials/design-system.blade.php'));
        $this->assertStringContainsString('width: 44px; height: 44px', $css);
        $layout = file_get_contents(resource_path('views/layouts/app.blade.php'));
        $this->assertStringContainsString('aria-modal="true"', $layout);
        // Pengunci fokus modal kini di JS terpisah (anti-slop tahap 5).
        $jsLayout = file_get_contents(resource_path('js/layout-app.js'));
        $this->assertStringContainsString('Pengunci fokus modal', $jsLayout);
    }

    public function test_tp_guru_lain_diperingatkan_di_daftar_nilai(): void
    {
        $bab = \App\Models\Bab::firstOrCreate(['nama' => 'Bab Uji T5'], ['tingkat' => 'VII']);
        $tp = TujuanPembelajaran::create([
            'bab_id' => $bab->id, 'periode_id' => PeriodeAkademik::aktifId(),
            'guru_id' => $this->guruLain->id, 'nama' => 'TP guru lain', 'urutan' => 99,
        ]);
        $respons = $this->actingAs($this->guru)->post('/app/daftar-nilai', [
            'kelas_id' => $this->siswa->kelas_id,
            'periode_id' => PeriodeAkademik::aktifId(),
            'formatif' => [$this->siswa->id => [$tp->id => 80]],
        ]);
        $respons->assertSessionHas('peringatan_timpa_nilai');
        $this->assertSame(1, session('peringatan_timpa_nilai')['milik_guru_lain'] ?? null);
        $this->assertDatabaseMissing('nilai_formatifs', [
            'siswa_id' => $this->siswa->id, 'tujuan_pembelajaran_id' => $tp->id]);
    }
}
