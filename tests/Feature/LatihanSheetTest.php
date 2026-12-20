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
            ->assertSee('tulis rumus di sini')->assertDontSee('>?</td>', false)
            // Formula bar tidak boleh membocorkan jawaban sebagai placeholder.
            ->assertDontSee('placeholder="=SUM(B2:B5)"', false)
            ->assertSee('placeholder="Tulis rumusmu di sini"', false)
            // Placeholder sel target pendek agar tidak terpotong di kolom 120px,
            // judul kolom putih di atas hijau agar terbaca (Wahyu 20 Des 2026).
            ->assertSee('placeholder="Ketuk di sini"', false)
            ->assertDontSee('placeholder="Ketuk, tulis rumus"', false)
            ->assertSee('uppercase tracking-wide text-white', false)
            // Judul kolom tabel fleksibel siswa: putih di atas hijau, latar
            // hijau di th agar tidak tertimpa header lengket warna kertas.
            ->assertSee('bg-[#17663B] text-white', false)
            // Tombol Berikutnya ke soal tema sama tersedia.
            ->assertSee('id="btn-berikutnya"', false);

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

    public function test_soal_tabel_kolom_baris_fleksibel_multi_target(): void
    {
        // Tabel contoh Wahyu: Nama/MTK/B Inggris/B Indonesia/Jumlah/Rata-rata.
        $payload = [
            'kelompok' => 'Latihan SUM', 'judul' => 'Jumlah dan Rata-rata Nilai',
            'cerita' => 'Nilai tiga mata pelajaran lima siswa tercatat di tabel.',
            'tugas' => 'Isi kolom Jumlah Nilai dengan SUM dan Nilai Rata-rata dengan AVERAGE.',
            'mode_tabel' => 1,
            'kolom_judul' => ['Nama', 'MTK', 'B Inggris', 'B Indonesia', 'Jumlah Nilai', 'Nilai Rata-rata'],
            'kolom_target' => [0, 0, 0, 0, 1, 1],
            'kolom_fungsi' => ['', '', '', '', 'SUM', 'AVERAGE'],
            'kolom_rumus' => ['', '', '', '', '=SUM(B2:D2)', '=AVERAGE(B2:D2)'],
            'sel_data' => [
                ['Rini', '75', '65', '80', '', ''],
                ['Hasan', '90', '75', '85', '', ''],
                ['Endah', '95', '60', '88', '', ''],
                ['Richi', '50', '55', '67', '', ''],
                ['Sindy', '70', '60', '65', '', ''],
            ],
            'petunjuk' => "Jumlah memakai SUM mendatar.\nRata-rata memakai AVERAGE mendatar.",
            'pembahasan' => 'Jumlah =SUM(B2:D2), rata-rata =AVERAGE(B2:D2), digeser per baris.',
        ];
        // Uji Soal: jawaban semua sel dihitung sistem (220 dan 73,33 baris pertama).
        $this->actingAs($this->guru)->post('/app/latihan-sheet-guru/soal-baru',
            array_merge($payload, ['aksi' => 'uji']))
            ->assertRedirect()->assertSessionHas('success', fn ($p) => str_contains($p, 'Uji lulus')
                && str_contains($p, 'Jumlah Nilai baris pertama = 220')
                && str_contains($p, '10 sel') === false && str_contains($p, '(5 sel)'));
        // Rumus contoh tanpa fungsi wajib ditolak.
        $salah = $payload; $salah['kolom_rumus'][4] = '=B2+C2+D2';
        $this->actingAs($this->guru)->post('/app/latihan-sheet-guru/soal-baru',
            array_merge($salah, ['aksi' => 'terbit']))
            ->assertRedirect()->assertSessionHasErrors('mode_tabel');

        $this->actingAs($this->guru)->post('/app/latihan-sheet-guru/soal-baru',
            array_merge($payload, ['aksi' => 'terbit']))
            ->assertRedirect()->assertSessionHas('success');
        $soal = \App\Models\LatihanSheetSoalGuru::where('judul', 'Jumlah dan Rata-rata Nilai')->firstOrFail();
        $this->assertNotNull($soal->tabel());
        $this->assertCount(6, $soal->tabel()['kolom']);
        $this->assertCount(5, $soal->tabel()['baris']);

        $this->aktifkanPaket(['latihan-sum']);
        $this->actingAs($this->guru)->post('/app/latihan-sheet-guru/soal-kelas', [
            'soal_kode' => $soal->kode(), 'kelas_ids' => [$this->siswa->kelas_id],
        ])->assertRedirect()->assertSessionHas('success');

        // Halaman siswa: tabel lebar, sel target E dan F tiap baris.
        $this->actingAs($this->userSiswa)->get('/app/latihan-sheet/' . $soal->kode())
            ->assertOk()->assertSee('Jumlah Nilai')->assertSee('Nilai Rata-rata')
            ->assertSee('data-sel="E2"', false)->assertSee('data-sel="F6"', false)
            ->assertSee('overflow-x-auto', false);

        $rumusBenar = [];
        for ($r = 2; $r <= 6; $r++) {
            $rumusBenar['E' . $r] = "=SUM(B{$r}:D{$r})";
            $rumusBenar['F' . $r] = "=AVERAGE(B{$r}:D{$r})";
        }
        // Sebagian salah: belum selesai, tanda per sel dari server.
        $sebagian = $rumusBenar; $sebagian['E3'] = '=SUM(B2:D2)'; $sebagian['F2'] = '=SUM(B2:D2)';
        $this->actingAs($this->userSiswa)->postJson('/app/latihan-sheet/' . $soal->kode() . '/cek',
            ['rumus_sel' => $sebagian])
            ->assertOk()->assertJson(['benar' => false])
            ->assertJsonPath('hasil_sel.E2.benar', true)
            ->assertJsonPath('hasil_sel.E2.hasil', 220)
            ->assertJsonPath('hasil_sel.E3.benar', false)
            ->assertJsonPath('hasil_sel.F2.benar', false);
        $this->assertFalse((bool) LatihanSheetProgres::where('siswa_id', $this->siswa->id)
            ->where('soal_kode', $soal->kode())->value('selesai'));

        // Semua benar: selesai, pembahasan tampil.
        $this->actingAs($this->userSiswa)->postJson('/app/latihan-sheet/' . $soal->kode() . '/cek',
            ['rumus_sel' => $rumusBenar])
            ->assertOk()->assertJson(['benar' => true])
            ->assertJsonPath('hasil_sel.F6.benar', true)
            ->assertJsonPath('pembahasan', 'Jumlah =SUM(B2:D2), rata-rata =AVERAGE(B2:D2), digeser per baris.');
        $this->assertTrue((bool) LatihanSheetProgres::where('siswa_id', $this->siswa->id)
            ->where('soal_kode', $soal->kode())->value('selesai'));

        // Edit soal tabel: formulir terisi mode tabel.
        $this->actingAs($this->guru)->get('/app/latihan-sheet-guru?kelompok=latihan-sum&edit=' . $soal->id)
            ->assertOk()->assertSee('Soal tabel banyak kolom')
            ->assertSee('editor-tabel', false)->assertSee('Jumlah dan Rata-rata Nilai')
            // Lebar kolom editor mengikuti judul (colgroup + table-fixed), bukan melebar bebas.
            ->assertSee('id="kolom-tabel"', false)->assertSee('table-fixed', false);
    }

    public function test_soal_tabel_isian_siswa_dan_perhitungan_drag(): void
    {
        $payload = [
            'kelompok' => 'Latihan SUM', 'judul' => 'Isi Nilai Lalu Jumlahkan',
            'cerita' => 'Nilai MTK dan B Inggris dua siswa diberikan guru di kelas.',
            'tugas' => 'Ketik nilai pada sel isian, lalu jumlahkan dengan SUM.',
            'mode_tabel' => 1,
            'kolom_judul' => ['Nama', 'MTK', 'B Inggris', 'Jumlah'],
            'kolom_jenis' => ['data', 'isian', 'isian', 'hitung'],
            'kolom_fungsi' => ['', '', '', 'SUM'],
            'kolom_rumus' => ['', '', '', '=SUM(B2:C2)'],
            // Lebar manual guru semua kolom termasuk nama.
            'kolom_lebar' => ['lebar', 'sempit', 'lebar', 'sedang'],
            'sel_data' => [['Ani', '987', '13', ''], ['Budi', '40', '60', '']],
            'petunjuk' => 'Isi dulu nilainya, lalu =SUM(B2:C2).',
            'pembahasan' => 'Jumlah Ani 1000, Budi 100.',
        ];
        $this->actingAs($this->guru)->post('/app/latihan-sheet-guru/soal-baru',
            array_merge($payload, ['aksi' => 'terbit']))
            ->assertRedirect()->assertSessionHas('success');
        $soal = \App\Models\LatihanSheetSoalGuru::where('judul', 'Isi Nilai Lalu Jumlahkan')->firstOrFail();
        $this->assertSame(['lebar', 'sempit', 'lebar', 'sedang'],
            array_column($soal->tabel()['kolom'], 'lebar'));
        $this->aktifkanPaket(['latihan-sum']);
        $this->actingAs($this->guru)->post('/app/latihan-sheet-guru/soal-kelas', [
            'soal_kode' => $soal->kode(), 'kelas_ids' => [$this->siswa->kelas_id],
        ])->assertRedirect()->assertSessionHas('success');

        // Kunci isian tidak bocor ke halaman siswa; drag + tombol salin ada.
        $this->actingAs($this->userSiswa)->get('/app/latihan-sheet/' . $soal->kode())
            ->assertOk()->assertSee('data-jenis="isian"', false)
            ->assertSee('pegangan-drag', false)->assertSee('Salin Rumus ke Bawah')
            ->assertSee('sp-lebar-84', false)->assertSee('sp-lebar-180', false)
            ->assertDontSee('987');

        $jawaban = ['B2' => '987', 'C2' => '13', 'D2' => '=SUM(B2:C2)',
            'B3' => '40', 'C3' => '60', 'D3' => '=SUM(B3:C3)'];
        $salah = $jawaban; $salah['B3'] = '41';
        $this->actingAs($this->userSiswa)->postJson('/app/latihan-sheet/' . $soal->kode() . '/cek',
            ['rumus_sel' => $salah])->assertOk()->assertJson(['benar' => false])
            ->assertJsonPath('hasil_sel.B3.benar', false)
            ->assertJsonPath('hasil_sel.D3.benar', true);
        $this->actingAs($this->userSiswa)->postJson('/app/latihan-sheet/' . $soal->kode() . '/cek',
            ['rumus_sel' => $jawaban])->assertOk()->assertJson(['benar' => true]);
    }

    public function test_isian_siswa_tanpa_kunci_boleh_hanya_perhitungan_wajib_kunci(): void
    {
        // Wahyu 20 Des 2026: kolom Isian Siswa "Ulangan TP 4" tanpa kunci
        // tidak boleh ditolak; hanya Perhitungan wajib rumus kunci.
        $payload = [
            'kelompok' => 'Latihan SUM', 'judul' => 'Nilai Ulangan Sendiri',
            'cerita' => 'Ketik nilai ulanganmu sendiri.',
            'tugas' => 'Isi nilai TP 4 dan TP 5, lalu jumlahkan.',
            'mode_tabel' => 1,
            'kolom_judul' => ['Nama', 'Ulangan TP 4', 'Ulangan TP 5', 'Jumlah'],
            'kolom_jenis' => ['data', 'isian', 'isian', 'hitung'],
            'kolom_fungsi' => ['', '', '', 'SUM'],
            'kolom_rumus' => ['', '', '', '=SUM(B2:C2)'],
            'sel_data' => [['Ani', '', '', ''], ['Budi', '', '', '']],
            'petunjuk' => 'Isi nilaimu, lalu jumlahkan.',
            'pembahasan' => 'Jumlah dihitung dari isianmu.',
        ];
        $this->actingAs($this->guru)->post('/app/latihan-sheet-guru/soal-baru',
            array_merge($payload, ['aksi' => 'terbit']))
            ->assertRedirect()->assertSessionHas('success')
            ->assertSessionDoesntHaveErrors();
        $soal = \App\Models\LatihanSheetSoalGuru::where('judul', 'Nilai Ulangan Sendiri')->firstOrFail();
        $this->aktifkanPaket(['latihan-sum']);
        $this->actingAs($this->guru)->post('/app/latihan-sheet-guru/soal-kelas', [
            'soal_kode' => $soal->kode(), 'kelas_ids' => [$this->siswa->kelas_id],
        ])->assertRedirect()->assertSessionHas('success');
        // Siswa mengisi nilai sendiri; Perhitungan dinilai dari isian itu.
        $this->actingAs($this->userSiswa)->postJson('/app/latihan-sheet/' . $soal->kode() . '/cek',
            ['rumus_sel' => ['B2' => '80', 'C2' => '90', 'D2' => '=SUM(B2:C2)',
                'B3' => '70', 'C3' => '60', 'D3' => '=SUM(B3:C3)']])
            ->assertOk()->assertJson(['benar' => true]);
        // Perhitungan tanpa rumus kunci tetap ditolak.
        $payload['judul'] = 'Tanpa Kunci Hitung';
        $payload['kolom_rumus'] = ['', '', '', ''];
        $this->actingAs($this->guru)->post('/app/latihan-sheet-guru/soal-baru',
            array_merge($payload, ['aksi' => 'terbit']))
            ->assertRedirect()->assertSessionHasErrors();
    }

    public function test_judul_kolom_tabel_siswa_putih_di_atas_hijau(): void
    {
        // Header lengket overflow-x-auto berlatar kertas menimpa hijau baris
        // judul sehingga teks putih tak terlihat (Wahyu 20 Des 2026); CSS
        // harus memasang latar hijau langsung di th baris judul.
        $css = file_get_contents(resource_path('css/app.css'));
        $this->assertStringContainsString(
            'div.overflow-x-auto > table thead tr.text-white th', $css);
        $this->assertStringContainsString(
            'table thead tr.text-white th { color: #FFFFFF; background: #17663B; }', $css);
        $this->assertStringContainsString('#tabel-editor thead th', $css);
    }

    public function test_sum_ke_kanan_mencakup_semua_ulangan_tidak_ditandai_salah(): void
    {
        // Kasus Wahyu 20 Des 2026: ulangan isian bebas B-F, Jumlah G,
        // kunci guru tersimpan sempit =SUM(B2:E2); siswa =SUM(B2:F2)
        // hasil 368 dst benar tetapi ditandai salah semua baris.
        $payload = [
            'kelompok' => 'Latihan SUM', 'judul' => 'Jumlah Nilai Ulangan',
            'cerita' => 'Ketik nama dan nilai ulanganmu.',
            'tugas' => 'Gunakan rumus SUM dan AVERAGE untuk menghitungnya.',
            'mode_tabel' => 1,
            'kolom_judul' => ['Nama Siswa', 'Ulangan TP 1', 'Ulangan TP 2', 'Ulangan TP 3',
                'Ulangan TP 4', 'Ulangan TP 5', 'Jumlah Nilai (SUM)', 'Rata-rata (AVERAGE)'],
            'kolom_jenis' => ['data', 'isian', 'isian', 'isian', 'isian', 'isian', 'hitung', 'hitung'],
            'kolom_fungsi' => ['', '', '', '', '', '', 'SUM', 'AVERAGE'],
            'kolom_rumus' => ['', '', '', '', '', '', '=SUM(B2:F2)', '=AVERAGE(B2:F2)'],
            'sel_data' => array_fill(0, 5, ['Siswa', '', '', '', '', '', '', '']),
            'petunjuk' => 'Jumlahkan semua ulangan.',
            'pembahasan' => 'Jumlah =SUM(B2:F2).',
        ];
        // Kunci sempit B2:E2 kini ditolak saat guru menyimpan.
        $sempit = $payload;
        $sempit['kolom_rumus'] = ['', '', '', '', '', '', '=SUM(B2:E2)', '=AVERAGE(B2:E2)'];
        $this->actingAs($this->guru)->post('/app/latihan-sheet-guru/soal-baru',
            array_merge($sempit, ['aksi' => 'terbit']))
            ->assertRedirect()->assertSessionHasErrors('mode_tabel');
        // Soal lama yang kuncinya sudah terlanjur sempit: simulasikan
        // dengan mengubah tabel tersimpan langsung.
        $this->actingAs($this->guru)->post('/app/latihan-sheet-guru/soal-baru',
            array_merge($payload, ['aksi' => 'terbit']))
            ->assertRedirect()->assertSessionHas('success');
        $soal = \App\Models\LatihanSheetSoalGuru::where('judul', 'Jumlah Nilai Ulangan')->firstOrFail();
        $tabel = $soal->tabel();
        $tabel['kolom'][6]['rumus'] = '=SUM(B2:E2)';
        $tabel['kolom'][7]['rumus'] = '=AVERAGE(B2:E2)';
        $soal->tabel_json = json_encode($tabel);
        $soal->save();
        $this->aktifkanPaket(['latihan-sum']);
        $this->actingAs($this->guru)->post('/app/latihan-sheet-guru/soal-kelas', [
            'soal_kode' => $soal->kode(), 'kelas_ids' => [$this->siswa->kelas_id],
        ])->assertRedirect()->assertSessionHas('success');
        $nilai = [[70, 80, 78, 80, 60], [80, 85, 84, 81, 79], [82, 86, 85, 80, 80],
            [65, 70, 67, 60, 78], [72, 73, 70, 70, 70]];
        $jawaban = [];
        foreach ($nilai as $i => $barisNilai) {
            $r = $i + 2;
            foreach ($barisNilai as $j => $n) $jawaban[chr(66 + $j) . $r] = (string) $n;
            $jawaban['G' . $r] = "=SUM(B{$r}:F{$r})";
            $jawaban['H' . $r] = "=AVERAGE(B{$r}:F{$r})";
        }
        $this->actingAs($this->userSiswa)->postJson('/app/latihan-sheet/' . $soal->kode() . '/cek',
            ['rumus_sel' => $jawaban])
            ->assertOk()->assertJson(['benar' => true])
            ->assertJsonPath('hasil_sel.G2.benar', true)
            ->assertJsonPath('hasil_sel.G2.hasil', 368)
            ->assertJsonPath('hasil_sel.H6.benar', true);
    }

    public function test_isian_kunci_sebagian_soal_lama_tidak_dinilai(): void
    {
        // Kasus Wahyu 20 Des 2026 (tangkapan layar): soal lama kunci
        // isian terisi sebagian — Nama + Ulangan TP 1-3 berkunci sisa
        // validasi lama, TP 4-5 kosong. Siswa mengetik nama dan nilai
        // sendiri tetapi ditandai salah, "2 dari 25 sel benar".
        // Isian bebas tidak dinilai, tidak dihitung, tidak disilang;
        // hanya Perhitungan yang dinilai dari ketikan siswa.
        $payload = [
            'kelompok' => 'Soal Cerita', 'judul' => 'Perhitungan Total Nilai dan Nilai Rata Rata',
            'cerita' => 'Guru mencatat hasil nilai siswa mulai dari TP 1 sampai TP 5.',
            'tugas' => 'Gunakan rumus SUM dan AVERAGE untuk menghitungnya.',
            'mode_tabel' => 1,
            'kolom_judul' => ['Nama Siswa', 'Ulangan TP 1', 'Ulangan TP 2', 'Ulangan TP 3',
                'Ulangan TP 4', 'Ulangan TP 5', 'Jumlah Nilai (SUM)'],
            'kolom_jenis' => ['isian', 'isian', 'isian', 'isian', 'isian', 'isian', 'hitung'],
            'kolom_fungsi' => ['', '', '', '', '', '', 'SUM'],
            'kolom_rumus' => ['', '', '', '', '', '', '=SUM(B2:F2)'],
            'sel_data' => [
                ['Contoh', '75', '75', '75', '', '', ''],
                ['Contoh', '75', '75', '75', '', '', ''],
                ['Contoh', '75', '75', '75', '', '', ''],
                ['Contoh', '75', '75', '75', '', '', ''],
                ['Contoh', '75', '75', '75', '', '', ''],
            ],
            'petunjuk' => 'Jumlahkan semua ulangan.',
            'pembahasan' => 'Jumlah =SUM(B2:F2).',
        ];
        $this->actingAs($this->guru)->post('/app/latihan-sheet-guru/soal-baru',
            array_merge($payload, ['aksi' => 'terbit']))
            ->assertRedirect()->assertSessionHas('success')
            ->assertSessionDoesntHaveErrors();
        $soal = \App\Models\LatihanSheetSoalGuru::where('judul', 'Perhitungan Total Nilai dan Nilai Rata Rata')->firstOrFail();
        $this->aktifkanPaket(['soal-cerita']);
        $this->actingAs($this->guru)->post('/app/latihan-sheet-guru/soal-kelas', [
            'soal_kode' => $soal->kode(), 'kelas_ids' => [$this->siswa->kelas_id],
        ])->assertRedirect()->assertSessionHas('success');
        $nama = ['Ahmad', 'Hsgd', 'Hdhd', 'Udhd', 'Udhd'];
        $nilai = [[80, 90, 87, 88, 60], [90, 90, 70, 80, 79], [80, 95, 90, 90, 80],
            [80, 99, 86, 90, 78], [70, 93, 88, 90, 70]];
        $jawaban = [];
        foreach ($nilai as $i => $barisNilai) {
            $r = $i + 2;
            $jawaban['A' . $r] = $nama[$i];
            foreach ($barisNilai as $j => $n) $jawaban[chr(66 + $j) . $r] = (string) $n;
            $jawaban['G' . $r] = "=SUM(B{$r}:F{$r})";
        }
        $respons = $this->actingAs($this->userSiswa)
            ->postJson('/app/latihan-sheet/' . $soal->kode() . '/cek', ['rumus_sel' => $jawaban])
            ->assertOk()->assertJson(['benar' => true])
            ->assertJsonPath('hasil_sel.G2.benar', true)
            ->assertJsonPath('hasil_sel.G2.hasil', 405);
        // Hanya sel Perhitungan yang dinilai: isian tidak ada di hasil.
        $this->assertSame(['G2', 'G3', 'G4', 'G5', 'G6'],
            array_keys($respons->json('hasil_sel')));
    }
}
