<?php

namespace App\Http\Controllers\Concerns;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use App\Http\Requests\StoreNilaiRequest;
use App\Http\Requests\UpdateNilaiRequest;
use App\Http\Requests\HapusNilaiBabRequest;
use App\Models\Bab;
use App\Models\Nilai;
use App\Models\PeriodeAkademik;
use App\Models\Siswa;
use App\Support\Audit;
use App\Support\Laporan;

use App\Models\Kelas;
use App\Models\PenilaianHarian;
use App\Models\Setting;
use App\Support\CsvAman;

trait GuruNilai
{
    public function nilai()
    {
        $kelas = $this->getKelasGuru();
        $kelas_id = request('kelas_id');
        $periode_id = $this->periodeFilter(request());
        [$rentangMulai, $rentangSelesai, $rentangLabel] = Laporan::rentang(request());
        $daftar_periode = PeriodeAkademik::daftar();

        if ($kelas_id && !$kelas->contains('id', $kelas_id)) {
            $kelas_id = null;
        }

        if ($kelas_id) {
            $siswas = Siswa::with(['kelas', 'nilais' => function ($q) use ($periode_id, $rentangMulai, $rentangSelesai) {
                    if ($periode_id) $q->where('periode_id', $periode_id);
                    Laporan::terapkanRentang($q, 'created_at', $rentangMulai, $rentangSelesai);
                }])->where('kelas_id', $kelas_id)->get();
            $riwayat_nilai = Nilai::with(['siswa.user', 'siswa.kelas'])
                ->when($periode_id, fn ($q) => $q->where('periode_id', $periode_id))
                ->when($rentangMulai || $rentangSelesai, fn ($q) => Laporan::terapkanRentang($q, 'created_at', $rentangMulai, $rentangSelesai))
                ->whereHas('siswa', function ($q) use ($kelas_id) {
                    $q->where('kelas_id', $kelas_id);
                })
                ->orderBy('created_at', 'desc')
                ->get();
                
            $siswaIds = $siswas->pluck('id')->toArray();
            $rataHarianAll = DB::table('penilaian_harians')
                ->whereIn('siswa_id', $siswaIds)
                ->groupBy('siswa_id')
                ->select('siswa_id', DB::raw('AVG(nilai) as rata_harian'))
                ->pluck('rata_harian', 'siswa_id')
                ->toArray();
        } else {
            $siswas = collect();
            $riwayat_nilai = collect();
            $rataHarianAll = [];
        }

        foreach ($siswas as $s) {
            $s->rata_harian = round((float)($rataHarianAll[$s->id] ?? 80), 1);
        }

        // Daftar bab dari master bab (relasi pasti ujian <-> nilai).
        $daftar_bab = Bab::orderBy('nama')->pluck('nama');
        
        $babSudahAdaPerKelas = Nilai::join('siswas', 'nilais.siswa_id', '=', 'siswas.id')
            ->when($periode_id, fn ($q) => $q->where('nilais.periode_id', $periode_id))
            ->select('siswas.kelas_id', 'nilais.bab')
            ->distinct()
            ->get()
            ->groupBy('kelas_id')
            ->map(fn($items) => $items->pluck('bab')->values()->all())
            ->toArray();

        $kkmSetting = Setting::where('key', 'kkm_nilai')->first();
        $kkm = $kkmSetting ? $kkmSetting->value : 75;

        return view('guru.nilai', compact('kelas', 'siswas', 'riwayat_nilai', 'daftar_bab', 'kkm', 'babSudahAdaPerKelas', 'daftar_periode', 'periode_id', 'rentangLabel'));
    }

