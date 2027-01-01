<?php

namespace Tests\Feature;

use App\Models\LatihanSheetHasil;
use App\Models\LatihanSheetSoal;
use App\Models\Siswa;
use App\Models\User;
use App\Support\RumusSheet;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LatihanSheetBaruTest extends TestCase
{
    use RefreshDatabase;

    public function test_30_soal_mudah_dan_alur_siswa_guru(): void
    {
        $this->withoutVite();
        $this->artisan('db:seed');
        $this->assertSame(30, LatihanSheetSoal::where('kelas', 7)->where('tingkat', 'mudah')->count());
        $this->assertSame(5, LatihanSheetSoal::where('fungsi', 'IF')->count());
        $siswa = Siswa::firstOrFail();
        $html = $this->actingAs($siswa->user)->get('/app/latihan-sheet')->assertOk()->getContent();
        $this->assertStringContainsString('Mudah', $html);
        $this->actingAs($siswa->user)->get('/app/latihan-sheet/mudah')->assertOk()->assertSee('SUM');
        $soal = LatihanSheetSoal::where('fungsi', 'SUM')->orderBy('urutan')->firstOrFail();
        $this->actingAs($siswa->user)->get('/app/latihan-sheet/soal/'.$soal->id)->assertOk()->assertSee($soal->judul);
        $this->actingAs($siswa->user)->post('/app/latihan-sheet/soal/'.$soal->id.'/cek',
            ['rumus' => $soal->rumus_diharapkan, 'petunjuk_dipakai' => 1])->assertSessionHas('success');
        $h = LatihanSheetHasil::where('siswa_id', $siswa->id)->where('soal_id', $soal->id)->firstOrFail();
        $this->assertTrue($h->benar);
        $this->assertSame(1, $h->percobaan);
        $this->assertSame(1, $h->petunjuk_dipakai);
        $this->assertSame($soal->rumus_diharapkan, $h->rumus_siswa);
        $guru = User::where('role', 'guru')->firstOrFail();
        $this->actingAs($guru)->get('/app/latihan-sheet-guru?tab=kelola')->assertOk()->assertSee('Tambah Soal');
        // Klik tab Hasil Siswa: kosong dulu, data kelas belum ditampilkan.
        $kosongHtml = $this->actingAs($guru)->get('/app/latihan-sheet-guru?tab=hasil')->assertOk()->assertSee('Hasil Siswa')->getContent();
        $this->assertStringContainsString('Data siswa belum ditampilkan', $kosongHtml);
        // Keterangan kosong kartu info seperti Presensi Kelas.
        $this->assertStringContainsString('Silakan Pilih Kelas Terlebih Dahulu', $kosongHtml);
        $this->assertStringContainsString('bg-blue-50 border border-blue-200 rounded-2xl', $kosongHtml);
        $this->assertStringNotContainsString('ls-tabel-hasil', $kosongHtml);
        $this->assertStringNotContainsString('Ringkasan kelas', $kosongHtml);
        // Tanpa filter Tanggal dan tombol Unduh Excel; filter kartu seperti Presensi Kelas.
        $this->assertStringNotContainsString('name="tanggal"', $kosongHtml);
        $this->assertStringNotContainsString('Unduh Excel (CSV)', $kosongHtml);
        $this->assertStringContainsString('Filter Tampilan', $kosongHtml);
        $this->assertMatchesRegularExpression('/Filter Kelas.*name="fungsi".*w-full flex items-center justify-center.*Tampilkan\s*<\/button>/s', $kosongHtml);
        // Filter kelas awal "Pilih Kelas", belum ada kelas terpilih.
        $this->assertMatchesRegularExpression('/<option value="" selected>Pilih Kelas<\/option>/', $kosongHtml);
        // Tampilkan tanpa memilih kelas tetap kosong.
        $tanpaKelas = $this->actingAs($guru)->get('/app/latihan-sheet-guru?tab=hasil&tampil_hasil=1')->assertOk()->getContent();
        $this->assertStringNotContainsString('ls-tabel-hasil', $tanpaKelas);
        $hasilHtml = $this->actingAs($guru)->get('/app/latihan-sheet-guru?tab=hasil&tampil_hasil=1&kelas_id='.$siswa->kelas_id)->assertOk()->getContent();
        // Tabel muat HP tanpa geser: wadah bukan overflow-x-auto, ringkasan tidak nowrap.
        $this->assertStringContainsString('ls-hasil-wrap', $hasilHtml);
        $this->assertStringContainsString('ls-ringkas-siswa', $hasilHtml);
        $this->assertStringNotContainsString('whitespace-nowrap">Selesai', $hasilHtml);
        $css = file_get_contents(__DIR__.'/../../resources/css/app.css');
        foreach (['table.ls-tabel-hasil{width:100%;max-width:100%;table-layout:fixed',
            '.ls-kolom-nama{width:52%}', '.ls-kolom-ringkas{width:36%}',
            '.ls-ringkas-siswa{font-size:12.5px;line-height:1.35;white-space:normal}'] as $t) {
            $this->assertStringContainsString($t, $css);
        }
        // Judul tabel wajib di thead agar hover tbody tidak memutihkan judul; data di tbody.
        $this->assertMatchesRegularExpression('/<thead><tr class="bg-emerald-800 text-white"><th scope="col"[^>]*>Nama<\/th>/', $hasilHtml);
        $this->assertStringContainsString('</thead>', $hasilHtml);
        $this->assertStringContainsString('<tbody>', $hasilHtml);
        $this->actingAs($guru)->post('/app/latihan-sheet-guru/soal', [
            'judul' => 'Soal Guru', 'kelas' => 7, 'tingkat' => 'sedang', 'fungsi' => 'SUM', 'cerita' => 'Total?',
            'tabel' => '[["Barang","Harga"],["Buku",8000],["Total",""]]', 'sel_target' => 'B3',
            'rumus_diharapkan' => '=SUM(B2:B2)', 'pemeriksaan' => 'wajib_fungsi',
            'petunjuk1' => 'Harga di B2.', 'petunjuk2' => 'SUM menjumlahkan.', 'petunjuk3' => 'Bentuk =SUM(A1:A2).'])
            ->assertSessionHas('success');
        $this->assertDatabaseHas('latihan_sheet_soals', ['judul' => 'Soal Guru']);
    }

    public function test_evaluator_if_dan_rentang(): void
    {
        $soal = LatihanSheetSoal::make(['fungsi' => 'IF', 'pemeriksaan' => 'wajib_fungsi',
            'tabel' => [['Nama', 'Nilai', 'Ket'], ['Andi', 80, '']], 'rumus_diharapkan' => '=IF(B2>=75;"Lulus";"Remedial")']);
        $this->assertTrue(RumusSheet::benar('=IF(B2>=75;"Lulus";"Remedial")', $soal));
        $this->assertFalse(RumusSheet::benar('=IF(B2>=90;"Lulus";"Remedial")', $soal));
    }

    public function test_layar_soal_persis_excel_mini_v8_tabel_tampil(): void
    {
        $this->withoutVite();
        $this->artisan('db:seed');
        $siswa = Siswa::firstOrFail();
        $soal = LatihanSheetSoal::where('judul', 'like', '%Belanja Alat Tulis%')->first()
          ?? LatihanSheetSoal::where('fungsi', 'SUM')->orderBy('urutan')->firstOrFail();
        $html = $this->actingAs($siswa->user)->get('/app/latihan-sheet/soal/'.$soal->id)->assertOk()->getContent();
        // Struktur kartu v8: bar fx, Hasil, tabel di antara kotak rumus dan +Baris.
        foreach (['id="addr"', 'id="fxbtn"', 'fx ▾', 'id="formula"', 'Hasil:', 'id="grid"', 'gridwrap ls-tabel-geser', 'Ketuk sel target'] as $penanda) {
            $this->assertStringContainsString($penanda, $html);
        }
        // Soal: tanpa tombol tambah baris/kolom, grid sesuai tabel soal saja.
        $this->assertStringNotContainsString('+ Baris', $html);
        $this->assertStringNotContainsString('+ Kolom', $html);
        $this->assertGreaterThan(strpos($html, 'id="formula"'), strpos($html, 'id="grid"'));
        // Data tabel soal ikut terkirim ke mesin v8 dan sel target jadi sel aktif awal.
        $this->assertStringContainsString('data-target="'.$soal->sel_target.'"', $html);
        $this->assertStringContainsString((string) $soal->tabel[0][0], $html);
        $this->assertStringContainsString((string) $soal->tabel[1][0], $html);
    }

    public function test_form_guru_label_terlihat_dan_editor_tabel_tanpa_json(): void
    {
        $this->withoutVite();
        $this->artisan('db:seed');
        $guru = User::where('role', 'guru')->firstOrFail();
        LatihanSheetHasil::query()->delete();
        $html = $this->actingAs($guru)->get('/app/latihan-sheet-guru?tab=kelola')->assertOk()->getContent();
        foreach (['Judul soal', 'Cerita soal', 'Tabel data soal', 'Sel target', 'Rumus yang diharapkan', 'Cara pemeriksaan', 'Petunjuk 1', 'data-editor-tabel', 'data-tambah-baris', 'data-tambah-kolom', 'name="tabel_sel[0][]"', 'ls-tabel-geser', 'ls-tabel-soal', 'Geser tabel ke samping'] as $t) {
            $this->assertStringContainsString($t, $html);
        }
        $this->assertStringNotContainsString('Tabel JSON', $html);
        // Editor seperti gambar Wahyu: header hijau A · Judul, nomor baris, target kuning.
        foreach (['ls-editor-grid', 'ls-huruf-kolom', 'A ·', 'B ·', 'ls-nomor-baris', 'ls-baris-target', 'ls-sel-target', 'ls-angka', 'placeholder="Ketuk di sini"'] as $t) {
            $this->assertStringContainsString($t, $html);
        }
        $this->assertGreaterThanOrEqual(13, substr_count($html, '<label'));
        $this->actingAs($guru)->post('/app/latihan-sheet-guru/soal', [
            'judul' => 'Soal Editor', 'kelas' => 7, 'tingkat' => 'mudah', 'fungsi' => 'SUM', 'cerita' => 'Total?',
            'tabel_sel' => [['Barang', 'Harga'], ['Buku', '8000'], ['Total', '']], 'sel_target' => 'B3',
            'rumus_diharapkan' => '=SUM(B2:B2)', 'pemeriksaan' => 'wajib_fungsi',
            'petunjuk1' => 'Harga di kolom B.', 'petunjuk2' => 'SUM menjumlahkan.', 'petunjuk3' => 'Bentuk =SUM(A1:A2).'])
            ->assertSessionHas('success');
        $soal = LatihanSheetSoal::where('judul', 'Soal Editor')->firstOrFail();
        $this->assertSame([['Barang', 'Harga'], ['Buku', 8000], ['Total', '']], $soal->tabel);
    }

    public function test_audit_guru_kelola_dan_hasil_per_kelas(): void
    {
        $this->withoutVite();
        $this->artisan('db:seed');
        $guru = User::where('role', 'guru')->firstOrFail();
        LatihanSheetHasil::query()->delete();
        $html = $this->actingAs($guru)->get('/app/latihan-sheet-guru?tab=kelola')->assertOk()->getContent();
        $this->assertStringNotContainsString('Jumlah soal tiap kelompok', $html);
        $this->assertStringNotContainsString('Mudah SUM kelas 7: 5 soal', $html);
        $this->assertStringContainsString('Tampilkan Soal', $html);
        // Filter kartu seperti Presensi Kelas: label, dropdown selebar kartu, tombol besar di bawah.
        $this->assertStringContainsString('Filter Tampilan', $html);
        $this->assertStringContainsString('Silakan Pilih Saringan Terlebih Dahulu', $html);
        $this->assertMatchesRegularExpression('/Filter Kelas.*name="fungsi".*w-full flex items-center justify-center.*Tampilkan Soal\s*<\/button>/s', $html);
        $this->assertStringNotContainsString('>Ringkasan<', $html);
        $this->assertStringContainsString('Tambah Soal', $html);
        $this->assertStringNotContainsString('Saring tingkat', $html);
        $this->assertStringNotContainsString('Belanja Alat Tulis', $html);
        $html = $this->actingAs($guru)->get('/app/latihan-sheet-guru?tab=kelola&tampil=1&fungsi=SUM')->assertOk()->getContent();
        $this->assertStringNotContainsString(' siswa ·', $html);
        $this->assertStringNotContainsString('% benar', $html);
        $this->assertStringContainsString('Nonaktifkan', $html);
        $this->assertStringContainsString('data-menu-aksi', $html);
        $this->assertStringContainsString('⋮', $html);
        $this->assertStringContainsString('Kelas 7 · Mudah · SUM', $html);
        $this->assertStringContainsString('data-form-edit hidden', $html);
        $this->assertStringNotContainsString('>Aktifkan<', $html);
        $this->actingAs($guru)->get('/app/latihan-sheet-guru?tab=kelola&tampil=1&kelas=9')
            ->assertOk()->assertSee('Tidak ada soal untuk saringan ini');
        $siswa = Siswa::firstOrFail();
        $html = $this->actingAs($guru)->get('/app/latihan-sheet-guru?tab=hasil&tampil_hasil=1&kelas_id='.$siswa->kelas_id)->assertOk()->getContent();
        $this->assertStringNotContainsString('Ringkasan kelas', $html);
        $this->assertStringContainsString('Selesai 0 dari 30, benar 0', $html);
        $this->assertStringContainsString('Detail', $html);
        $this->assertStringContainsString('data-detail-siswa', $html);
        $this->assertStringContainsString('<dialog', $html);
        $this->assertStringContainsString('ls-nama-siswa', $html);
        $this->assertMatchesRegularExpression('/>1\. /', $html);
        $this->assertStringContainsString('○', $html);
    }

    public function test_coba_sebagai_siswa_pratinjau_tampil(): void
    {
        $this->withoutVite();
        $this->artisan('db:seed');
        $guru = User::where('role', 'guru')->firstOrFail();
        $kelola = $this->actingAs($guru)->get('/app/latihan-sheet-guru?tab=kelola&tampil=1')->assertOk()->getContent();
        // Form Tambah Soal wajib punya tingkat, tombol pratinjau formaction+formnovalidate.
        $this->assertStringContainsString('name="tingkat"', $kelola);
        $this->assertStringContainsString('formnovalidate formaction=', $kelola);
        $this->assertStringContainsString('Coba Sebagai Siswa', $kelola);
        // Navigasi AJAX wajib menghormati formaction tombol, bukan action form utama.
        $nav = file_get_contents(resource_path('js/nav-ajax.js'));
        $this->assertStringContainsString('e.submitter.formAction', $nav);
        // Pratinjau soal lengkap tampil persis layar siswa, tanpa menyimpan.
        $sebelum = LatihanSheetSoal::count();
        $html = $this->actingAs($guru)->post('/app/latihan-sheet-guru/soal/pratinjau', [
            'judul' => 'Pratinjau Belanja', 'kelas' => 7, 'tingkat' => 'mudah', 'fungsi' => 'SUM', 'cerita' => 'Total bayar?',
            'tabel_sel' => [['Barang', 'Harga'], ['Buku tulis', '8000'], ['Pensil', '4000'], ['Total bayar', '']], 'sel_target' => 'B4',
            'rumus_diharapkan' => '=SUM(B2:B3)', 'pemeriksaan' => 'wajib_fungsi',
            'petunjuk1' => 'Harga di B2 sampai B3.', 'petunjuk2' => 'SUM menjumlahkan.', 'petunjuk3' => 'Bentuk =SUM(A1:A3).'])
            ->assertOk()->getContent();
        foreach (['Pratinjau Belanja', 'Pratinjau sebagai siswa', 'id="grid"', 'id="formula"', 'Buku tulis', 'data-target="B4"', 'Minta Petunjuk', 'Kembali ke Kelola Soal'] as $t) {
            $this->assertStringContainsString($t, $html);
        }
        $this->assertStringNotContainsString('Cek Jawaban', $html);
        $this->assertSame($sebelum, LatihanSheetSoal::count());
        // Draf belum lengkap tetap tampil, tidak kosong.
        $this->actingAs($guru)->post('/app/latihan-sheet-guru/soal/pratinjau', [
            'tabel_sel' => [['Barang', 'Harga'], ['Buku', '8000'], ['Total', '']]])
            ->assertOk()->assertSee('Soal tanpa judul')->assertSee('id="grid"', false);
    }

    public function test_tabel_tidak_rata_satu_kolom_dan_grid_persis_v8(): void
    {
        $this->withoutVite();
        $this->artisan('db:seed');
        $guru = User::where('role', 'guru')->firstOrFail();
        // Nama input wajib berindeks baris; tabel_sel[][] meratakan tabel jadi
        // satu kolom bertumpuk di PHP (temuan Wahyu 20 Des 2026).
        $kelola = $this->actingAs($guru)->get('/app/latihan-sheet-guru?tab=kelola&tampil=1')->assertOk()->getContent();
        $this->assertStringContainsString('name="tabel_sel[0][]"', $kelola);
        $this->assertStringContainsString('name="tabel_sel[1][]"', $kelola);
        $this->assertStringNotContainsString('name="tabel_sel[][]"', $kelola);
        $js = file_get_contents(resource_path('js/latihan-sheet.js'));
        $this->assertStringContainsString("'tabel_sel['+ri+'][]'", $js);
        // Grid soal sesuai tabel soal saja; Excel Mini bebas tetap A-E/12 baris.
        $this->assertStringContainsString("let COLS=['A','B','C','D','E'],ROWS=12;", $js);
        $this->assertStringContainsString('ROWS=Math.max(tabelAwal.length,barisTarget,1);', $js);
        $this->assertStringContainsString('COLS=Array.from({length:jumlahKolom}', $js);
        $this->assertStringNotContainsString('COLS=COLS.slice', $js);
        $this->assertStringContainsString('Math.min(170,Math.max(56,Math.ceil(m*1.1)+20))', $js);
        // Pratinjau mempertahankan dua kolom, bukan data berurutan ke bawah.
        $html = $this->actingAs($guru)->post('/app/latihan-sheet-guru/soal/pratinjau', [
            'judul' => 'Belanja Alat Tulis', 'kelas' => 7, 'tingkat' => 'mudah', 'fungsi' => 'SUM', 'cerita' => 'Total?',
            'tabel_sel' => [['Barang', 'Harga'], ['Buku tulis', '8000'], ['Pensil', '4000'], ['Total bayar', '']], 'sel_target' => 'B4',
            'rumus_diharapkan' => '=SUM(B2:B3)', 'pemeriksaan' => 'wajib_fungsi',
            'petunjuk1' => 'a', 'petunjuk2' => 'b', 'petunjuk3' => 'c'])->assertOk()->getContent();
        $this->assertStringContainsString('[["Barang","Harga"],["Buku tulis",8000]', $html);
        // Soal bawaan yang terlanjur rata dipulihkan saat guru membuka Kelola Soal.
        $soal = LatihanSheetSoal::where('judul', 'Belanja Alat Tulis')->firstOrFail();
        $soal->tabel = [['Barang'], ['Harga'], ['Buku tulis'], [8000], ['Pensil'], [4000], ['Total bayar'], ['']];
        $soal->save();
        $this->actingAs($guru)->get('/app/latihan-sheet-guru?tab=kelola&tampil=1')->assertOk();
        $this->assertSame([['Barang', 'Harga (Rp)'], ['Buku tulis', 8000], ['Pensil', 4000], ['Total bayar', '']], $soal->fresh()->tabel);
        // Pratinjau edit soal 3 kolom sinkron soal itu, bukan contoh 2 kolom lain.
        $tiga = LatihanSheetSoal::where('judul', 'Nilai Kelompok Belajar')->firstOrFail();
        $html = $this->actingAs($guru)->post('/app/latihan-sheet-guru/soal/pratinjau', [
            'judul' => $tiga->judul, 'kelas' => 7, 'tingkat' => 'mudah', 'fungsi' => 'SUM', 'cerita' => $tiga->cerita,
            'tabel_sel' => array_map(fn ($b) => array_map('strval', $b), $tiga->tabel), 'sel_target' => $tiga->sel_target,
            'rumus_diharapkan' => $tiga->rumus_diharapkan, 'pemeriksaan' => 'wajib_fungsi',
            'petunjuk1' => 'a', 'petunjuk2' => 'b', 'petunjuk3' => 'c'])->assertOk()->getContent();
        $this->assertStringContainsString('Nilai Kelompok Belajar', $html);
        $this->assertStringContainsString(json_encode($tiga->tabel[0]), $html);
        $this->assertStringContainsString('data-target="'.$tiga->sel_target.'"', $html);
    }

    public function test_editor_soal_header_hijau_garis_sel_persis_gambar(): void
    {
        // CSS editor harus mengalahkan aturan tabel global: header hijau tua
        // tulisan putih, garis sel, nomor krem, target kuning (gambar Wahyu).
        $css = file_get_contents(__DIR__.'/../../resources/css/app.css');
        foreach (['thead th{background:#14532d;color:#fff',
            'border-right:1px solid #d8d2bd;border-bottom:1px solid #d8d2bd',
            'tbody th.ls-nomor-baris{background:#f7f1df',
            'tr.ls-baris-target td{background:#fef9c3}',
            'td.ls-sel-target{box-shadow:inset 0 0 0 2px #eab308',
            'thead input{display:inline-block'] as $t) {
            $this->assertStringContainsString($t, $css);
        }
    }

    public function test_cek_jawaban_selalu_ada_keterangan(): void
    {
        $this->withoutVite();
        $this->artisan('db:seed');
        $siswa = Siswa::firstOrFail();
        $soal = LatihanSheetSoal::where('fungsi', 'SUM')->orderBy('urutan')->firstOrFail();
        $url = '/app/latihan-sheet/soal/'.$soal->id;
        // Keterangan hasil tampil di bawah tombol Cek Jawaban.
        $html = $this->actingAs($siswa->user)->get($url)->assertOk()->getContent();
        $this->assertStringContainsString('id="ls-keterangan"', $html);
        $js = file_get_contents(resource_path('js/latihan-sheet.js'));
        $this->assertStringContainsString('masih kosong. Ketuk sel kuning', $js);
        $bebas = $this->actingAs($siswa->user)->get('/app/latihan-sheet/bebas')->assertOk()->getContent();
        $this->assertStringContainsString('+ Baris', $bebas);
        $this->assertStringContainsString('+ Kolom', $bebas);
        // Sel target kosong: keterangan jelas, bukan diam.
        $this->actingAs($siswa->user)->from($url)->followingRedirects()
            ->post($url.'/cek', ['rumus' => '', 'petunjuk_dipakai' => 0])
            ->assertOk()->assertSee('masih kosong')->assertSee($soal->sel_target);
        // Benar pada percobaan pertama tanpa petunjuk tidak boleh 500
        // (max(null,0) menghasilkan null, simpan hasil gagal NOT NULL).
        LatihanSheetHasil::where('siswa_id', $siswa->id)->where('soal_id', $soal->id)->delete();
        $this->actingAs($siswa->user)->from($url)->followingRedirects()
            ->post($url.'/cek', ['rumus' => $soal->rumus_diharapkan, 'petunjuk_dipakai' => 0])
            ->assertOk()->assertSee('Benar!');
        // Salah: keterangan belum tepat tampil.
        $this->actingAs($siswa->user)->from($url)->followingRedirects()
            ->post($url.'/cek', ['rumus' => '=SUM(B2:B2)', 'petunjuk_dipakai' => 0])
            ->assertOk()->assertSee('belum tepat');
    }

    public function test_soal_tanpa_contoh_kantin_dan_cek_json_rumus_tidak_hilang(): void
    {
        $this->withoutVite();
        $this->artisan('db:seed');
        $siswa = Siswa::firstOrFail();
        $soal = LatihanSheetSoal::where('fungsi', 'SUM')->orderBy('urutan')->firstOrFail();
        $url = '/app/latihan-sheet/soal/'.$soal->id;
        // Soal siswa: tanpa Contoh Kantin/Kosongkan dan tanpa ribbon.
        $html = $this->actingAs($siswa->user)->get($url)->assertOk()->getContent();
        $this->assertStringNotContainsString('Contoh Kantin', $html);
        $this->assertStringNotContainsString('>Kosongkan<', $html);
        // Chip fungsi yang diuji + label sel target (ide disetujui Wahyu 27 Des).
        $this->assertStringContainsString('id="ls-chip" data-f="SUM"', $html);
        $this->assertStringContainsString('data-fungsi="SUM"', $html);
        $jsChip = file_get_contents(resource_path('js/latihan-sheet.js'));
        $this->assertStringContainsString('Jawaban di sini', $jsChip);
        $this->assertStringContainsString("pilihFungsi(\$('ls-chip').dataset.f)", $jsChip);
        $bebas = $this->actingAs($siswa->user)->get('/app/latihan-sheet/bebas')->assertOk()->getContent();
        // Bebas kini workbook SPENSA Mini Excel v7: ribbon hijau + Example/New.
        foreach (['Beranda', 'Sisipkan', 'Rumus', 'Data', 'Tampilan', 'Gabung &amp; Tengah', 'Sisipkan Grafik', 'Saring', 'spensa-mini-excel.js'] as $penanda) {
            $this->assertStringContainsString($penanda, $bebas);
        }
        // Cek lewat JSON (tanpa tukar halaman): kosong/salah/benar ada pesan.
        $this->actingAs($siswa->user)->postJson($url.'/cek', ['rumus' => '', 'petunjuk_dipakai' => 0])
            ->assertOk()->assertJson(['benar' => false])->assertJsonPath('pesan', fn ($p) => str_contains($p, 'masih kosong'));
        $this->actingAs($siswa->user)->postJson($url.'/cek', ['rumus' => '=SUM(B2:B2)', 'petunjuk_dipakai' => 0])
            ->assertOk()->assertJson(['benar' => false])->assertJsonPath('pesan', fn ($p) => str_contains($p, 'belum tepat'));
        $this->actingAs($siswa->user)->postJson($url.'/cek', ['rumus' => $soal->rumus_diharapkan, 'petunjuk_dipakai' => 0])
            ->assertOk()->assertJson(['benar' => true])->assertJsonPath('pesan', fn ($p) => str_contains($p, 'Benar'));
        // Rumus terakhir dipulihkan saat halaman soal dibuka lagi.
        $html2 = $this->actingAs($siswa->user)->get($url)->assertOk()->getContent();
        $this->assertStringContainsString('data-rumus-awal="'.$soal->rumus_diharapkan.'"', $html2);
        $js = file_get_contents(resource_path('js/latihan-sheet.js'));
        $this->assertStringContainsString("headers:{'Accept':'application/json'", $js);
        $this->assertStringContainsString('e.stopPropagation()', $js);
    }

    public function test_mini_excel_v7_learn_dan_fungsi_kelas8(): void
    {
        $this->withoutVite();
        $this->artisan('db:seed');
        $siswa = Siswa::firstOrFail();
        $landing = $this->actingAs($siswa->user)->get('/app/latihan-sheet')->assertOk()->getContent();
        $this->assertStringContainsString('18 Bab Bergambar', $landing);
        $learn = $this->actingAs($siswa->user)->get('/app/latihan-sheet/learn')->assertOk()->getContent();
        $this->assertStringContainsString('data-mode="learn"', $learn);
        $this->assertStringContainsString('spensa-mini-excel.js', $learn);
        $soal = LatihanSheetSoal::where('fungsi', 'SUM')->orderBy('urutan')->firstOrFail();
        $html = $this->actingAs($siswa->user)->get('/app/latihan-sheet/soal/'.$soal->id)->assertOk()->getContent();
        // Halaman soal guru TANPA ribbon sama sekali (Wahyu 27 Des 2026):
        // hanya grid, bar rumus fx, petunjuk singkat, Cek Jawaban lengket.
        foreach (['ls-ribbon', 'Gabung &amp; Tengah', 'Jumlah Otomatis', 'Sisipkan Grafik', 'id="ls-undo"', 'id="ls-bold"'] as $penanda) {
            $this->assertStringNotContainsString($penanda, $html);
        }
        foreach (['id="fxbtn"', 'id="formula"', 'id="grid"', 'Cek Jawaban'] as $penanda) {
            $this->assertStringContainsString($penanda, $html);
        }
        // Latihan Bebas + Pelajari tetap pita menu lengkap.
        $bebas = $this->actingAs($siswa->user)->get('/app/latihan-sheet/bebas')->assertOk()->getContent();
        $this->assertStringContainsString('Gabung &amp; Tengah', $bebas);
        // Evaluator server fungsi Kelas 8 untuk soal Kelas 8 berikutnya.
        $tabel = [['Nama', 'Kelas', 'Nilai'], ['Andi', '8A', 80], ['Budi', '8A', 65], ['Citra', '8B', 92]];
        $cek = function ($rumus, $harap) use ($tabel) {
            $soal8 = LatihanSheetSoal::make(['fungsi' => 'SUMIF', 'pemeriksaan' => 'bebas',
                'tabel' => $tabel, 'rumus_diharapkan' => $harap]);
            $this->assertTrue(RumusSheet::benar($rumus, $soal8), $rumus);
        };
        $cek('=COUNTIF(B2:B4;"8A")', '=COUNTIF(B2:B4;"8A")');
        $cek('=SUMIF(B2:B4;"8A";C2:C4)', '=SUMIF(B2:B4;"8A";C2:C4)');
        $cek('=AVERAGEIF(B2:B4;"8A";C2:C4)', '=AVERAGEIF(B2:B4;"8A";C2:C4)');
        $cek('=MEDIAN(C2:C4)', '=MEDIAN(C2:C4)');
        $cek('=LARGE(C2:C4;2)', '=LARGE(C2:C4;2)');
        $cek('=SMALL(C2:C4;1)', '=SMALL(C2:C4;1)');
        $cek('=VLOOKUP("Citra";A2:C4;3;0)', '=VLOOKUP("Citra";A2:C4;3;0)');
        $cek('=AND(C2>70;C4>70)', '=AND(C2>70;C4>70)');
        $cek('=OR(C3>70;C4>70)', '=OR(C3>70;C4>70)');
        $cek('=NOT(C3>70)', '=NOT(C3>70)');
        $this->assertSame(145.0, RumusSheet::nilai('=SUMIF(B2:B4;"8A";C2:C4)', $tabel));
        $this->assertSame(92, RumusSheet::nilai('=VLOOKUP("Citra";A2:C4;3;0)', $tabel));
        // Audit fitur: kriteria perbandingan, fungsi tambahan, desimal koma,
        // aritmetika dengan fungsi, dan referensi $ harus sama dengan grid siswa.
        $this->assertSame(2, RumusSheet::nilai('=COUNTIF(C2:C4;">=75")', $tabel));
        $this->assertSame(172.0, RumusSheet::nilai('=SUMIF(C2:C4;">=75")', $tabel));
        $this->assertEqualsWithDelta(86.0, RumusSheet::nilai('=AVERAGEIF(C2:C4;">=75")', $tabel), 0.001);
        $this->assertSame(9.0, RumusSheet::nilai('=SQRT(81)', $tabel));
        $this->assertSame(5.0, RumusSheet::nilai('=ABS(-5)', $tabel));
        $this->assertEqualsWithDelta(3.14, RumusSheet::nilai('=ROUND(3,14159;2)', $tabel), 0.001);
        $this->assertSame(8.0, RumusSheet::nilai('=POWER(2;3)', $tabel));
        $this->assertSame(1.0, RumusSheet::nilai('=MOD(10;3)', $tabel));
        $this->assertSame(3.0, RumusSheet::nilai('=INT(3,9)', $tabel));
        $this->assertSame(5200.0, RumusSheet::nilai('=PRODUCT(C2:C3)', $tabel));
        $this->assertSame(474.0, RumusSheet::nilai('=SUM(C2:C4)*2', $tabel));
        $this->assertSame(474.0, RumusSheet::nilai('=SUM(C2:C3)+SUM(C4:C4)+237', $tabel));
        $this->assertSame(145.0, RumusSheet::nilai('=$C$2+C3', $tabel));
        $this->assertSame(12, RumusSheet::nilai('=COUNTA(A1:C4)', $tabel));
        $this->assertTrue(RumusSheet::nilai('=IF(C3>=75;"Lulus")', $tabel) === false);
    }
}
