<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Bab;
use App\Models\HasilUjian;
use App\Models\JawabanSiswa;
use App\Models\Kelas;
use App\Models\Nilai;
use App\Models\NilaiFormatif;
use App\Models\NilaiSumatifAkhir;
use App\Models\PeriodeAkademik;
use App\Models\Siswa;
use App\Models\Soal;
use App\Models\TujuanPembelajaran;
use App\Models\Ujian;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Audit tahap 4 (18 Des 2026): butir 11 kunci Akhiri vs submit,
 * 12 peringatan finalisasi, 13 nilai individu saat mengerjakan,
 * 14 hapus TP, 15 token, 22 nilai 0-100 + hapus bab aman,
 * 25 kunci setting ujian aktif, 26 halaman kerjakan,
 * 32 Daftar Nilai periode valid + peringatan timpa/hapus.
 */
class AuditTahap4Test extends TestCase
{
    use RefreshDatabase;

    private User $guru;
    private Siswa $siswa;
    private ?int $periodeId;
    private int $nomorSiswa = 0;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->artisan('db:seed');
        $this->guru = User::where('role', 'guru')->firstOrFail();
        $this->siswa = Siswa::with('user')->firstOrFail();
        $this->guru->kelasMengajar()->syncWithoutDetaching([$this->siswa->kelas_id]);
        $this->periodeId = PeriodeAkademik::aktifId();
    }

    private function buatSiswa(?int $kelasId = null): Siswa
    {
        $this->nomorSiswa++;
        $user = User::create([
            'name' => 'Siswa Uji ' . $this->nomorSiswa,
            'username' => 'siswa-uji-' . $this->nomorSiswa,
            'email' => 'siswa-uji-' . $this->nomorSiswa . '@example.test',
            'password' => bcrypt('rahasia-uji'),
            'role' => 'siswa',
        ]);
        return Siswa::create([
            'user_id' => $user->id,
            'kelas_id' => $kelasId ?? $this->siswa->kelas_id,
            'nisn' => '00990000' . $this->nomorSiswa,
        ]);
    }

    private function buatUjian(string $status = 'aktif', array $extra = []): Ujian
    {
        $ujian = Ujian::create(array_merge([
            'judul' => 'Ulangan Tahap 4',
            'bab' => 'Bab Tahap 4',
            'guru_id' => $this->guru->id,
            'periode_id' => $this->periodeId,
            'tanggal' => now()->format('Y-m-d'),
            'durasi' => 60,
            'status' => $status,
            'token' => 'K7M2PX',
            'token_expired_at' => now()->addHours(5),
        ], $extra));
        $ujian->kelasList()->attach($this->siswa->kelas_id);
        Soal::create([
            'ujian_id' => $ujian->id, 'tipe' => 'pg', 'pertanyaan' => 'PG?',
            'opsi_a' => 'A', 'opsi_b' => 'B', 'opsi_c' => 'C', 'opsi_d' => 'D',
            'jawaban_benar' => 'a', 'bobot' => 10, 'urutan' => 1,
        ]);
        return $ujian;
    }

    public function test_akhiri_dan_submit_tidak_saling_menimpa(): void
    {
        // Akhiri lebih dulu: auto-submit menilai jawaban tersimpan,
        // submit siswa sesudahnya tidak menimpa nilai itu.
        $ujian = $this->buatUjian('aktif');
        $soal = $ujian->soals()->first();
        HasilUjian::create([
            'ujian_id' => $ujian->id, 'siswa_id' => $this->siswa->id,
            'status' => 'mengerjakan', 'started_at' => now(),
        ]);
        JawabanSiswa::create([
            'siswa_id' => $this->siswa->id, 'soal_id' => $soal->id,
            'ujian_id' => $ujian->id, 'jawaban' => 'a',
        ]);
        $this->actingAs($this->guru)->post("/app/ujian/{$ujian->id}/finish")
            ->assertSessionHas('success');
        $hasil = HasilUjian::where('ujian_id', $ujian->id)->firstOrFail();
        $this->assertSame('selesai', $hasil->status);
        $this->assertEquals(100, (float) $hasil->nilai_pg);

        $this->actingAs($this->siswa->user)
            ->post("/app/ujian-siswa/{$ujian->id}/submit", ['jawaban' => [$soal->id => 'b']]);
        $hasil->refresh();
        $this->assertEquals(100, (float) $hasil->nilai_pg);
        $this->assertSame('a', JawabanSiswa::where('soal_id', $soal->id)->value('jawaban'));

        // Submit lebih dulu: Akhiri sesudahnya tidak mengubah nilai.
        $ujian2 = $this->buatUjian('aktif');
        $soal2 = $ujian2->soals()->first();
        HasilUjian::create([
            'ujian_id' => $ujian2->id, 'siswa_id' => $this->siswa->id,
            'status' => 'mengerjakan', 'started_at' => now(),
        ]);
        $this->actingAs($this->siswa->user)
            ->post("/app/ujian-siswa/{$ujian2->id}/submit", ['jawaban' => [$soal2->id => 'b']]);
        $this->assertEquals(0, (float) HasilUjian::where('ujian_id', $ujian2->id)->value('nilai_pg'));
        $this->actingAs($this->guru)->post("/app/ujian/{$ujian2->id}/finish")
            ->assertSessionHas('success');
        $this->assertEquals(0, (float) HasilUjian::where('ujian_id', $ujian2->id)->value('nilai_pg'));
        $this->assertSame('selesai', $ujian2->fresh()->status);
    }

    public function test_finalisasi_memperingatkan_timpa_dan_belum_mengerjakan(): void
    {
        $bab = Bab::create(['nama' => 'Bab Finalisasi Uji']);
        $ujian = $this->buatUjian('selesai', ['bab' => $bab->nama, 'bab_id' => $bab->id]);
        $belum = $this->buatSiswa();
        HasilUjian::create([
            'ujian_id' => $ujian->id, 'siswa_id' => $this->siswa->id,
            'nilai_pg' => 85, 'nilai_akhir' => 85, 'status' => 'dinilai',
        ]);
        // Nilai manual lama yang akan ditimpa.
        Nilai::create([
            'siswa_id' => $this->siswa->id, 'bab' => $bab->nama, 'bab_id' => $bab->id,
            'periode_id' => $this->periodeId, 'ulangan' => 70,
        ]);

        $respons = $this->actingAs($this->guru)
            ->post("/app/ujian/{$ujian->id}/finalisasi")
            ->assertRedirect()->assertSessionHas('peringatan_finalisasi');
        $peringatan = session('peringatan_finalisasi');
        $this->assertSame(1, $peringatan['jumlah_timpa']);
        $this->assertGreaterThanOrEqual(1, $peringatan['jumlah_belum']);
        $this->assertContains($belum->user->name, $peringatan['nama_belum']);
        // Belum ada yang ditimpa sebelum konfirmasi.
        $this->assertEquals(70, (float) Nilai::where('siswa_id', $this->siswa->id)->value('ulangan'));

        $this->actingAs($this->guru)
            ->post("/app/ujian/{$ujian->id}/finalisasi", ['konfirmasi_finalisasi' => 1])
            ->assertSessionHas('success');
        $this->assertEquals(85, (float) Nilai::where('siswa_id', $this->siswa->id)->value('ulangan'));

        // Finalisasi ulang: tidak ada lagi nilai yang ditimpa (yang
        // tersisa hanya peringatan siswa belum mengerjakan).
        $this->actingAs($this->guru)
            ->post("/app/ujian/{$ujian->id}/finalisasi", ['konfirmasi_finalisasi' => 0])
            ->assertSessionHas('peringatan_finalisasi');
        $this->assertSame(0, session('peringatan_finalisasi')['jumlah_timpa']);
    }

    public function test_nilai_individu_saat_mengerjakan_dilarang_dan_tercatat_audit(): void
    {
        $ujian = $this->buatUjian('aktif');
        $hasil = HasilUjian::create([
            'ujian_id' => $ujian->id, 'siswa_id' => $this->siswa->id,
            'status' => 'mengerjakan', 'started_at' => now(),
        ]);
        $url = "/app/hasil-ujian/{$ujian->id}/siswa/{$this->siswa->id}/nilai";

        $this->actingAs($this->guru)->post($url, ['nilai_pg' => 90])
            ->assertSessionHasErrors();
        $this->assertSame('mengerjakan', $hasil->fresh()->status);

        $hasil->update(['status' => 'selesai', 'nilai_pg' => 60, 'nilai_akhir' => 60]);
        $this->actingAs($this->guru)->post($url, ['nilai_pg' => 90])
            ->assertSessionHas('success');
        $this->assertEquals(90, (float) $hasil->fresh()->nilai_akhir);
        $this->assertTrue(AuditLog::where('aksi', 'ubah_nilai_individu')
            ->where('keterangan', 'like', '%60%90%')->exists());
    }

    public function test_hapus_tp_memperingatkan_jumlah_nilai_semua_kelas(): void
    {
        $bab = Bab::create(['nama' => 'Bab TP Uji']);
        $tp = TujuanPembelajaran::create([
            'bab_id' => $bab->id, 'periode_id' => $this->periodeId,
            'guru_id' => $this->guru->id, 'nama' => 'TP lintas kelas', 'urutan' => 1,
        ]);
        $kelasLain = Kelas::create(['nama_kelas' => 'VII Z Uji', 'tingkat' => 7]);
        $siswaLain = $this->buatSiswa($kelasLain->id);
        foreach ([$this->siswa, $siswaLain] as $s) {
            NilaiFormatif::create([
                'siswa_id' => $s->id, 'tujuan_pembelajaran_id' => $tp->id,
                'periode_id' => $this->periodeId, 'guru_id' => $this->guru->id, 'nilai' => 80,
            ]);
        }

        $this->actingAs($this->guru)
            ->delete("/app/daftar-nilai/tp/{$tp->id}", ['kelas_id' => $this->siswa->kelas_id])
            ->assertSessionHas('peringatan_hapus_tp');
        $peringatan = session('peringatan_hapus_tp');
        $this->assertSame(2, $peringatan['jumlah_nilai']);
        $this->assertSame(2, $peringatan['jumlah_kelas']);
        $this->assertDatabaseHas('tujuan_pembelajarans', ['id' => $tp->id]);

        $this->actingAs($this->guru)
            ->delete("/app/daftar-nilai/tp/{$tp->id}", [
                'kelas_id' => $this->siswa->kelas_id, 'konfirmasi_hapus_tp' => 1,
            ])->assertSessionHas('success');
        $this->assertDatabaseMissing('tujuan_pembelajarans', ['id' => $tp->id]);
        $this->assertDatabaseCount('nilai_formatifs', 0);
    }

    public function test_token_custom_lemah_ditolak_kuat_diberi_kedaluwarsa(): void
    {
        $ujian = $this->buatUjian('draft', ['token' => null, 'token_expired_at' => null]);
        $payload = [
            'tanggal' => now()->format('Y-m-d'), 'durasi' => 60,
            'kelas_ids' => [$this->siswa->kelas_id], 'status' => 'draft',
        ];
        foreach (['123456', 'ABCDEF', 'AAAAAA', 'UJIAN1', 'ABCDEFG'] as $lemah) {
            $this->actingAs($this->guru)->post("/app/ujian/{$ujian->id}/setting",
                array_merge($payload, ['token_option' => 'custom', 'custom_token' => $lemah]))
                ->assertSessionHasErrors();
        }
        $this->actingAs($this->guru)->post("/app/ujian/{$ujian->id}/setting",
            array_merge($payload, ['token_option' => 'custom', 'custom_token' => '']))
            ->assertSessionHasErrors();

        $this->actingAs($this->guru)->post("/app/ujian/{$ujian->id}/setting",
            array_merge($payload, ['token_option' => 'custom', 'custom_token' => 'k7m2px']))
            ->assertSessionHas('success');
        $ujian->refresh();
        $this->assertSame('K7M2PX', $ujian->token);
        $this->assertNotNull($ujian->token_expired_at);
        $this->assertTrue($ujian->token_expired_at->gt(now()));
    }

    public function test_token_salah_dibatasi_dan_kedaluwarsa_ditolak(): void
    {
        $ujian = $this->buatUjian('aktif');
        for ($i = 0; $i < 5; $i++) {
            $this->actingAs($this->siswa->user)
                ->post("/app/ujian-siswa/{$ujian->id}/masuk", ['token' => 'SALAH1'])
                ->assertSessionHasErrors();
        }
        // Percobaan ke-6 diblokir walau tokennya benar.
        $this->actingAs($this->siswa->user)
            ->post("/app/ujian-siswa/{$ujian->id}/masuk", ['token' => 'K7M2PX'])
            ->assertSessionHasErrors();
        $this->assertDatabaseMissing('hasil_ujians', ['ujian_id' => $ujian->id]);

        $kedaluwarsa = $this->buatUjian('aktif', ['token_expired_at' => now()->subHour()]);
        $siswa2 = $this->buatSiswa();
        $this->actingAs($siswa2->user)
            ->post("/app/ujian-siswa/{$kedaluwarsa->id}/masuk", ['token' => 'K7M2PX'])
            ->assertSessionHasErrors();
        $this->assertDatabaseMissing('hasil_ujians', ['ujian_id' => $kedaluwarsa->id]);
    }

    public function test_nilai_lama_validasi_0_100_dan_hapus_bab_aman(): void
    {
        // Nilai komponen di luar 0-100 ditolak server.
        $this->actingAs($this->guru)->post('/app/nilai', [
            'bab' => 'Bab Tahap 4',
            'nilai' => [$this->siswa->id => ['tugas' => 150, 'quiz' => 80, 'proyek' => 80]],
            'p_tugas' => 100,
        ])->assertSessionHasErrors();
        $this->assertDatabaseCount('nilais', 0);

        // Bab tidak ditemukan: tidak menghapus nilai tanpa bab.
        Nilai::create([
            'siswa_id' => $this->siswa->id, 'bab' => 'Bab Lama Tanpa Master',
            'bab_id' => null, 'periode_id' => $this->periodeId, 'ulangan' => 75,
        ]);
        $this->actingAs($this->guru)->delete('/app/nilai-by-bab', ['bab' => 'Bab Tidak Ada XYZ'])
            ->assertSessionHasErrors();
        $this->assertDatabaseCount('nilais', 1);

        // Bab master valid: peringatan jumlah dulu, baru hapus.
        $bab = Bab::create(['nama' => 'Bab Hapus Uji']);
        Nilai::create([
            'siswa_id' => $this->siswa->id, 'bab' => $bab->nama, 'bab_id' => $bab->id,
            'periode_id' => $this->periodeId, 'ulangan' => 80,
        ]);
        $this->actingAs($this->guru)->delete('/app/nilai-by-bab', ['bab' => $bab->nama])
            ->assertSessionHas('peringatan_hapus_bab');
        $this->assertSame(1, session('peringatan_hapus_bab')['jumlah']);
        $this->assertDatabaseCount('nilais', 2);

        $this->actingAs($this->guru)->delete('/app/nilai-by-bab', [
            'bab' => $bab->nama, 'konfirmasi_hapus_bab' => 1,
        ])->assertSessionHas('success');
        $this->assertDatabaseCount('nilais', 1);
    }

    public function test_setting_ujian_aktif_terkunci(): void
    {
        $ujian = $this->buatUjian('aktif');
        $sama = [
            'tanggal' => now()->format('Y-m-d'), 'durasi' => 60,
            'kelas_ids' => [$this->siswa->kelas_id],
            'token_option' => 'keep', 'status' => 'aktif',
        ];
        // Menyimpan nilai yang sama persis boleh.
        $this->actingAs($this->guru)->post("/app/ujian/{$ujian->id}/setting", $sama)
            ->assertSessionHas('success');

        foreach ([
            array_merge($sama, ['durasi' => 90]),
            array_merge($sama, ['tanggal' => now()->addDay()->format('Y-m-d')]),
            array_merge($sama, ['kelas_ids' => []]),
            array_merge($sama, ['token_option' => 'random']),
        ] as $payload) {
            $this->actingAs($this->guru)->post("/app/ujian/{$ujian->id}/setting", $payload)
                ->assertSessionHasErrors();
        }
        $ujian->refresh();
        $this->assertSame(60, (int) $ujian->durasi);
        $this->assertSame('K7M2PX', $ujian->token);
        $this->assertSame([$this->siswa->kelas_id],
            $ujian->kelasList()->pluck('kelas.id')->map(fn ($i) => (int) $i)->all());
    }

    public function test_halaman_kerjakan_cek_kelas_periode_tanggal_deadline(): void
    {
        // Kelas lain.
        $kelasLain = Kelas::create(['nama_kelas' => 'VII Y Uji', 'tingkat' => 7]);
        $ujian = $this->buatUjian('aktif');
        $ujian->kelasList()->sync([$kelasLain->id]);
        HasilUjian::create([
            'ujian_id' => $ujian->id, 'siswa_id' => $this->siswa->id,
            'status' => 'mengerjakan', 'started_at' => now(),
        ]);
        $this->actingAs($this->siswa->user)->get("/app/ujian-siswa/{$ujian->id}/kerjakan")
            ->assertRedirect(route('siswa.ujian.index'))->assertSessionHasErrors();

        // Periode lain.
        $periodeLain = PeriodeAkademik::create([
            'tahun_ajaran' => '2025/2026', 'semester' => 'genap', 'is_aktif' => false,
        ]);
        $ujian2 = $this->buatUjian('aktif', ['periode_id' => $periodeLain->id]);
        HasilUjian::create([
            'ujian_id' => $ujian2->id, 'siswa_id' => $this->siswa->id,
            'status' => 'mengerjakan', 'started_at' => now(),
        ]);
        $this->actingAs($this->siswa->user)->get("/app/ujian-siswa/{$ujian2->id}/kerjakan")
            ->assertRedirect(route('siswa.ujian.index'))->assertSessionHasErrors();

        // Tanggal besok belum dimulai.
        $ujian3 = $this->buatUjian('aktif', ['tanggal' => now()->addDay()->format('Y-m-d')]);
        HasilUjian::create([
            'ujian_id' => $ujian3->id, 'siswa_id' => $this->siswa->id,
            'status' => 'mengerjakan', 'started_at' => now(),
        ]);
        $this->actingAs($this->siswa->user)->get("/app/ujian-siswa/{$ujian3->id}/kerjakan")
            ->assertRedirect(route('siswa.ujian.index'))->assertSessionHasErrors();

        // Deadline lewat: jawaban tersimpan dikumpulkan, bukan halaman soal.
        $ujian4 = $this->buatUjian('aktif', ['durasi' => 5]);
        $soal4 = $ujian4->soals()->first();
        HasilUjian::create([
            'ujian_id' => $ujian4->id, 'siswa_id' => $this->siswa->id,
            'status' => 'mengerjakan', 'started_at' => now()->subMinutes(30),
        ]);
        JawabanSiswa::create([
            'siswa_id' => $this->siswa->id, 'soal_id' => $soal4->id,
            'ujian_id' => $ujian4->id, 'jawaban' => 'a',
        ]);
        $this->actingAs($this->siswa->user)->get("/app/ujian-siswa/{$ujian4->id}/kerjakan")
            ->assertRedirect(route('siswa.ujian.hasil', $ujian4->id));
        $hasil4 = HasilUjian::where('ujian_id', $ujian4->id)->firstOrFail();
        $this->assertSame('selesai', $hasil4->status);
        $this->assertEquals(100, (float) $hasil4->nilai_pg);
    }

    public function test_daftar_nilai_periode_valid_dan_peringatan_timpa_hapus(): void
    {
        // Periode tidak ada ditolak di semua jalur.
        $this->actingAs($this->guru)
            ->get('/app/daftar-nilai?kelas_id=' . $this->siswa->kelas_id . '&periode_id=999999')
            ->assertRedirect()->assertSessionHasErrors();
        $bab = Bab::create(['nama' => 'Bab Daftar Nilai Uji']);
        $this->actingAs($this->guru)->post('/app/daftar-nilai/tp', [
            'bab_id' => $bab->id, 'nama' => 'TP periode palsu', 'periode_id' => 999999,
        ])->assertSessionHasErrors('periode_id');
        $this->actingAs($this->guru)->post('/app/daftar-nilai', [
            'kelas_id' => $this->siswa->kelas_id, 'periode_id' => 999999,
            'sas' => [$this->siswa->id => 80],
        ])->assertSessionHasErrors('periode_id');

        // Nilai baru pertama kali langsung tersimpan.
        $this->actingAs($this->guru)->post('/app/daftar-nilai', [
            'kelas_id' => $this->siswa->kelas_id, 'periode_id' => $this->periodeId,
            'sas' => [$this->siswa->id => 80],
        ])->assertSessionHas('success');
        $this->assertEquals(80, (float) NilaiSumatifAkhir::value('nilai'));

        // Mengubah lalu mengosongkan: peringatan dulu, belum berubah.
        $this->actingAs($this->guru)->post('/app/daftar-nilai', [
            'kelas_id' => $this->siswa->kelas_id, 'periode_id' => $this->periodeId,
            'sas' => [$this->siswa->id => ''],
        ])->assertSessionHas('peringatan_timpa_nilai');
        $this->assertSame(1, session('peringatan_timpa_nilai')['hapus']);
        $this->assertEquals(80, (float) NilaiSumatifAkhir::value('nilai'));

        // Konfirmasi memakai data session, nilai terhapus.
        $this->actingAs($this->guru)->post('/app/daftar-nilai', [
            'konfirmasi_timpa_nilai' => 1,
        ])->assertSessionHas('success');
        $this->assertDatabaseCount('nilai_sumatif_akhirs', 0);

        // Periode historis: nilai baru pun diperingatkan.
        $periodeLama = PeriodeAkademik::create([
            'tahun_ajaran' => '2025/2026', 'semester' => 'ganjil', 'is_aktif' => false,
        ]);
        $this->actingAs($this->guru)->post('/app/daftar-nilai', [
            'kelas_id' => $this->siswa->kelas_id, 'periode_id' => $periodeLama->id,
            'sas' => [$this->siswa->id => 77],
        ])->assertSessionHas('peringatan_timpa_nilai');
        $this->assertTrue(session('peringatan_timpa_nilai')['historis']);
        $this->assertDatabaseCount('nilai_sumatif_akhirs', 0);
        $this->actingAs($this->guru)->post('/app/daftar-nilai', [
            'konfirmasi_timpa_nilai' => 1,
        ])->assertSessionHas('success');
        $this->assertEquals(77, (float) NilaiSumatifAkhir::value('nilai'));
    }
}