    public function getRataUjian(Request $request)
    {
        $babNama = trim($request->bab ?? '');
        $bab = Bab::cari($babNama);
        $siswaAmpuan = Siswa::whereIn('kelas_id', $this->kelasIdsGuru())->pluck('id');

        if ($babNama !== '' && !$bab) {
            // Bab tidak ada di master: jangan tebak, beri peringatan ke guru.
            return response()->json([
                '_peringatan' => 'Bab "' . $babNama . '" belum ada di master bab, nilai ulangan tidak ditarik. Pilih nama bab yang sama persis dengan bab ujian.',
            ]);
        }

        $rata = [];
        if ($bab) {
            $rata = DB::table('hasil_ujians')
                ->join('ujians', 'hasil_ujians.ujian_id', '=', 'ujians.id')
                ->where('ujians.bab_id', $bab->id)
                ->whereIn('hasil_ujians.siswa_id', $siswaAmpuan)
                ->whereIn('hasil_ujians.status', ['selesai', 'dinilai', 'mengerjakan'])
                ->groupBy('hasil_ujians.siswa_id')
                ->select('hasil_ujians.siswa_id', DB::raw('AVG(hasil_ujians.nilai_akhir) as rata_nilai'))
                ->pluck('rata_nilai', 'siswa_id')
                ->toArray();

            if (empty($rata)) {
                $rata = DB::table('nilais')
                    ->where('bab_id', $bab->id)
                    ->whereIn('siswa_id', $siswaAmpuan)
                    ->whereNotNull('ulangan')->where('ulangan', '>', 0)
                    ->pluck('ulangan', 'siswa_id')->toArray();
            }
        }

        if ($bab && empty($rata)) {
            return response()->json([
                '_peringatan' => 'Belum ada nilai ulangan untuk bab "' . $bab->nama . '". Nilai ulangan tidak ditarik dari bab lain.',
            ]);
        }

        return response()->json(collect($rata)->map(fn ($v) => round((float) $v, 2)));
    }

