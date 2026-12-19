<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\PenilaianUjian;
use App\Http\Controllers\Concerns\UjianKepemilikan;
use App\Models\Bab;
use App\Models\HasilUjian;
use App\Models\JawabanSiswa;
use App\Models\Kelas;
use App\Models\LogUjian;
use App\Models\Nilai;
use App\Models\NilaiSumatifLingkup;
use App\Models\PeriodeAkademik;
use App\Models\Setting;
use App\Models\Siswa;
use App\Models\Ujian;
use App\Support\Audit;
use App\Support\Laporan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Finalisasi dan hasil ujian guru. Diekstrak dari UjianController
 * (anti-slop tahap 8) tanpa mengubah perilaku, route, maupun nama route.
 */
class HasilUjianController extends Controller
{
    use UjianKepemilikan, PenilaianUjian;

    /**
     * Dampak finalisasi (audit butir 12): nilai lama yang akan ditimpa
     * (ulangan manual di nilais / sumatif lingkup yang berbeda) dan
     * siswa kelas target yang belum mengerjakan.
     */
    protected function peringatanFinalisasi(Ujian $ujian, $hasilUjians): array
    {
        $periodeId = $ujian->periode_id ?? PeriodeAkademik::aktifId();
        $babId = $ujian->bab_id ?? Bab::resolve($ujian->bab)?->id;
        // Calon nilai yang akan ditulis: sudah dinilai, atau selesai PG
        // yang akan menjadi dinilai pada finalisasi ini.
        $calon = $hasilUjians->whereIn('status', ['dinilai', 'selesai'])
            ->mapWithKeys(fn ($h) => [(int) $h->siswa_id => (float) ($h->nilai_akhir ?? $h->nilai_pg ?? 0)]);
        $namaSiswa = Siswa::with('user')->whereIn('id', $calon->keys())->get()
            ->mapWithKeys(fn ($s) => [(int) $s->id => $s->user->name ?? ('Siswa #' . $s->id)]);

        $timpa = [];
        if ($calon->isNotEmpty()) {
            foreach (Nilai::whereIn('siswa_id', $calon->keys())
                ->where('bab', $ujian->bab)->where('periode_id', $periodeId)
                ->whereNotNull('ulangan')->get() as $lama) {
                if (abs((float) $lama->ulangan - $calon[(int) $lama->siswa_id]) > 0.001) {
                    $timpa[(int) $lama->siswa_id] = $namaSiswa[(int) $lama->siswa_id] ?? ('Siswa #' . $lama->siswa_id);
                }
            }
            if ($babId && Schema::hasTable('nilai_sumatif_lingkups')) {
                foreach (NilaiSumatifLingkup::whereIn('siswa_id', $calon->keys())
                    ->where('bab_id', $babId)->where('periode_id', $periodeId)->get() as $lama) {
                    if (abs((float) $lama->nilai - $calon[(int) $lama->siswa_id]) > 0.001) {
                        $timpa[(int) $lama->siswa_id] = $namaSiswa[(int) $lama->siswa_id] ?? ('Siswa #' . $lama->siswa_id);
                    }
                }
            }
        }

        $belum = [];
        $kelasTarget = $ujian->kelasList()->pluck('kelas.id')->all();
        if (!empty($kelasTarget)) {
            $sudah = $hasilUjians->whereIn('status', ['selesai', 'dinilai'])
                ->pluck('siswa_id')->map(fn ($i) => (int) $i)->all();
            $belum = Siswa::with('user')->whereIn('kelas_id', $kelasTarget)
                ->whereNotIn('id', $sudah ?: [0])->get()
                ->map(fn ($s) => $s->user->name ?? ('Siswa #' . $s->id))->values()->all();
        }

        return [
            'ujian_id' => $ujian->id,
            'jumlah_timpa' => count($timpa),
            'nama_timpa' => array_slice(array_values($timpa), 0, 20),
            'jumlah_belum' => count($belum),
            'nama_belum' => array_slice($belum, 0, 20),
        ];
    }

