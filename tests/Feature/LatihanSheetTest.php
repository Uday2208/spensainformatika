<?php

namespace Tests\Feature;

use App\Models\Kelas;
use App\Models\LatihanSheetPengaturan;
use App\Models\LatihanSheetProgres;
use App\Models\Siswa;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Latihan Sheet kelas 7 (keputusan Wahyu 18 Des 2026): guru memilih
 * paket per kelas (menu siswa aktif otomatis, tanpa sakelar menu),
 * siswa belajar dari HP, progres tersimpan, bukan nilai rapor.
 */
class LatihanSheetTest extends TestCase
{
    use RefreshDatabase;

    private User $guru;
    private User $userSiswa;
    private Siswa $siswa;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->artisan('db:seed');
        $this->guru = User::where('role', 'guru')->firstOrFail();
        $this->siswa = Siswa::firstOrFail();
        $this->userSiswa = $this->siswa->user;
        $this->guru->kelasMengajar()->syncWithoutDetaching([$this->siswa->kelas_id]);
    }

    private function aktifkanPaket(array $slugs): void
    {
        foreach ($slugs as $slug) {
            $this->actingAs($this->guru)->post('/app/latihan-sheet-guru/kelompok', [
                'kelas_id' => $this->siswa->kelas_id, 'kelompok' => $slug, 'aktif' => 1,
            ])->assertRedirect()->assertSessionHas('success');
        }
    }

    private function aktifkanMenu(): void
    {
        // Menu siswa aktif otomatis dari paket yang dipilih guru.
        $this->aktifkanPaket(array_keys(\App\Support\LatihanSheetSoal::kelompok()));
    }

    public function test_menu_nonaktif_siswa_ditolak_dan_menu_hilang(): void
    {
        // Halaman ramah, bukan error 403 (laporan Wahyu 18 Des 2026).
        $this->actingAs($this->userSiswa)->get('/app/latihan-sheet')
            ->assertOk()->assertSee('Latihan Sheet belum diaktifkan guru untuk kelasmu.')
            ->assertSee('Kembali ke Beranda')->assertSee('Beranda');
        $this->actingAs($this->userSiswa)->get('/app/latihan-sheet/kelompok/latihan-sum')
            ->assertOk()->assertSee('belum diaktifkan guru');
        $this->actingAs($this->userSiswa)->get('/app/latihan-sheet/sum-uang-jajan')
            ->assertOk()->assertSee('belum diaktifkan guru');
        // Keamanan tetap: soal nonaktif tidak bisa dicek/diminta petunjuk.
        $this->actingAs($this->userSiswa)->postJson('/app/latihan-sheet/sum-uang-jajan/cek', [
            'rumus' => '=SUM(B2:B5)',
        ])->assertForbidden()->assertJson(['benar' => false]);
        $this->actingAs($this->userSiswa)->postJson('/app/latihan-sheet/sum-uang-jajan/petunjuk')
            ->assertForbidden();
        $this->actingAs($this->userSiswa)->get('/app/dashboard-siswa')
            ->assertOk()->assertDontSee('>Latihan<', false);
    }

    public function test_guru_aktifkan_menu_siswa_bisa_latihan_dan_progres_tersimpan(): void
    {
        $this->aktifkanMenu();
        $this->assertTrue(LatihanSheetPengaturan::menuAktif($this->siswa->kelas_id));

        $this->actingAs($this->userSiswa)->get('/app/latihan-sheet')
            ->assertOk()->assertSee('Latihan Sheet')->assertSee('Latihan SUM')
            ->assertSee('Latihan AVERAGE')->assertSee('Latihan IF')->assertSee('Soal Cerita')
            ->assertDontSee('Total Uang Jajan Seminggu');
        $this->actingAs($this->userSiswa)->get('/app/latihan-sheet/kelompok/latihan-sum')
            ->assertOk()->assertSee('Total Uang Jajan Seminggu');
        $this->actingAs($this->userSiswa)->get('/app/dashboard-siswa')
            ->assertOk()->assertSee('Latihan');

        // Editor realistis (Wahyu 18 Des 2026): rumus diinput di sel target,
        // bilah fx mencerminkan rumus, sel menampilkan hasil bukan tanda tanya.
        $this->actingAs($this->userSiswa)->get('/app/latihan-sheet/sum-uang-jajan')
            ->assertOk()->assertSee('Ketuk sel target')
            ->assertSee('id="rumus-fx"', false)->assertSee('id="sel-target-tampil"', false)
            ->assertSee('tulis rumus di sini')->assertDontSee('>?</td>', false);

        // Jawaban statis ditolak, fungsi salah ditolak, rumus benar diterima.
        $this->actingAs($this->userSiswa)->postJson('/app/latihan-sheet/sum-uang-jajan/cek', [
            'rumus' => '26000',
        ])->assertOk()->assertJson(['benar' => false]);
        $this->actingAs($this->userSiswa)->postJson('/app/latihan-sheet/sum-uang-jajan/cek', [
            'rumus' => '=B2+B3+B4+B5',
        ])->assertOk()->assertJson(['benar' => false]);
        $this->actingAs($this->userSiswa)->postJson('/app/latihan-sheet/sum-uang-jajan/cek', [
            'rumus' => '=SUM(B2:B5)',
        ])->assertOk()->assertJson(['benar' => true]);

        $progres = LatihanSheetProgres::where('siswa_id', $this->siswa->id)
            ->where('soal_kode', 'sum-uang-jajan')->firstOrFail();
        $this->assertTrue((bool) $progres->selesai);
        $this->assertSame(3, (int) $progres->percobaan);

        // Petunjuk bertahap.
        $this->actingAs($this->userSiswa)->postJson('/app/latihan-sheet/if-tuntas/petunjuk')
            ->assertOk()->assertJson(['ke' => 1, 'total' => 3]);
        // IF teks dan COUNTIF dinilai benar.
        $this->actingAs($this->userSiswa)->postJson('/app/latihan-sheet/if-tuntas/cek', [
            'rumus' => '=IF(B2>=75,"Tuntas","Belum Tuntas")',
        ])->assertOk()->assertJson(['benar' => true]);
        $this->actingAs($this->userSiswa)->postJson('/app/latihan-sheet/countif-tuntas/cek', [
            'rumus' => '=COUNTIF(B2:B6,">=75")',
        ])->assertOk()->assertJson(['benar' => true]);
        $this->actingAs($this->userSiswa)->postJson('/app/latihan-sheet/diskon-koperasi/cek', [
            'rumus' => '=B2-(B2*10%)',
        ])->assertOk()->assertJson(['benar' => true]);

        // Guru melihat progres.
        $this->actingAs($this->guru)->get('/app/latihan-sheet-guru')
            ->assertOk()->assertSee('Progres Siswa')->assertSee($this->userSiswa->name);
    }

    public function test_guru_nonaktifkan_soal_dan_kelas_lain_ditolak(): void
    {
        $this->aktifkanMenu();
        $this->actingAs($this->guru)->post('/app/latihan-sheet-guru/soal', [
            'kelas_id' => $this->siswa->kelas_id, 'soal_kode' => 'sum-uang-jajan', 'aktif' => 0,
        ])->assertRedirect()->assertSessionHas('success');

        $this->actingAs($this->userSiswa)->get('/app/latihan-sheet/kelompok/latihan-sum')
            ->assertOk()->assertDontSee('Total Uang Jajan Seminggu');
        $this->actingAs($this->userSiswa)->get('/app/latihan-sheet/sum-uang-jajan')
            ->assertOk()->assertSee('Soal ini belum diaktifkan guru untuk kelasmu.');

        // Nonaktifkan kelompok IF: kelompok hilang, soal IF ditolak.
        $this->actingAs($this->guru)->post('/app/latihan-sheet-guru/kelompok', [
            'kelas_id' => $this->siswa->kelas_id, 'kelompok' => 'latihan-if', 'aktif' => 0,
        ])->assertRedirect()->assertSessionHas('success');
        $this->actingAs($this->userSiswa)->get('/app/latihan-sheet')
            ->assertOk()->assertDontSee('Latihan IF');
        $this->actingAs($this->userSiswa)->get('/app/latihan-sheet/kelompok/latihan-if')
            ->assertOk()->assertSee('Kelompok latihan ini belum diaktifkan guru untuk kelasmu.');
        $this->actingAs($this->userSiswa)->get('/app/latihan-sheet/if-tuntas')
            ->assertOk()->assertSee('Soal ini belum diaktifkan guru untuk kelasmu.');

        // Guru lain yang tidak mengampu kelas ini ditolak mengubah pengaturan.
        $kelasLain = Kelas::where('id', '!=', $this->siswa->kelas_id)->first();
        if ($kelasLain) {
            $this->actingAs($this->guru)->post('/app/latihan-sheet-guru/kelompok', [
                'kelas_id' => $kelasLain->id, 'kelompok' => 'latihan-sum', 'aktif' => 1,
            ])->assertForbidden();
        }

        // Nonaktifkan semua paket: menu siswa hilang, halaman ramah bukan error.
        foreach (array_keys(\App\Support\LatihanSheetSoal::kelompok()) as $slug) {
            $this->actingAs($this->guru)->post('/app/latihan-sheet-guru/kelompok', [
                'kelas_id' => $this->siswa->kelas_id, 'kelompok' => $slug, 'aktif' => 0,
            ])->assertRedirect();
        }
        $this->assertFalse(LatihanSheetPengaturan::menuAktif($this->siswa->kelas_id));
        $this->actingAs($this->userSiswa)->get('/app/latihan-sheet')
            ->assertOk()->assertSee('Latihan Sheet belum diaktifkan guru untuk kelasmu.');
    }

    public function test_guru_input_soal_manual_uji_dan_siswa_mengerjakan(): void
    {
        $this->aktifkanMenu();
        // Judul formulir baru + input pilihan dropdown + baris data terstruktur.
        $this->actingAs($this->guru)->get('/app/latihan-sheet-guru')
            ->assertOk()->assertSee('Buat Soal Latihan Baru')
            ->assertDontSee('Buat Soal Sendiri')
            // Revisi Wahyu: tanpa filter kelas + sakelar menu, paket bisa diklik,
            // formulir soal dilipat dalam details.
            ->assertDontSee('Menu Latihan untuk')->assertDontSee('Nonaktifkan Menu')
            ->assertDontSee('Aktifkan Menu')->assertSee('id="filter-kelompok-soal" name="kelompok"', false)
            ->assertDontSee('type="radio" name="kelompok"', false)
            ->assertSee('Rumus Pertamaku')->assertDontSee('edit_bawaan=sum-uang-jajan', false)
            ->assertSee('id="buat-soal"', false)->assertSee('Ketuk untuk input soal baru')
            // Tanpa Kelas Tujuan di formulir soal (Wahyu 18 Des 2026);
            // name="kelas_id" yang tersisa hanya tombol aktif paket per kelas.
            ->assertDontSee('Kelas Tujuan')
            ->assertSee('name="kelompok"', false)->assertSee('name="fungsi"', false)
            ->assertSee('name="header_a"', false)->assertSee('name="header_b"', false)
            ->assertSee('name="label_target"', false)->assertSee('name="jenis_jawaban"', false)
            ->assertSee('name="data_keterangan[]"', false)->assertSee('name="data_nilai[]"', false)
            ->assertSee('Tambah Baris Data')->assertDontSee('name="data_tabel"', false);
        $payload = [
            'kelompok' => 'Latihan SUM',
            'judul' => 'Total Penjualan Koperasi', 'cerita' => 'Koperasi mencatat penjualan tiga hari.',
            'tugas' => 'Gunakan SUM untuk total penjualan.', 'header_a' => 'Hari', 'header_b' => 'Penjualan (Rp)',
            'data_keterangan' => ['Senin', 'Selasa', 'Rabu', ''],
            'data_nilai' => ['50000', '75000', '60000', ''],
            'jenis_jawaban' => 'angka',
            'label_target' => 'Total', 'hasil' => '185000', 'fungsi' => 'SUM',
            'petunjuk' => "Data ada di B2 sampai B4.", 'pembahasan' => '=SUM(B2:B4) = 185.000.',
        ];
        // Uji gagal bila kunci salah, soal tidak terbit.
        $this->actingAs($this->guru)->post('/app/latihan-sheet-guru/soal-baru',
            array_merge($payload, ['rumus_uji' => '=SUM(B2:B4)', 'hasil' => '999', 'aksi' => 'terbit']))
            ->assertRedirect()->assertSessionHas('uji_gagal');
        $this->assertDatabaseCount('latihan_sheet_soal_gurus', 0);
        // Uji lulus lalu terbit.
        $this->actingAs($this->guru)->post('/app/latihan-sheet-guru/soal-baru',
            $payload + ['rumus_uji' => '=SUM(B2:B4)', 'aksi' => 'uji'])
            ->assertRedirect()->assertSessionHas('success');
        $this->actingAs($this->guru)->post('/app/latihan-sheet-guru/soal-baru',
            $payload + ['rumus_uji' => '=SUM(B2:B4)', 'aksi' => 'terbit'])
            ->assertRedirect()->assertSessionHas('success');
        $soalGuru = \App\Models\LatihanSheetSoalGuru::firstOrFail();
        $kode = 'guru-' . $soalGuru->id;
        // Soal dibuat tanpa kelas tujuan: belum tampil untuk siswa mana pun.
        $this->assertNull($soalGuru->kelas_id);
        $this->actingAs($this->userSiswa)->get('/app/latihan-sheet/kelompok/latihan-sum')
            ->assertOk()->assertDontSee('Total Penjualan Koperasi');
        $this->actingAs($this->userSiswa)->get("/app/latihan-sheet/$kode")
            ->assertOk()->assertSee('Soal ini belum diaktifkan guru untuk kelasmu.');
        // Guru lain tidak bisa memilihkan kelas untuk soal guru ini.
        $guruLainAwal = User::factory()->create(['role' => 'guru']);
        $guruLainAwal->kelasMengajar()->syncWithoutDetaching([$this->siswa->kelas_id]);
        $this->actingAs($guruLainAwal)->post('/app/latihan-sheet-guru/soal', [
            'kelas_id' => $this->siswa->kelas_id, 'soal_kode' => $kode, 'aktif' => 1,
        ])->assertNotFound();
        // Pembuat memilih kelas setelah soal dibuat: baru tampil untuk siswa.
        $this->actingAs($this->guru)->get('/app/latihan-sheet-guru?kelompok=latihan-sum')
            ->assertOk()->assertSee('belum dipilih untuk kelas mana pun')
            ->assertSee('Pilih Kelas untuk Soal Ini')->assertSee('<dialog id="popup-kelas-soal-', false);
        $this->actingAs($this->guru)->post('/app/latihan-sheet-guru/soal', [
            'kelas_id' => $this->siswa->kelas_id, 'soal_kode' => $kode, 'aktif' => 1,
        ])->assertRedirect()->assertSessionHas('success');
        // Siswa melihat di kelompok SUM dan mengerjakan; statis ditolak, SUM benar diterima.
        $this->actingAs($this->userSiswa)->get('/app/latihan-sheet/kelompok/latihan-sum')
            ->assertOk()->assertSee('Total Penjualan Koperasi');
        // Editor sel target yang sama berlaku untuk soal input manual guru.
        $this->actingAs($this->userSiswa)->get("/app/latihan-sheet/$kode")
            ->assertOk()->assertSee('Ketuk sel target')
            ->assertSee('id="rumus-fx"', false)->assertSee('id="sel-target-tampil"', false)
            ->assertDontSee('>?</td>', false);
        $this->actingAs($this->userSiswa)->postJson("/app/latihan-sheet/$kode/cek", ['rumus' => '185000'])
            ->assertOk()->assertJson(['benar' => false]);
        $this->actingAs($this->userSiswa)->postJson("/app/latihan-sheet/$kode/cek", ['rumus' => '=B2+B3+B4'])
            ->assertOk()->assertJson(['benar' => false]);
        $this->actingAs($this->userSiswa)->postJson("/app/latihan-sheet/$kode/cek", ['rumus' => '=SUM(B2:B4)'])
            ->assertOk()->assertJson(['benar' => true]);
        $this->assertTrue(LatihanSheetProgres::where('siswa_id', $this->siswa->id)
            ->where('soal_kode', $kode)->value('selesai'));
        // Guru nonaktifkan soal guru untuk kelas: siswa ditolak.
        $this->actingAs($this->guru)->post('/app/latihan-sheet-guru/soal', [
            'kelas_id' => $this->siswa->kelas_id, 'soal_kode' => $kode, 'aktif' => 0,
        ])->assertRedirect();
        $this->actingAs($this->userSiswa)->get("/app/latihan-sheet/$kode")
            ->assertOk()->assertSee('Soal ini belum diaktifkan guru untuk kelasmu.');
        // Edit soal buatan guru dari dalam paketnya.
        $soalId = \App\Models\LatihanSheetSoalGuru::firstOrFail()->id;
        $this->actingAs($this->guru)->get('/app/latihan-sheet-guru?kelompok=latihan-sum')
            ->assertOk()->assertSee('>Edit</a>', false)->assertSee('>Hapus</button>', false)
            ->assertSee('Total Penjualan Koperasi')->assertSee('Buatan saya');
        $this->actingAs($this->guru)->get('/app/latihan-sheet-guru?edit=' . $soalId)
            ->assertOk()->assertSee('Edit Soal: Total Penjualan Koperasi');
        $this->actingAs($this->guru)->post('/app/latihan-sheet-guru/soal-baru/' . $soalId,
            array_merge($payload, ['judul' => 'Total Penjualan Koperasi Diperbaiki',
                'rumus_uji' => '=SUM(B2:B4)', 'aksi' => 'terbit']))
            ->assertRedirect()->assertSessionHas('success');
        $this->assertDatabaseHas('latihan_sheet_soal_gurus',
            ['id' => $soalId, 'judul' => 'Total Penjualan Koperasi Diperbaiki', 'terbit' => 1]);
        // Guru lain tidak bisa menghapus soal guru ini.
        $guruLain = User::factory()->create(['role' => 'guru']);
        $this->actingAs($guruLain)->delete("/app/latihan-sheet-guru/soal-baru/$soalId")->assertNotFound();
        $this->assertDatabaseCount('latihan_sheet_soal_gurus', 1);
        // Pembuat menghapus: soal, progres siswa, dan pengaturan soal ikut hilang.
        $this->actingAs($this->guru)->delete("/app/latihan-sheet-guru/soal-baru/$soalId")
            ->assertRedirect()->assertSessionHas('success');
        $this->assertDatabaseCount('latihan_sheet_soal_gurus', 0);
        $this->assertDatabaseMissing('latihan_sheet_progres', ['soal_kode' => $kode]);
        $this->assertDatabaseMissing('latihan_sheet_soal_kelas', ['soal_kode' => $kode]);
    }

    public function test_dropdown_filter_kelompok_dan_edit_hapus_soal_bawaan_hanya_untuk_guru_itu(): void
    {
        $this->aktifkanMenu();
        // Dropdown filter kelompok: soal kelompok terpilih tampil, kelompok lain tidak.
        $this->actingAs($this->guru)->get('/app/latihan-sheet-guru?kelompok=latihan-sum')
            ->assertOk()->assertSee('id="filter-kelompok-soal" name="kelompok"', false)
            ->assertSee('<option value="latihan-sum" selected', false)
            ->assertDontSee('type="radio" name="kelompok"', false)
            ->assertSee('Total Uang Jajan Seminggu')->assertDontSee('edit_bawaan=average-nilai', false)
            ->assertSee('edit_bawaan=sum-uang-jajan', false)->assertSee('soal-bawaan/sum-uang-jajan', false);
        // Edit soal bawaan: formulir terisi, simpan penyesuaian guru ini.
        $this->actingAs($this->guru)->get('/app/latihan-sheet-guru?kelompok=latihan-sum&edit_bawaan=sum-uang-jajan')
            ->assertOk()->assertSee('Edit Soal: Total Uang Jajan Seminggu')
            ->assertSee('name="bawaan_kode" value="sum-uang-jajan"', false);
        $this->actingAs($this->guru)->post('/app/latihan-sheet-guru/soal-baru', [
            'bawaan_kode' => 'sum-uang-jajan', 'kelompok' => 'Latihan SUM',
            'judul' => 'Total Uang Jajan Versi Saya', 'cerita' => 'Rani mencatat uang jajan.',
            'tugas' => 'Gunakan SUM.', 'header_a' => 'Hari', 'header_b' => 'Jumlah',
            'data_keterangan' => ['Senin', 'Selasa'], 'data_nilai' => ['5000', '7000'],
            'jenis_jawaban' => 'angka', 'label_target' => 'Total', 'hasil' => '12000',
            'fungsi' => 'SUM', 'rumus_uji' => '=SUM(B2:B3)', 'aksi' => 'terbit',
        ])->assertRedirect()->assertSessionHas('success');
        // Guru ini dan siswanya melihat versi penyesuaian.
        $this->actingAs($this->guru)->get('/app/latihan-sheet-guru?kelompok=latihan-sum')
            ->assertOk()->assertSee('Total Uang Jajan Versi Saya');
        $this->actingAs($this->userSiswa)->get('/app/latihan-sheet/sum-uang-jajan')
            ->assertOk()->assertSee('Total Uang Jajan Versi Saya');
        $this->actingAs($this->userSiswa)->postJson('/app/latihan-sheet/sum-uang-jajan/cek',
            ['rumus' => '=SUM(B2:B3)'])->assertOk()->assertJson(['benar' => true]);
        // Guru lain tetap melihat soal bawaan asli.
        $guruLain = User::factory()->create(['role' => 'guru']);
        $guruLain->kelasMengajar()->syncWithoutDetaching([$this->siswa->kelas_id]);
        $this->actingAs($guruLain)->get('/app/latihan-sheet-guru?kelompok=latihan-sum')
            ->assertOk()->assertSee('Total Uang Jajan Seminggu')->assertDontSee('Versi Saya');
        // Hapus soal bawaan hanya untuk guru ini.
        $this->actingAs($this->guru)->delete('/app/latihan-sheet-guru/soal-bawaan/sum-kantin')
            ->assertRedirect()->assertSessionHas('success');
        $this->actingAs($this->guru)->get('/app/latihan-sheet-guru?kelompok=latihan-sum')
            ->assertOk()->assertDontSee('edit_bawaan=sum-kantin', false);
        $this->actingAs($guruLain)->get('/app/latihan-sheet-guru?kelompok=latihan-sum')
            ->assertOk()->assertSee('Penjualan Kantin Hari Ini');
        $this->actingAs($this->userSiswa)->get('/app/latihan-sheet/kelompok/latihan-sum')
            ->assertOk()->assertDontSee('Penjualan Kantin Hari Ini');
        $this->actingAs($this->userSiswa)->get('/app/latihan-sheet/sum-kantin')
            ->assertOk()->assertSee('belum diaktifkan guru');
    }

    public function test_filter_kelompok_dan_popup_centang_kelas_paket(): void
    {
        // Filter kelompok tampil, grid tombol kelas tidak ada di halaman;
        // kelas hanya di popup centang (Wahyu 18 Des 2026).
        $kelasKedua = Kelas::create(['nama_kelas' => 'VII Uji Popup', 'tingkat' => 7]);
        $this->guru->kelasMengajar()->syncWithoutDetaching([$kelasKedua->id]);
        $this->actingAs($this->guru)->get('/app/latihan-sheet-guru?kelompok=latihan-sum')
            ->assertOk()->assertSee('Filter Kelompok Soal')
            ->assertSee('id="filter-kelompok-soal" name="kelompok"', false)
            ->assertSee('<option value="latihan-sum" selected', false)
            ->assertDontSee('type="radio" name="kelompok"', false)
            ->assertSee('Aktifkan Paket untuk Kelas')
            ->assertSee('<dialog id="popup-kelas-paket"', false)
            ->assertSee('type="checkbox" name="kelas_ids[]"', false)
            ->assertDontSee('· Nonaktif')->assertDontSee('Aktifkan paket Latihan SUM untuk kelas');

        // Centang dua kelas sekaligus: paket aktif di keduanya, menu siswa tampil.
        $this->actingAs($this->guru)->post('/app/latihan-sheet-guru/kelompok-kelas', [
            'kelompok' => 'latihan-sum',
            'kelas_ids' => [$this->siswa->kelas_id, $kelasKedua->id],
        ])->assertRedirect()->assertSessionHas('success');
        $this->assertContains('latihan-sum', LatihanSheetPengaturan::kelompokAktif($this->siswa->kelas_id));
        $this->assertContains('latihan-sum', LatihanSheetPengaturan::kelompokAktif($kelasKedua->id));
        $this->actingAs($this->userSiswa)->get('/app/latihan-sheet')->assertOk()->assertSee('Latihan SUM');

        // Kelas bukan ampuan ditolak.
        $kelasBukanAmpuan = Kelas::whereNotIn('id', [$this->siswa->kelas_id, $kelasKedua->id])->first();
        if ($kelasBukanAmpuan) {
            $this->actingAs($this->guru)->post('/app/latihan-sheet-guru/kelompok-kelas', [
                'kelompok' => 'latihan-sum', 'kelas_ids' => [$kelasBukanAmpuan->id],
            ])->assertForbidden();
        }

        // Hilangkan semua centang: paket nonaktif, menu siswa hilang (halaman ramah).
        $this->actingAs($this->guru)->post('/app/latihan-sheet-guru/kelompok-kelas', [
            'kelompok' => 'latihan-sum', 'kelas_ids' => [],
        ])->assertRedirect()->assertSessionHas('success');
        $this->assertNotContains('latihan-sum', LatihanSheetPengaturan::kelompokAktif($this->siswa->kelas_id));
        $this->actingAs($this->userSiswa)->get('/app/latihan-sheet')
            ->assertOk()->assertSee('Latihan Sheet belum diaktifkan guru untuk kelasmu.');
    }
}