    public function storeNilai(StoreNilaiRequest $request)
    {
        // Validasi komponen 0-100 di StoreNilaiRequest.
        $sertakan_ulangan = $request->has('sertakan_ulangan') && $request->sertakan_ulangan == 1;
        $p_ulangan_raw = $sertakan_ulangan ? (float)($request->p_ulangan ?? 0) : 0;
        $p_harian_raw = (float)($request->p_harian ?? 0);
        $p_tugas_raw = (float)($request->p_tugas ?? 0);
        $p_quiz_raw = (float)($request->p_quiz ?? 0);
        $p_proyek_raw = (float)($request->p_proyek ?? 0);

        $totalBobotAktif = $p_harian_raw + $p_tugas_raw + $p_quiz_raw + $p_proyek_raw + $p_ulangan_raw;
        if ($totalBobotAktif <= 0) {
            return back()->withErrors(['Minimal pilih satu komponen penilaian dengan bobot lebih dari 0%.']);
        }

        $siswaIds = array_keys($request->nilai);
        $this->assertSiswaAmpuan($siswaIds);
        $babReq = trim($request->bab);
        $babMaster = Bab::resolve($babReq);
        $periodeId = PeriodeAkademik::aktifId();
        $isForceUpdate = $request->boolean('force_update') || $request->input('mode') === 'update';

        // Check if grades already exist for this class and bab
        $sudahAda = Nilai::whereIn('siswa_id', $siswaIds)
            ->where('bab_id', $babMaster?->id)
            ->where('periode_id', $periodeId)
            ->exists();

        if ($sudahAda && !$isForceUpdate) {
            return back()->withInput()->withErrors([
                'Nilai untuk Bab "' . $babReq . '" pada kelas ini sudah pernah diinput. Silakan klik tombol "Muat Data" atau gunakan tab "Riwayat & Edit Nilai" jika ingin memperbarui nilai.'
            ]);
        }

        // Pre-calculate rata_harian for these students
        $rataHarianMap = \App\Models\PenilaianHarian::whereIn('siswa_id', $siswaIds)
            ->groupBy('siswa_id')
            ->select('siswa_id', DB::raw('AVG(nilai) as rata_harian'))
            ->pluck('rata_harian', 'siswa_id')
            ->toArray();

        // Pre-calculate rata_ulangan
        $rataUlanganMap = [];
        
        if (Schema::hasTable('hasil_ujians') && Schema::hasTable('ujians')) {
            $queryUlangan = DB::table('hasil_ujians')
                ->join('ujians', 'hasil_ujians.ujian_id', '=', 'ujians.id')
                ->whereIn('hasil_ujians.siswa_id', $siswaIds)
                ->whereIn('hasil_ujians.status', ['selesai', 'dinilai']);

            $queryUlangan->where('ujians.bab_id', $babMaster?->id);

            $rataUlanganMap = $queryUlangan
                ->groupBy('hasil_ujians.siswa_id')
                ->select('hasil_ujians.siswa_id', DB::raw('AVG(hasil_ujians.nilai_akhir) as rata_ulangan'))
                ->pluck('rata_ulangan', 'siswa_id')
                ->toArray();
        }

        // Pre-fetch existing nilai fallback
        $existingNilaiMap = \App\Models\Nilai::whereIn('siswa_id', $siswaIds)
            ->where('bab_id', $babMaster?->id)
            ->where('periode_id', $periodeId)
            ->pluck('ulangan', 'siswa_id')
            ->toArray();

        $upsertData = [];
        $now = now();

        foreach ($request->nilai as $siswa_id => $data) {
            $tugas = (isset($data['tugas']) && $data['tugas'] !== '' && $p_tugas_raw > 0) ? (float)$data['tugas'] : 0;
            $quiz = (isset($data['quiz']) && $data['quiz'] !== '' && $p_quiz_raw > 0) ? (float)$data['quiz'] : 0;
            $proyek = (isset($data['proyek']) && $data['proyek'] !== '' && $p_proyek_raw > 0) ? (float)$data['proyek'] : 0;
            
            // Hitung rata-rata nilai harian (jika bobot harian aktif)
            if ($p_harian_raw > 0) {
                if (isset($data['harian']) && $data['harian'] !== '' && $data['harian'] !== null) {
                    $rata_harian = (float)$data['harian'];
                } else {
                    $rata_harian = (float)($rataHarianMap[$siswa_id] ?? 80);
                }
            } else {
                $rata_harian = 0;
            }

            // Hitung rata-rata nilai ulangan (jika sertakan ulangan & bobot aktif)
            if ($sertakan_ulangan && $p_ulangan_raw > 0) {
                if (isset($data['ulangan']) && $data['ulangan'] !== '' && $data['ulangan'] !== null && (float)$data['ulangan'] > 0) {
                    $rata_ulangan = (float)$data['ulangan'];
                } else {
                    $rata_ulangan = $rataUlanganMap[$siswa_id] ?? ($existingNilaiMap[$siswa_id] ?? 0);
                }
            } else {
                $rata_ulangan = 0;
            }

            // Hitung nilai akhir ternormalisasi hanya dari bobot komponen yang aktif
            $totalNilaiBobot = ($rata_harian * $p_harian_raw)
                             + ($tugas * $p_tugas_raw)
                             + ($quiz * $p_quiz_raw)
                             + ($proyek * $p_proyek_raw)
                             + ($rata_ulangan * $p_ulangan_raw);

            $nilai_akhir = round($totalNilaiBobot / $totalBobotAktif, 2);

            $upsertData[] = [
                'siswa_id' => $siswa_id,
                'bab' => $babMaster?->nama ?? $babReq,
                'bab_id' => $babMaster?->id,
                'periode_id' => $periodeId,
                'tugas' => round($tugas, 2),
                'quiz' => round($quiz, 2),
                'proyek' => round($proyek, 2),
                'ulangan' => round((float)$rata_ulangan, 2),
                'nilai_akhir' => round($nilai_akhir, 2),
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        if (!empty($upsertData)) {
            \App\Models\Nilai::upsert(
                $upsertData,
                ['siswa_id', 'bab', 'periode_id'],
                ['bab_id', 'tugas', 'quiz', 'proyek', 'ulangan', 'nilai_akhir', 'updated_at']
            );
        }

        Audit::catat('simpan_nilai', 'nilais', null, 'Menyimpan nilai ' . count($request->input('nilai', [])) . ' siswa');
        return back()->with('success', 'Nilai berhasil disimpan!');
    }

    public function updateNilai(UpdateNilaiRequest $request, $id)
    {
        $sertakan_ulangan = $request->has('sertakan_ulangan') && $request->sertakan_ulangan == 1;
        $p_ulangan_raw = $sertakan_ulangan ? (float)($request->p_ulangan ?? 0) : 0;
        $p_harian_raw = (float)($request->p_harian ?? 0);
        $p_tugas_raw = (float)($request->p_tugas ?? 0);
        $p_quiz_raw = (float)($request->p_quiz ?? 0);
        $p_proyek_raw = (float)($request->p_proyek ?? 0);

        $totalBobotAktif = $p_harian_raw + $p_tugas_raw + $p_quiz_raw + $p_proyek_raw + $p_ulangan_raw;
        if ($totalBobotAktif <= 0) {
            return back()->withErrors(['Minimal pilih satu komponen penilaian dengan bobot lebih dari 0%.']);
        }

        $nilai = Nilai::findOrFail($id);
        $this->assertSiswaAmpuan([$nilai->siswa_id]);
        $babMaster = Bab::resolve(trim($request->bab));

        if ($p_harian_raw > 0) {
            if ($request->has('harian') && $request->harian !== null && $request->harian !== '') {
                $rata_harian = (float)$request->harian;
            } else {
                $rata_harian = PenilaianHarian::where('siswa_id', $nilai->siswa_id)->avg('nilai') ?? 80;
            }
        } else {
            $rata_harian = 0;
        }

        if ($sertakan_ulangan && $p_ulangan_raw > 0) {
            if ($request->has('ulangan') && $request->ulangan !== null && $request->ulangan !== '') {
                $rata_ulangan = (float)$request->ulangan;
            } else {
                $queryUlangan = DB::table('hasil_ujians')
                    ->join('ujians', 'hasil_ujians.ujian_id', '=', 'ujians.id')
                    ->where('hasil_ujians.siswa_id', $nilai->siswa_id)
                    ->where('ujians.bab_id', $babMaster?->id)
                    ->whereIn('hasil_ujians.status', ['selesai', 'dinilai']);

                $rata_ulangan = $queryUlangan->avg('hasil_ujians.nilai_akhir');

                if ($rata_ulangan === null) {
                    $rata_ulangan = $nilai->ulangan ?? 0;
                }
            }
        } else {
            $rata_ulangan = 0;
        }

        $tugas = $p_tugas_raw > 0 ? (float)$request->tugas : 0;
        $quiz = $p_quiz_raw > 0 ? (float)$request->quiz : 0;
        $proyek = $p_proyek_raw > 0 ? (float)$request->proyek : 0;

        $totalNilaiBobot = ($rata_harian * $p_harian_raw)
                         + ($tugas * $p_tugas_raw)
                         + ($quiz * $p_quiz_raw)
                         + ($proyek * $p_proyek_raw)
                         + ((float)$rata_ulangan * $p_ulangan_raw);

        $nilai_akhir = round($totalNilaiBobot / $totalBobotAktif, 2);

        $nilai->update([
            'bab' => $babMaster?->nama ?? trim($request->bab),
            'bab_id' => $babMaster?->id,
            'tugas' => round($tugas, 2),
            'quiz' => round($quiz, 2),
            'proyek' => round($proyek, 2),
            'ulangan' => round((float)$rata_ulangan, 2),
            'nilai_akhir' => round($nilai_akhir, 2),
        ]);

        Audit::catat('ubah_nilai', 'nilais', $id, 'Memperbarui nilai');
        return back()->with('success', 'Nilai berhasil diperbarui!');
    }

    public function destroyNilai($id)
    {
        $nilai = Nilai::findOrFail($id);
        $this->assertSiswaAmpuan([$nilai->siswa_id]);
        $nilai->delete();
        Audit::catat('hapus_nilai', 'nilais', $id, 'Menghapus nilai');
        return back()->with('success', 'Data nilai berhasil dihapus!');
    }

    /** Halaman khusus Rekap Nilai di menu Laporan (filter kelas/periode/bulan-rentang, cetak seluruh data). */
    public function rekapNilai(Request $request)
    {
        $kelas = $this->getKelasGuru();
        $kelas_id = $request->kelas_id;
        $periode_id = $this->periodeFilter($request);
        [$rentangMulai, $rentangSelesai, $rentangLabel] = Laporan::rentang($request);
        $daftar_periode = PeriodeAkademik::daftar();
        $cetak = $request->boolean('cetak');

        if ($kelas_id && !$kelas->contains('id', $kelas_id)) {
            $kelas_id = null;
        }

        $siswas = collect();
        $daftarBab = [];
        if ($kelas_id) {
            $siswas = Siswa::where('kelas_id', $kelas_id)->with(['user', 'kelas', 'nilais' => function ($q) use ($periode_id, $rentangMulai, $rentangSelesai) {
                if ($periode_id) $q->where('periode_id', $periode_id);
                Laporan::terapkanRentang($q, 'created_at', $rentangMulai, $rentangSelesai);
                $q->orderBy('bab');
            }])->orderBy(\App\Models\Siswa::kolomNisn())->get();
            $daftarBab = $siswas->flatMap(fn ($sw) => $sw->nilais->pluck('bab'))->unique()->values()->all();
        }

        $kkmSetting = Setting::where('key', 'kkm_nilai')->first();
        $kkm = $kkmSetting ? (float) $kkmSetting->value : 75.0;
        $periodeLabel = Laporan::labelPeriode($periode_id);
        $kelasObj = $kelas_id ? $kelas->firstWhere('id', (int) $kelas_id) : null;

        return view('guru.rekap-nilai', compact(
            'kelas', 'kelas_id', 'kelasObj', 'siswas', 'daftarBab', 'kkm',
            'daftar_periode', 'periode_id', 'periodeLabel', 'rentangLabel', 'cetak'
        ));
    }

    public function exportNilai(Request $request)
    {
        Audit::catat('export_nilai', null, null, 'Export oleh guru');
        $kelas_id = $request->kelas_id;
        if (!$kelas_id) {
            return back()->withErrors(['Pilih kelas terlebih dahulu untuk mengekspor nilai!']);
        }

        $this->assertKelasAmpuan($kelas_id);
        $kelas = Kelas::findOrFail($kelas_id);
        $periode_id = $this->periodeFilter($request);
        [$rentangMulai, $rentangSelesai, $rentangLabel] = Laporan::rentang($request);
        $periodeLabel = Laporan::labelPeriode($periode_id);
        $siswas = Siswa::where('kelas_id', $kelas_id)->with(['user', 'kelas', 'nilais' => function ($q) use ($periode_id, $rentangMulai, $rentangSelesai) {
            if ($periode_id) $q->where('periode_id', $periode_id);
            Laporan::terapkanRentang($q, 'created_at', $rentangMulai, $rentangSelesai);
            $q->orderBy('bab');
        }])->orderBy(\App\Models\Siswa::kolomNisn())->get();
        $daftarBab = $siswas->flatMap(fn ($sw) => $sw->nilais->pluck('bab'))->unique()->values()->all();

        // Komponen harian tersimpan sebagai rata-rata penilaian harian lama (data dipertahankan).
        $rataHarian = DB::table('penilaian_harians')
            ->whereIn('siswa_id', $siswas->pluck('id'))
            ->groupBy('siswa_id')
            ->select('siswa_id', DB::raw('AVG(nilai) as rata'))
            ->pluck('rata', 'siswa_id');

        $kkmSetting = Setting::where('key', 'kkm_nilai')->first();
        $kkm = $kkmSetting ? (float) $kkmSetting->value : 75.0;

        $filename = 'rekap_nilai_' . str_replace(' ', '_', $kelas->nama_kelas)
            . '_' . Laporan::slugPeriodeRentang($request, $periode_id) . '.csv';

        $callback = function () use ($siswas, $daftarBab, $kkm, $periodeLabel, $rentangLabel, $rataHarian, $kelas) {
            $file = fopen('php://output', 'w');
            fprintf($file, chr(0xEF) . chr(0xBB) . chr(0xBF)); // UTF-8 BOM untuk Excel

            $columns = ['No', 'NISN', 'Nama Lengkap', 'Kelas', 'Periode', 'Rentang', 'KKM', 'Harian (rata-rata tersimpan)'];
            foreach ($daftarBab as $bab) {
                foreach (['Tugas', 'Quiz', 'Proyek', 'Ulangan', 'Nilai Akhir'] as $komponen) {
                    $columns[] = $bab . ' - ' . $komponen;
                }
            }
            $columns[] = 'Rata-rata Rapor';
            $columns[] = 'Status';
            fputcsv($file, \App\Support\CsvAman::baris($columns), ';');

            foreach ($siswas as $index => $siswa) {
                $nilaiMap = $siswa->nilais->keyBy('bab');
                $row = [
                    $index + 1,
                    $siswa->nisn,
                    $siswa->user->name ?? '-',
                    $kelas->nama_kelas,
                    $periodeLabel,
                    $rentangLabel ?? '-',
                    Laporan::desimal($kkm, 0),
                    isset($rataHarian[$siswa->id]) ? Laporan::desimal($rataHarian[$siswa->id], 2) : '-',
                ];
                foreach ($daftarBab as $bab) {
                    $n = $nilaiMap->get($bab);
                    foreach (['tugas', 'quiz', 'proyek', 'ulangan', 'nilai_akhir'] as $field) {
                        $row[] = $n ? Laporan::desimal($n->$field, 2) : '-';
                    }
                }
                $totalBab = $siswa->nilais->count();
                $rataRata = $totalBab > 0 ? $siswa->nilais->avg('nilai_akhir') : null;
                $row[] = $totalBab > 0 ? Laporan::desimal($rataRata, 2) : '-';
                $row[] = $totalBab > 0 ? ($rataRata >= $kkm ? 'TUNTAS' : 'BELUM TUNTAS') : 'BELUM DINILAI';
                fputcsv($file, \App\Support\CsvAman::baris($row), ';');
            }
            fclose($file);
        };

        return response()->stream($callback, 200, Laporan::csvHeaders($filename));
    }

    public function destroyNilaiByBab(HapusNilaiBabRequest $request)
    {
        $bab = trim($request->bab);
        $babMaster = Bab::cari($bab);

        // Audit butir 22: bab yang tidak ditemukan di master tidak boleh
        // menghapus apa pun (sebelumnya bab_id kosong bisa menghapus
        // massal nilai tanpa bab). Hapus hanya bab master yang pasti,
        // siswa kelas ampuan, dan satu periode, setelah konfirmasi
        // jumlah data yang akan terhapus.
        if (!$babMaster) {
            return back()->withErrors([
                "Materi/Bab '$bab' tidak ditemukan di master bab. Tidak ada nilai yang dihapus.",
            ]);
        }
        $periodeId = $this->periodeFilter($request);
        $queryHapus = Nilai::where('bab_id', $babMaster->id)
            ->whereHas('siswa', fn ($q) => $q->whereIn('kelas_id', $this->kelasIdsGuru()))
            ->when($periodeId, fn ($q, $pid) => $q->where('periode_id', $pid));
        $jumlah = (clone $queryHapus)->count();

        if ($jumlah === 0) {
            return back()->withErrors(["Tidak ada data nilai yang ditemukan untuk Materi/Bab: '$bab'."]);
        }
        if (!$request->boolean('konfirmasi_hapus_bab')) {
            return back()->with('peringatan_hapus_bab', [
                'bab' => $babMaster->nama,
                'jumlah' => $jumlah,
                'periode_id' => $periodeId,
                'periode_label' => $periodeId ? Laporan::labelPeriode((int) $periodeId) : 'semua periode',
            ]);
        }

        $deletedCount = $queryHapus->delete();
        Audit::catat('hapus_nilai_per_bab', 'nilais', null,
            "Hapus $deletedCount nilai bab {$babMaster->nama} periode " . ($periodeId ?? 'semua'));
        return back()->with('success', "Berhasil menghapus $deletedCount data nilai untuk Materi/Bab: '$bab'!");
    }

}