    public function finalisasi(Request $request, $id)
    {
        $ujian = Ujian::findOrFail($id);
        $this->assertPemilik($ujian);

        if (!$ujian->isSelesai()) {
            return back()->withErrors(['Ujian belum selesai.']);
        }
        if ($ujian->isArchived()) {
            return back()->withErrors(['Ujian ini sudah diarsipkan. Pulihkan dari arsip untuk finalisasi nilai.']);
        }

        $hasilUjians = HasilUjian::where('ujian_id', $id)->get();
        $hasEssay = $ujian->soalEssayOtomatis()->count() > 0;

        // Jika ada essay, pastikan sudah dikoreksi
        if ($hasEssay) {
            $belumDinilai = $hasilUjians->where('status', 'selesai')->count();
            if ($belumDinilai > 0) {
                return back()->withErrors(["Masih ada $belumDinilai siswa yang belum dikoreksi essay-nya."]);
            }
        }

        // Audit butir 12: jangan timpa nilai manual/ujian lain dan jangan
        // lewati siswa belum mengerjakan diam-diam. Finalisasi pertama
        // yang berdampak menampilkan peringatan berisi jumlah + nama;
        // guru menekan tombol konfirmasi untuk melanjutkan.
        if (!$request->boolean('konfirmasi_finalisasi')) {
            $peringatan = $this->peringatanFinalisasi($ujian, $hasilUjians);
            if ($peringatan['jumlah_timpa'] > 0 || $peringatan['jumlah_belum'] > 0) {
                return back()->with('peringatan_finalisasi', $peringatan);
            }
        }

        if (!$hasEssay) {
            // Jika hanya PG, set status ke dinilai dan nilai_akhir = nilai_pg
            foreach ($hasilUjians->where('status', 'selesai') as $h) {
                $h->update([
                    'status'      => 'dinilai',
                    'nilai_akhir' => $h->nilai_pg,
                ]);
            }
        }

        // Simpan nilai_akhir ke tabel nilais (kolom ulangan) – Batch upsert agar efisien dan bebas N+1 query
        DB::beginTransaction();
        try {
            $hasilList = HasilUjian::where('ujian_id', $id)
                ->where('status', 'dinilai')
                ->get();

            $now = now();
            $upsertData = [];

            foreach ($hasilList as $hasil) {
                $upsertData[] = [
                    'siswa_id'   => $hasil->siswa_id,
                    'bab'        => $ujian->bab,
                    'bab_id'     => $ujian->bab_id ?? Bab::resolve($ujian->bab)?->id,
                    'periode_id' => $ujian->periode_id ?? PeriodeAkademik::aktifId(),
                    'ulangan'    => $hasil->nilai_akhir,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }

            if (!empty($upsertData)) {
                Nilai::upsert(
                    $upsertData,
                    ['siswa_id', 'bab', 'periode_id'],
                    ['bab_id', 'ulangan', 'updated_at']
                );
            }

            // Struktur Daftar Nilai baru: ujian lingkup materi masuk
            // Sumatif Lingkup Materi (bila tabelnya sudah dimigrasi).
            $babId = $ujian->bab_id ?? Bab::resolve($ujian->bab)?->id;
            if ($babId && Schema::hasTable('nilai_sumatif_lingkups')) {
                $sumatifData = [];
                foreach ($hasilList as $hasil) {
                    $sumatifData[] = [
                        'siswa_id' => $hasil->siswa_id,
                        'bab_id' => $babId,
                        'periode_id' => $ujian->periode_id ?? PeriodeAkademik::aktifId(),
                        'guru_id' => auth()->id(),
                        'nilai' => $hasil->nilai_akhir,
                        'sumber' => 'ujian',
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }
                if (!empty($sumatifData)) {
                    NilaiSumatifLingkup::upsert(
                        $sumatifData,
                        ['siswa_id', 'bab_id', 'periode_id'],
                        ['guru_id', 'nilai', 'sumber', 'updated_at']
                    );
                }
            }

            $savedCount = count($upsertData);

            DB::commit();
            Audit::catat('finalisasi_ujian', 'ujian', $ujian->id,
                "Finalisasi ujian {$ujian->id}: $savedCount nilai ke sumatif lingkup materi");
            return back()->with('success', "Nilai ujian telah difinalisasi! $savedCount nilai berhasil disimpan ke Sumatif Lingkup Materi di Daftar Nilai.");
        } catch (\Exception $e) {
            DB::rollBack();
            \Illuminate\Support\Facades\Log::error('Gagal finalisasi ujian', ['error' => $e->getMessage()]);
            return back()->withErrors(['Finalisasi gagal dan tidak ada nilai yang diubah. Coba lagi; bila tetap gagal hubungi admin.']);
        }
    }


    // ==================== HELPER ====================

    public function indexHasil(Request $request)
    {
        $query = $this->scopeMilik(Ujian::with('kelasList'))
            ->withCount([
                'soals', 
                'hasilUjians',
                'hasilUjians as selesai_count' => function ($q) {
                    $q->whereIn('status', ['selesai', 'dinilai']);
                },
                'hasilUjians as perlu_koreksi_count' => function ($q) {
                    $q->where('status', 'selesai');
                },
                'soals as soal_essay_count' => function ($q) {
                    $q->where('tipe', 'essay');
                    if (\Illuminate\Support\Facades\Schema::hasColumn('soals', 'mode_essay')) {
                        $q->where(function ($w) {
                            $w->where('mode_essay', 'otomatis')->orWhereNull('mode_essay');
                        });
                    }
                }
            ])
            ->where('status', 'selesai')
            ->orderBy('created_at', 'desc');

        // Menu Hasil & Koreksi khusus ujian selesai. Arsip disembunyikan
        // secara bawaan dan hanya tampil melalui filter arsip.
        $query = $this->filterArsip($query, $request->boolean('arsip'));

        $ujians = $query->paginate(15)->withQueryString();

        foreach ($ujians as $ujian) {
            $ujian->perlu_koreksi = ($ujian->soal_essay_count > 0 && $ujian->perlu_koreksi_count > 0);
        }

        return view('guru.ujian.hasil-index', compact('ujians'));
    }

    public function showHasil(Request $request, $id)
    {
        $ujian = Ujian::with(['kelasList', 'soals'])->findOrFail($id);
        $this->assertPemilik($ujian);
        $selectedKelas = $request->input('kelas_id', '');

        // Ambil daftar kelas yang ditargetkan oleh ujian ini (jika ada target khusus), atau semua kelas
        $kelasList = $ujian->kelasList->count() > 0
            ? $ujian->kelasList
            : auth()->user()->kelasMengajar()->orderBy('nama_kelas', 'asc')->get();

        // Hitung statistik ringkas per kelas (total peserta & yang belum dinilai) untuk badge navigasi tab
        $statsPerKelas = HasilUjian::where('ujian_id', $id)
            ->join('siswas', 'hasil_ujians.siswa_id', '=', 'siswas.id')
            ->selectRaw('siswas.kelas_id, count(*) as total, sum(case when hasil_ujians.status != "dinilai" then 1 else 0 end) as belum_dinilai, avg(hasil_ujians.nilai_akhir) as rata_rata')
            ->groupBy('siswas.kelas_id')
            ->get()
            ->keyBy('kelas_id');

        $hasilUjians = collect();
        $selectedKelasObj = null;
        $stats = null;

        $kkmSetting = Setting::where('key', 'kkm_nilai')->first();
        $kkm = $kkmSetting ? (float)$kkmSetting->value : 75;
        $hasEssay = $ujian->soalEssayOtomatis()->count() > 0;

        // Hanya load data detail siswa dan KPI jika kelas_id dipilih
        if ($selectedKelas) {
            $selectedKelasObj = Kelas::find($selectedKelas);

            $hasilUjians = HasilUjian::where('ujian_id', $id)
                ->whereHas('siswa', function ($q) use ($selectedKelas) {
                    $q->where('kelas_id', $selectedKelas);
                })
                ->with(['siswa.user', 'siswa.kelas'])
                ->orderByRaw("CASE WHEN status = 'dinilai' THEN 1 ELSE 0 END ASC")
                ->orderBy('created_at', 'desc')
                ->get();

            // Hitung statistik analisis hasil ujian khusus untuk kelas yang dipilih
            $totalPeserta = $hasilUjians->count();
            $rataKelas = $totalPeserta > 0 ? round($hasilUjians->avg('nilai_akhir'), 1) : 0;
            $nilaiTertinggi = $totalPeserta > 0 ? round($hasilUjians->max('nilai_akhir'), 1) : 0;
            $nilaiTerendah = $totalPeserta > 0 ? round($hasilUjians->min('nilai_akhir'), 1) : 0;
            $tuntasCount = $hasilUjians->where('nilai_akhir', '>=', $kkm)->count();
            $belumTuntasCount = $hasilUjians->where('nilai_akhir', '<', $kkm)->count();
            $persenTuntas = $totalPeserta > 0 ? round(($tuntasCount / $totalPeserta) * 100, 1) : 0;

            $stats = [
                'total_peserta' => $totalPeserta,
                'rata_kelas' => $rataKelas,
                'nilai_tertinggi' => $nilaiTertinggi,
                'nilai_terendah' => $nilaiTerendah,
                'tuntas_count' => $tuntasCount,
                'belum_tuntas_count' => $belumTuntasCount,
                'persen_tuntas' => $persenTuntas,
            ];
        }

        $cetak = $request->boolean('cetak');
        $periodeLabel = $ujian->periode_id ? Laporan::labelPeriode((int) $ujian->periode_id) : Laporan::labelPeriode(PeriodeAkademik::aktifId());
        $hasEssayManual = $ujian->soalEssayManual()->count() > 0;
        return view('guru.ujian.hasil-show', compact('ujian', 'hasilUjians', 'kelasList', 'selectedKelas', 'selectedKelasObj', 'kkm', 'hasEssay', 'hasEssayManual', 'stats', 'statsPerKelas', 'cetak', 'periodeLabel'));
    }

    /** Export CSV hasil ujian, termasuk siswa target yang belum mengerjakan. */
    public function exportHasil(Request $request, $id)
    {
        \App\Support\Audit::catat('export_hasil_ujian', 'ujians', $id, 'Export hasil ujian');
        $ujian = Ujian::with('kelasList')->findOrFail($id);
        $this->assertPemilik($ujian);
        $selectedKelas = $request->input('kelas_id');
        if ($selectedKelas) {
            $this->assertKelasAmpuanList([(int) $selectedKelas]);
        }

        $kelasTargetIds = $selectedKelas
            ? [(int) $selectedKelas]
            : ($ujian->kelasList->count() > 0
                ? $ujian->kelasList->pluck('id')->map(fn ($i) => (int) $i)->all()
                : $this->kelasIdsGuru());

        $siswas = Siswa::whereIn('kelas_id', $kelasTargetIds)
            ->with(['user', 'kelas'])
            ->orderBy('kelas_id')->orderBy(\App\Models\Siswa::kolomNisn())->get();
        $hasilMap = HasilUjian::where('ujian_id', $id)
            ->whereIn('siswa_id', $siswas->pluck('id'))
            ->get()->keyBy('siswa_id');

        $kkmSetting = Setting::where('key', 'kkm_nilai')->first();
        $kkm = $kkmSetting ? (float) $kkmSetting->value : 75;
        $periodeLabel = $ujian->periode_id
            ? Laporan::labelPeriode((int) $ujian->periode_id)
            : Laporan::labelPeriode(PeriodeAkademik::aktifId());
        $kelasLabel = $selectedKelas
            ? (Kelas::find($selectedKelas)?->nama_kelas ?? 'kelas')
            : 'semua_kelas';
        $filename = 'hasil_ujian_' . preg_replace('/[^A-Za-z0-9]+/', '_', $ujian->judul)
            . '_' . str_replace(' ', '_', $kelasLabel) . '.csv';
        $columns = ['No', 'NISN', 'Nama Lengkap', 'Kelas', 'Ujian', 'Bab', 'Periode', 'KKM',
            'Nilai PG', 'Nilai Essay', 'Nilai Akhir', 'Ketuntasan', 'Status', 'Mulai', 'Selesai'];

        $callback = function () use ($siswas, $hasilMap, $ujian, $kkm, $periodeLabel, $columns) {
            $file = fopen('php://output', 'w');
            fprintf($file, chr(0xEF) . chr(0xBB) . chr(0xBF));
            fputcsv($file, \App\Support\CsvAman::baris($columns), ';');
            foreach ($siswas as $index => $siswa) {
                $h = $hasilMap->get($siswa->id);
                fputcsv($file, \App\Support\CsvAman::baris([
                    $index + 1,
                    $siswa->nisn,
                    $siswa->user->name ?? '-',
                    $siswa->kelas->nama_kelas ?? '-',
                    $ujian->judul,
                    $ujian->bab ?? '-',
                    $periodeLabel,
                    Laporan::desimal($kkm, 0),
                    $h ? Laporan::desimal($h->nilai_pg, 2) : '-',
                    $h ? Laporan::desimal($h->nilai_essay, 2) : '-',
                    $h ? Laporan::desimal($h->nilai_akhir, 2) : '-',
                    $h ? ((float) $h->nilai_akhir >= $kkm ? 'TUNTAS' : 'BELUM TUNTAS') : 'BELUM MENGERJAKAN',
                    $h ? ucfirst($h->status) : 'Belum mengerjakan',
                    $h && $h->started_at ? $h->started_at->translatedFormat('d F Y H:i') : '-',
                    $h && $h->finished_at ? $h->finished_at->translatedFormat('d F Y H:i') : '-',
                ]), ';');
            }
            fclose($file);
        };

        return response()->stream($callback, 200, Laporan::csvHeaders($filename));
    }

    public function detailJawabanSiswa($id, $siswaId)
    {
        $ujian = Ujian::with('soals')->findOrFail($id);
        $this->assertPemilik($ujian);
        $siswa = Siswa::with(['user', 'kelas'])->findOrFail($siswaId);
        
        $hasil = HasilUjian::where('ujian_id', $id)
            ->where('siswa_id', $siswaId)
            ->first();

        if (!$hasil) {
            return back()->withErrors(['Siswa belum mengerjakan ujian ini.']);
        }

        $jawaban = JawabanSiswa::with('aiKoreksi')
            ->where('ujian_id', $id)
            ->where('siswa_id', $siswaId)
            ->get()
            ->keyBy('soal_id');

        $logs = LogUjian::where('ujian_id', $id)
            ->where('siswa_id', $siswaId)
            ->orderBy('created_at', 'desc')
            ->get();

        $kkmSetting = Setting::where('key', 'kkm_nilai')->first();
        $kkm = $kkmSetting ? (float)$kkmSetting->value : 75;

        return view('guru.ujian.hasil-detail-siswa', compact('ujian', 'siswa', 'hasil', 'jawaban', 'logs', 'kkm'));
    }

    public function updateNilaiSiswaIndividu(Request $request, $id, $siswaId)
    {
        $ujian = Ujian::findOrFail($id);
        $this->assertPemilik($ujian);
        if ($ujian->isArchived()) {
            return back()->withErrors(['Ujian ini sudah diarsipkan. Pulihkan dari arsip untuk mengubah nilai.']);
        }

        $request->validate([
            'nilai_pg' => 'required|numeric|min:0|max:100',
            'nilai_essay' => 'nullable|numeric|min:0|max:100',
            'nilai_akhir' => 'nullable|numeric|min:0|max:100',
            'essay_scores' => 'nullable|array',
            'essay_scores.*' => 'nullable|numeric|min:0|max:100',
        ]);

        $totalBobot = $ujian->totalBobotSistem();
        $bobotPg = $ujian->soalPg()->sum('bobot');
        $bobotEssay = $ujian->soalEssayOtomatis()->sum('bobot');

        // Audit butir 13: kunci baris hasil (urutan sama dengan submit)
        // dan larang mengubah nilai siswa yang masih mengerjakan, agar
        // siswa tidak terkunci di tengah ujian. Perubahan tercatat audit.
        $hasil = DB::transaction(function () use ($request, $id, $siswaId, $totalBobot, $bobotPg, $bobotEssay) {
            Ujian::whereKey($id)->lockForUpdate()->firstOrFail();
            $hasil = HasilUjian::where('ujian_id', $id)->where('siswa_id', $siswaId)
                ->lockForUpdate()->firstOrFail();
            if ($hasil->status === 'mengerjakan') {
                return null;
            }

            $nilaiPg = $request->input('nilai_pg', $hasil->nilai_pg);
            $nilaiEssay = $request->input('nilai_essay', $hasil->nilai_essay);
            if ($request->filled('nilai_akhir')) {
                $nilaiAkhir = $request->input('nilai_akhir');
            } elseif ($totalBobot > 0 && $bobotEssay > 0) {
                $nilaiAkhir = (($nilaiPg * $bobotPg) + (($nilaiEssay ?? 0) * $bobotEssay)) / $totalBobot;
            } else {
                $nilaiAkhir = $nilaiPg;
            }

            $lama = [
                'pg' => $hasil->nilai_pg, 'essay' => $hasil->nilai_essay,
                'akhir' => $hasil->nilai_akhir, 'status' => $hasil->status,
            ];
            $hasil->update([
                'nilai_pg' => round((float) $nilaiPg, 2),
                'nilai_essay' => $nilaiEssay === null ? null : round((float) $nilaiEssay, 2),
                'nilai_akhir' => round((float) $nilaiAkhir, 2),
                'status' => 'dinilai',
            ]);
            Audit::catat('ubah_nilai_individu', 'hasil_ujians', $hasil->id,
                "Ujian $id siswa $siswaId: PG {$lama['pg']}->{$hasil->nilai_pg}, "
                . "essay {$lama['essay']}->{$hasil->nilai_essay}, "
                . "akhir {$lama['akhir']}->{$hasil->nilai_akhir} (status {$lama['status']}->dinilai)");
            return $hasil;
        });

        if ($hasil === null) {
            return back()->withErrors([
                'Nilai siswa yang masih mengerjakan tidak bisa diubah. Tunggu siswa mengumpulkan atau akhiri ujian terlebih dahulu, lalu ubah nilainya.',
            ]);
        }

        return back()->with('success', 'Nilai lembar ujian siswa berhasil diperbarui!');
    }
}
