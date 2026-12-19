<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Kelas;
use App\Models\Siswa;
use App\Models\Absensi;
use App\Models\Nilai;
use App\Models\User;
use App\Models\Komentar;
use App\Models\Setting;
use App\Models\Materi;
use App\Models\Tugas;
use App\Models\Artikel;
use App\Models\PenilaianHarian;
use App\Models\JurnalMengajar;
use App\Models\Ujian;
use App\Models\HasilUjian;
use App\Models\PeriodeAkademik;
use App\Models\Bab;
use App\Models\WaliKelas;
use App\Models\AnakBermasalah;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use App\Support\Laporan;
use App\Support\ExportPdfPresensi;
use App\Support\Audit;

class GuruController extends Controller
{
    /**
     * Mengambil daftar kelas yang diampu oleh guru yang sedang login.
     */
    protected function getKelasGuru()
    {
        return \Illuminate\Support\Facades\Auth::user()->kelasMengajar()->orderBy('nama_kelas', 'asc')->get();
    }

    protected function kelasIdsGuru(): array
    {
        return $this->getKelasGuru()->pluck('id')->map(fn ($i) => (int) $i)->all();
    }

    protected function assertKelasAmpuan($kelasId): void
    {
        if (!in_array((int) $kelasId, $this->kelasIdsGuru(), true)) {
            abort(403, 'Kelas ini bukan kelas ampuan Anda.');
        }
    }

    /** Semua siswa pada daftar harus dari kelas ampuan guru login. */
    protected function assertSiswaAmpuan(array $siswaIds): void
    {
        $siswaIds = array_values(array_unique(array_map('intval', $siswaIds)));
        if (empty($siswaIds)) return;
        $valid = Siswa::whereIn('id', $siswaIds)
            ->whereIn('kelas_id', $this->kelasIdsGuru())->count();
        if ($valid !== count($siswaIds)) {
            abort(403, 'Ada siswa di luar kelas ampuan Anda.');
        }
    }

    protected function periodeFilter(Request $request): ?int
    {
        $v = $request->input('periode_id');
        if ($v === 'semua') return null;
        if ($v) return (int) $v;
        return PeriodeAkademik::aktifId();
    }

    /**
     * Simpan presensi satu sumber (wali/mapel) tanpa menimpa sumber lain.
     * Periode ditentukan dari tanggal, kelas/guru dicatat sebagai snapshot.
     * Sebelum migrasi sumber dijalankan, berperilaku seperti lama.
     */
    /** @return array{tersimpan:int,dilewati:int} */
    protected function simpanPresensi(string $sumber, string $tanggal, array $absensi, ?int $kelasIdTetap = null): array
    {
        $kelasPerSiswa = $kelasIdTetap
            ? []
            : Siswa::whereIn('id', array_map('intval', array_keys($absensi)))->pluck('kelas_id', 'id')->all();
        $periodeId = PeriodeAkademik::untukTanggal($tanggal);
        $now = now();
        $adaSumber = Absensi::kolomSumberAda();
        $upsertData = [];
        foreach ($absensi as $siswa_id => $status) {
            $baris = [
                'siswa_id' => (int) $siswa_id,
                'tanggal' => $tanggal,
                'status' => $status,
                'periode_id' => $periodeId,
                'created_at' => $now,
                'updated_at' => $now,
            ];
            if ($adaSumber) {
                $baris['sumber'] = $sumber;
                $baris['kelas_id'] = $kelasIdTetap ?? ($kelasPerSiswa[(int) $siswa_id] ?? null);
                $baris['guru_id'] = auth()->id();
            }
            $upsertData[] = $baris;
        }
        // Kepemilikan presensi mapel (audit butir 31): baris yang sudah
        // diisi guru lain pada tanggal+sumber sama tidak ditimpa.
        $dilewati = 0;
        if ($adaSumber && $sumber === Absensi::SUMBER_MAPEL && $upsertData) {
            $pemilik = Absensi::where('tanggal', $tanggal)->where('sumber', $sumber)
                ->whereIn('siswa_id', array_column($upsertData, 'siswa_id'))
                ->pluck('guru_id', 'siswa_id');
            $upsertData = array_values(array_filter($upsertData, function ($baris) use ($pemilik, &$dilewati) {
                $guruPemilik = $pemilik[$baris['siswa_id']] ?? null;
                if ($guruPemilik !== null && (int) $guruPemilik !== (int) auth()->id()) {
                    $dilewati++;
                    return false;
                }
                return true;
            }));
        }
        if (!$upsertData) return ['tersimpan' => 0, 'dilewati' => $dilewati];
        Absensi::upsert(
            $upsertData,
            $adaSumber ? ['siswa_id', 'tanggal', 'sumber'] : ['siswa_id', 'tanggal'],
            $adaSumber
                ? ['status', 'periode_id', 'kelas_id', 'guru_id', 'updated_at']
                : ['status', 'periode_id', 'updated_at']
        );
        return ['tersimpan' => count($upsertData), 'dilewati' => $dilewati];
    }

    public function dashboard()
    {
        $kelasGuru = $this->getKelasGuru();
        $kelasIds = $kelasGuru->pluck('id');
        $totalKelas = $kelasGuru->count();
        $totalSiswa = Siswa::whereIn('kelas_id', $kelasIds)->count();

        $today = now()->toDateString();
        
        $agregasiHariIni = Absensi::sumber(Absensi::SUMBER_MAPEL)->where('tanggal', $today)
            ->whereHas('siswa', fn ($q) => $q->whereIn('kelas_id', $kelasIds))
            ->selectRaw('count(*) as total, 
                         sum(case when status = "hadir" then 1 else 0 end) as hadir,
                         sum(case when status = "sakit" then 1 else 0 end) as sakit,
                         sum(case when status = "izin" then 1 else 0 end) as izin,
                         sum(case when status = "alpha" then 1 else 0 end) as alpha')
            ->first();

        $sudahDiabsen  = (int)($agregasiHariIni->total ?? 0);
        $hadirHariIni  = (int)($agregasiHariIni->hadir ?? 0);
        $sakitHariIni  = (int)($agregasiHariIni->sakit ?? 0);
        $izinHariIni   = (int)($agregasiHariIni->izin ?? 0);
        $alphaHariIni  = (int)($agregasiHariIni->alpha ?? 0);

        // Data grafik kehadiran 7 hari terakhir (dari DB nyata)
        $startDate = now()->subDays(6)->toDateString();
        
        $agregasi7Hari = Absensi::sumber(Absensi::SUMBER_MAPEL)->whereBetween('tanggal', [$startDate, $today])
            ->whereHas('siswa', fn ($q) => $q->whereIn('kelas_id', $kelasIds))
            ->selectRaw('tanggal, count(*) as total, sum(case when status = "hadir" then 1 else 0 end) as hadir')
            ->groupBy('tanggal')
            ->get()
            ->keyBy('tanggal');

        $chartLabels = [];
        $chartData   = [];
        for ($i = 6; $i >= 0; $i--) {
            $dateObj = now()->subDays($i);
            $dateStr = $dateObj->toDateString();
            $chartLabels[] = $dateObj->locale('id')->translatedFormat('D d');
            
            $stats = $agregasi7Hari->get($dateStr);
            if ($stats && $stats->total > 0) {
                $chartData[] = round(($stats->hadir / $stats->total) * 100);
            } else {
                $chartData[] = 0;
            }
        }

        return view('guru.dashboard', compact(
            'totalSiswa', 'totalKelas',
            'hadirHariIni', 'sakitHariIni', 'izinHariIni', 'alphaHariIni',
            'sudahDiabsen',
            'chartLabels', 'chartData'
        ) + ['periodeAktif' => PeriodeAkademik::aktif()]);
    }

    public function absensi(Request $request)
    {
        $kelas     = $this->getKelasGuru();
        $tanggal   = $request->tanggal ?? date('Y-m-d');
        $kelas_id  = $request->kelas_id;

        // Validasi: pastikan kelas yang diminta termasuk kelas yang diampu guru
        if ($kelas_id && !$kelas->contains('id', $kelas_id)) {
            $kelas_id = null;
        }

        $siswas = collect();
        $existingAbsensi = collect();
        $sudahDiisi = false;

        if ($kelas_id) {
            // Ambil siswa beserta data absensi untuk kelas dan tanggal yang dipilih
            $siswas = Siswa::where('kelas_id', $kelas_id)->with(['kelas', 'user'])->get();
            $siswaIds = $siswas->pluck('id');
            $existingAbsensi = Absensi::sumber(Absensi::SUMBER_MAPEL)->where('tanggal', $tanggal)
                ->whereIn('siswa_id', $siswaIds)
                ->pluck('status', 'siswa_id'); // [siswa_id => status]

            $sudahDiisi = $existingAbsensi->count() > 0;
        }

        return view('guru.absensi', compact('kelas', 'siswas', 'tanggal', 'kelas_id', 'existingAbsensi', 'sudahDiisi'));
    }

    public function storeAbsensi(Request $request)
    {
        $request->validate([
            'tanggal' => 'required|date',
            'absensi' => 'required|array',
            'absensi.*' => 'required|in:hadir,sakit,izin,alpha,dispen',
        ]);
        $this->assertSiswaAmpuan(array_keys($request->absensi));
        $hasil = $this->simpanPresensi(Absensi::SUMBER_MAPEL, $request->tanggal, $request->absensi);
        Audit::catat('simpan_presensi_mapel', 'absensis', null,
            "Presensi mapel {$request->tanggal}: {$hasil['tersimpan']} tersimpan, {$hasil['dilewati']} dilewati (milik guru lain)");

        $pesan = 'Absensi berhasil disimpan!';
        if ($hasil['dilewati'] > 0) {
            $pesan .= " {$hasil['dilewati']} siswa dilewati karena presensi tanggal itu sudah diisi guru lain dan tidak ditimpa.";
        }
        return back()->with('success', $pesan);
    }

    public function destroyAbsensiByDate(Request $request)
    {
        $request->validate([
            'tanggal_hapus' => 'required|date',
            'kelas_id_hapus' => 'required',
        ]);

        $tanggal = $request->tanggal_hapus;
        $kelas_id = $request->kelas_id_hapus;

        if ($kelas_id !== 'all') {
            $this->assertKelasAmpuan($kelas_id);
        }
        $query = Absensi::sumber(Absensi::SUMBER_MAPEL)->where('tanggal', $tanggal)
            ->when(Absensi::kolomSumberAda(), fn ($q) => $q->where(function ($w) {
                $w->where('guru_id', auth()->id())->orWhereNull('guru_id');
            }))
            ->whereHas('siswa', function ($q) use ($kelas_id) {
                // 'all' berarti semua kelas ampuan guru ini, bukan semua kelas sekolah.
                $q->whereIn('kelas_id', $kelas_id === 'all' ? $this->kelasIdsGuru() : [(int) $kelas_id]);
            });

        $count = $query->count();
        $query->delete();
        Audit::catat('hapus_presensi_mapel', 'absensis', null, "Menghapus $count presensi mapel tanggal $tanggal kelas $kelas_id");

        return back()->with('success', "Berhasil menghapus $count data kehadiran pada tanggal " . \Carbon\Carbon::parse($tanggal)->translatedFormat('d F Y') . "!");
    }


    public function nilai()
    {
        $kelas = $this->getKelasGuru();
        $kelas_id = request('kelas_id');
        $periode_id = $this->periodeFilter(request());
        [$rentangMulai, $rentangSelesai, $rentangLabel] = Laporan::rentang(request());
        $daftar_periode = PeriodeAkademik::orderByDesc('tahun_ajaran')->orderBy('semester')->get();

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

    public function storeNilai(Request $request)
    {
        // Audit butir 22: semua komponen nilai per siswa divalidasi
        // 0-100 di server, bukan hanya bobot persennya.
        $request->validate([
            'bab' => 'required|string',
            'nilai' => 'required|array',
            'nilai.*' => 'array',
            'nilai.*.harian' => 'nullable|numeric|min:0|max:100',
            'nilai.*.tugas' => 'nullable|numeric|min:0|max:100',
            'nilai.*.quiz' => 'nullable|numeric|min:0|max:100',
            'nilai.*.proyek' => 'nullable|numeric|min:0|max:100',
            'nilai.*.ulangan' => 'nullable|numeric|min:0|max:100',
            'p_harian' => 'nullable|numeric|min:0|max:100',
            'p_tugas' => 'nullable|numeric|min:0|max:100',
            'p_quiz' => 'nullable|numeric|min:0|max:100',
            'p_proyek' => 'nullable|numeric|min:0|max:100',
            'p_ulangan' => 'nullable|numeric|min:0|max:100',
        ]);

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

    public function updateNilai(Request $request, $id)
    {
        $request->validate([
            'bab' => 'required|string',
            'harian' => 'nullable|numeric|min:0|max:100',
            'tugas' => 'required|numeric|min:0|max:100',
            'quiz' => 'required|numeric|min:0|max:100',
            'proyek' => 'required|numeric|min:0|max:100',
            'ulangan' => 'nullable|numeric|min:0|max:100',
            'p_harian' => 'nullable|numeric|min:0|max:100',
            'p_tugas' => 'nullable|numeric|min:0|max:100',
            'p_quiz' => 'nullable|numeric|min:0|max:100',
            'p_proyek' => 'nullable|numeric|min:0|max:100',
            'p_ulangan' => 'nullable|numeric|min:0|max:100',
        ]);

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
        $daftar_periode = PeriodeAkademik::orderByDesc('tahun_ajaran')->orderBy('semester')->get();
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

    public function destroyNilaiByBab(Request $request)
    {
        $request->validate([
            'bab' => 'required|string',
        ]);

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

    public function rekapJurnal(Request $request)
    {
        $kelas = $this->getKelasGuru();
        $kelas_id = $request->kelas_id;
        $periode_id = $this->periodeFilter($request);
        [$rentangMulai, $rentangSelesai, $rentangLabel] = Laporan::rentang($request);
        $cetak = $request->boolean('cetak');
        $daftar_periode = PeriodeAkademik::orderByDesc('tahun_ajaran')->orderBy('semester')->get();

        if ($kelas_id && !$kelas->contains('id', $kelas_id)) {
            $kelas_id = null;
        }

        if ($kelas_id) {
            try {
                $query = JurnalMengajar::with('kelas')
                    ->where('kelas_id', $kelas_id)
                    ->when($periode_id, fn ($q) => $q->where('periode_id', $periode_id))
                    ->when($rentangMulai || $rentangSelesai, fn ($q) => Laporan::terapkanRentang($q, 'tanggal', $rentangMulai, $rentangSelesai))
                    ->orderBy('tanggal', $cetak ? 'asc' : 'desc')
                    ->orderBy('pertemuan', $cetak ? 'asc' : 'desc');

                // Cetak resmi memuat seluruh data terfilter, bukan satu halaman pagination.
                $jurnals = $cetak
                    ? new \Illuminate\Pagination\LengthAwarePaginator($query->get(), $query->count(), max(1, $query->count()))
                    : $query->paginate(20)->withQueryString();
            } catch (\Exception $e) {
                $jurnals = new \Illuminate\Pagination\LengthAwarePaginator([], 0, 20);
            }
        } else {
            $jurnals = new \Illuminate\Pagination\LengthAwarePaginator([], 0, 20);
        }
        $periodeLabel = Laporan::labelPeriode($periode_id);
        $kelasObj = $kelas_id ? $kelas->firstWhere('id', (int) $kelas_id) : null;

        return view('guru.rekap-jurnal', compact('kelas', 'kelas_id', 'kelasObj', 'jurnals', 'daftar_periode', 'periode_id', 'periodeLabel', 'rentangLabel', 'cetak'));
    }

    /**
     * Mengambil template jurnal mengajar dari pertemuan yang sama di kelas lain
     */
    public function getJurnalTemplate(Request $request)
    {
        $pertemuan = trim($request->pertemuan ?? '');
        $excludeKelasId = $request->exclude_kelas_id;

        if ($pertemuan === '') {
            // Ambil daftar riwayat template unik seluruh pertemuan yang pernah diisi
            $templates = JurnalMengajar::with('kelas')->whereIn('kelas_id', $this->kelasIdsGuru())
                ->select('pertemuan', 'materi', 'tujuan_pembelajaran', 'kegiatan', 'tindak_lanjut', 'kelas_id', 'tanggal')
                ->orderBy('tanggal', 'desc')
                ->limit(300)
                ->get()
                ->unique('pertemuan')
                ->values();

            return response()->json([
                'success' => true,
                'templates' => $templates
            ]);
        }

        // Cari data pertemuan spesifik terakhir dari kelas mana pun
        $query = JurnalMengajar::with('kelas')->whereIn('kelas_id', $this->kelasIdsGuru())->where('pertemuan', $pertemuan);
        
        if ($excludeKelasId) {
            $query->orderByRaw("CASE WHEN kelas_id != ? THEN 0 ELSE 1 END", [$excludeKelasId]);
        }
        
        $jurnal = $query->orderBy('tanggal', 'desc')->orderBy('id', 'desc')->first();

        if ($jurnal) {
            return response()->json([
                'found' => true,
                'kelas_asal' => $jurnal->kelas->nama_kelas ?? 'Kelas Lain',
                'tanggal_asal' => \Carbon\Carbon::parse($jurnal->tanggal)->translatedFormat('d M Y'),
                'materi' => $jurnal->materi ?? '',
                'tujuan_pembelajaran' => $jurnal->tujuan_pembelajaran ?? '',
                'kegiatan' => $jurnal->kegiatan ?? '',
                'tindak_lanjut' => $jurnal->tindak_lanjut ?? '',
            ]);
        }

        return response()->json(['found' => false]);
    }

    public function storeJurnal(Request $request)
    {
        $request->validate([
            'kelas_id' => 'required|exists:kelas,id',
            'tanggal' => 'required|date',
            'pertemuan' => 'required|string|max:50',
            'materi' => 'required|string|max:255',
            'tujuan_pembelajaran' => 'nullable|string',
            'kegiatan' => 'nullable|string',
            'catatan' => 'nullable|string',
            'tindak_lanjut' => 'nullable|string',
        ]);

        $this->assertKelasAmpuan($request->kelas_id);

        // Kepemilikan jurnal (audit butir 21): jurnal kelas+tanggal+
        // pertemuan yang sama milik guru lain tidak ditimpa diam-diam.
        if (Schema::hasColumn('jurnal_mengajars', 'guru_id')) {
            $jurnalLama = JurnalMengajar::where('kelas_id', $request->kelas_id)
                ->where('tanggal', $request->tanggal)
                ->where('pertemuan', $request->pertemuan)->first();
            if ($jurnalLama && $jurnalLama->guru_id
                && (int) $jurnalLama->guru_id !== (int) auth()->id()) {
                return back()->withInput()->withErrors([
                    'Jurnal kelas ini pada tanggal dan pertemuan tersebut sudah diisi guru lain dan tidak ditimpa. '
                    . 'Periksa nomor pertemuan Anda, atau hubungi guru tersebut bila memang harus diubah.',
                ]);
            }
        }

        try {
            $dataToSave = [
                'periode_id' => PeriodeAkademik::aktifId(),
                'materi' => $request->materi,
                'tujuan_pembelajaran' => $request->tujuan_pembelajaran,
                'kegiatan' => $request->kegiatan,
                'catatan' => $request->catatan,
                'tindak_lanjut' => $request->tindak_lanjut,
            ];

            if (Schema::hasColumn('jurnal_mengajars', 'guru_id')) {
                $dataToSave['guru_id'] = auth()->id();
            }

            JurnalMengajar::updateOrCreate(
                [
                    'kelas_id' => $request->kelas_id,
                    'tanggal' => $request->tanggal,
                    'pertemuan' => $request->pertemuan,
                ],
                $dataToSave
            );

            Audit::catat('simpan_jurnal', 'jurnal_mengajars', null,
                "Jurnal kelas {$request->kelas_id} tanggal {$request->tanggal} pertemuan {$request->pertemuan}");
            return back()->with('success', 'Jurnal mengajar berhasil disimpan!');
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('Gagal menyimpan jurnal', ['error' => $e->getMessage()]);
            return back()->withInput()->withErrors(['Jurnal gagal disimpan. Coba lagi; bila tetap gagal hubungi admin.']);
        }
    }

    public function destroyJurnal($id)
    {
        $jurnal = JurnalMengajar::findOrFail($id);
        $this->assertKelasAmpuan($jurnal->kelas_id);
        if ($jurnal->guru_id && (int) $jurnal->guru_id !== (int) auth()->id()) {
            abort(403, 'Jurnal ini milik guru lain.');
        }
        $jurnal->delete();
        Audit::catat('hapus_jurnal', 'jurnal_mengajars', $jurnal->id, 'Menghapus jurnal mengajar');

        return back()->with('success', 'Jurnal mengajar berhasil dihapus!');
    }

    public function exportRekapJurnal(Request $request)
    {
        Audit::catat('export_rekap_jurnal', null, null, 'Export oleh guru');
        $kelas_id = $request->kelas_id;
        if ($kelas_id) $this->assertKelasAmpuan($kelas_id);
        $periode_id = $this->periodeFilter($request);
        [$rentangMulai, $rentangSelesai, $rentangLabel] = Laporan::rentang($request);
        $periodeLabel = Laporan::labelPeriode($periode_id);
        $query = JurnalMengajar::with('kelas')
            ->whereIn('kelas_id', $this->kelasIdsGuru())
            ->when($periode_id, fn ($q) => $q->where('periode_id', $periode_id))
            ->when($rentangMulai || $rentangSelesai, fn ($q) => Laporan::terapkanRentang($q, 'tanggal', $rentangMulai, $rentangSelesai))
            ->orderBy('tanggal', 'asc')->orderBy('pertemuan', 'asc');

        $filename_part = 'semua_kelas';
        if ($kelas_id) {
            $query->where('kelas_id', $kelas_id);
            $kelas = Kelas::find($kelas_id);
            if ($kelas) $filename_part = str_replace(' ', '_', $kelas->nama_kelas);
        }

        $jurnals = $query->get();
        $filename = 'rekap_jurnal_mengajar_' . $filename_part . '_' . Laporan::slugPeriodeRentang($request, $periode_id) . '.csv';
        $guruNama = auth()->user()->name ?? '-';
        $columns = ['No', 'Tanggal', 'Kelas', 'Guru', 'Periode', 'Rentang', 'Pertemuan Ke', 'Materi / Topik', 'Tujuan Pembelajaran', 'Kegiatan Pembelajaran', 'Catatan / Kejadian', 'Tindak Lanjut'];

        $callback = function () use ($jurnals, $columns, $guruNama, $periodeLabel, $rentangLabel) {
            $file = fopen('php://output', 'w');
            fprintf($file, chr(0xEF) . chr(0xBB) . chr(0xBF));
            fputcsv($file, \App\Support\CsvAman::baris($columns), ';');
            foreach ($jurnals as $index => $j) {
                fputcsv($file, \App\Support\CsvAman::baris([
                    $index + 1,
                    \Carbon\Carbon::parse($j->tanggal)->translatedFormat('d F Y'),
                    $j->kelas->nama_kelas ?? '-',
                    $guruNama,
                    $periodeLabel,
                    $rentangLabel ?? '-',
                    'Ke-' . $j->pertemuan,
                    $j->materi ?: '-',
                    $j->tujuan_pembelajaran ?: '-',
                    $j->kegiatan ?: '-',
                    $j->catatan ?: '-',
                    $j->tindak_lanjut ?: '-',
                ]), ';');
            }
            fclose($file);
        };

        return response()->stream($callback, 200, Laporan::csvHeaders($filename));
    }

    /**
     * Hitung presensi per siswa dari hari yang benar-benar ada presensinya.
     * Satu hari dihitung sekali per status; hari tanpa presensi tidak
     * masuk total hadir (maupun total lain).
     */
    private function hitungPresensi($siswas, $periode_id): array
    {
        $detail = [];
        foreach ($siswas as $siswa) {
            $perStatus = ['hadir' => [], 'sakit' => [], 'izin' => [], 'dispen' => [], 'alpha' => []];
            $perTanggal = [];
            foreach ($siswa->absensis as $a) {
                if ($periode_id && (int) $a->periode_id !== (int) $periode_id) continue;
                $tgl = \Carbon\Carbon::parse($a->tanggal)->format('Y-m-d');
                if (isset($perStatus[$a->status])) $perStatus[$a->status][$tgl] = true;
                $perTanggal[$tgl] = $a->status;
            }
            $siswa->hadir_count = count($perStatus['hadir']);
            $siswa->sakit_count = count($perStatus['sakit']);
            $siswa->izin_count = count($perStatus['izin']);
            $siswa->dispen_count = count($perStatus['dispen']);
            $siswa->alpha_count = count($perStatus['alpha']);
            $fmt = fn ($set) => collect(array_keys($set))->sort()
                ->map(fn ($t) => \Carbon\Carbon::parse($t)->locale('id')->translatedFormat('l, d F Y'))->values()->all();
            $detail[$siswa->id] = [
                'nama' => $siswa->user->name ?? '-',
                'sakit' => $fmt($perStatus['sakit']),
                'izin' => $fmt($perStatus['izin']),
                'dispen' => $fmt($perStatus['dispen']),
                'alpha' => $fmt($perStatus['alpha']),
                'per_tanggal' => $perTanggal,
            ];
        }
        return $detail;
    }


    /** Wali aktif guru login; 403 bila admin belum mengaktifkan. */
    protected function waliAktifSaya(): WaliKelas
    {
        $wali = WaliKelas::aktifUntuk((int) auth()->id());
        if (!$wali) abort(403, 'Anda belum diaktifkan admin sebagai wali kelas.');
        return $wali;
    }

    /**
     * Siswa kelas wali + presensi wali, urut A-Z.
     * Laporan periode lampau (audit butir 34) memakai roster periode itu:
     * siswa yang punya presensi wali ber-snapshot kelas ini pada periode
     * tersebut tetap tampil walau sekarang sudah pindah/terarsip, dan
     * presensinya dibatasi snapshot kelas ini agar baris dari kelas
     * barunya tidak ikut terhitung.
     */
    protected function siswaKelasWali(WaliKelas $wali, ?int $periode_id, bool $rosterHistoris = false)
    {
        $historis = $rosterHistoris && $periode_id
            && (int) $periode_id !== (int) PeriodeAkademik::aktifId()
            && Absensi::kolomSumberAda();
        $query = Siswa::with(['user', 'kelas', 'absensis' => function ($q) use ($periode_id, $historis, $wali) {
                $q->sumber(Absensi::SUMBER_WALI);
                if ($periode_id) $q->where('periode_id', $periode_id);
                if ($historis) {
                    $q->where(function ($w) use ($wali) {
                        $w->where('kelas_id', $wali->kelas_id)->orWhereNull('kelas_id');
                    });
                }
                $q->orderBy('tanggal');
            }])
            ->join('users', 'users.id', '=', 'siswas.user_id')
            ->select('siswas.*')->orderByRaw('LOWER(users.name) ASC');
        if ($historis) {
            $query->withTrashed()->where(function ($q) use ($wali, $periode_id) {
                $q->where('siswas.kelas_id', $wali->kelas_id)
                    ->orWhereIn('siswas.id', Absensi::query()
                        ->select('siswa_id')
                        ->where('sumber', Absensi::SUMBER_WALI)
                        ->where('kelas_id', $wali->kelas_id)
                        ->where('periode_id', $periode_id));
            });
        } else {
            $query->where('siswas.kelas_id', $wali->kelas_id);
        }
        return $query->get();
    }

    /**
     * Menu Wali Kelas. Logika hari aktif belajar: hari yang ada input
     * presensi wali adalah hari aktif; hari tanpa input dianggap libur,
     * tidak ditampilkan di rekap dan tidak dihitung. Tidak ada kalender
     * hari libur dan tidak ada peringatan belum-input.
     */
    public function waliKelas(Request $request)
    {
        $wali = $this->waliAktifSaya();
        $periode_id = PeriodeAkademik::aktifId();
        $bulan = preg_match('/^\d{4}-\d{2}$/', (string) $request->bulan) ? $request->bulan : now()->format('Y-m');
        $awal = \Carbon\Carbon::createFromFormat('Y-m-d', $bulan . '-01');
        $siswas = $this->siswaKelasWali($wali, $periode_id);
        $detailPresensi = $this->hitungPresensi($siswas, $periode_id);

        // Hanya tanggal bulan terpilih yang ada input presensi wali.
        $tanggalAktif = collect($detailPresensi)
            ->flatMap(fn ($d) => array_keys($d['per_tanggal']))
            ->filter(fn ($tgl) => str_starts_with($tgl, $bulan))
            ->unique()->sort()->values();
        $perHari = [];
        foreach ($tanggalAktif as $tgl) {
            $d = \Carbon\Carbon::createFromFormat('Y-m-d', $tgl);
            $hitung = ['hadir' => 0, 'sakit' => 0, 'izin' => 0, 'dispen' => 0, 'alpha' => 0];
            $tidakHadir = [];
            foreach ($siswas as $s) {
                $st = $detailPresensi[$s->id]['per_tanggal'][$tgl] ?? null;
                if ($st && isset($hitung[$st])) {
                    $hitung[$st]++;
                    if ($st !== 'hadir') $tidakHadir[] = ['nama' => $s->user->name ?? '-', 'status' => $st];
                }
            }
            $perHari[] = ['tanggal' => $tgl, 'label' => $d->locale('id')->translatedFormat('l, d F Y'),
                'hitung' => $hitung, 'tidak_hadir' => $tidakHadir,
                'hari_ini' => $tgl === now()->format('Y-m-d')];
        }
        $hariIni = collect($perHari)->firstWhere('hari_ini', true);
        $bulanLabel = $awal->locale('id')->translatedFormat('F Y');
        $bulanPrev = $awal->copy()->subMonth()->format('Y-m');
        $bulanNext = $awal->copy()->addMonth()->format('Y-m');

        // Form input presensi harian: tanggal terpilih (default hari ini),
        // status tersimpan per siswa pada tanggal terpilih.
        $tanggalPresensi = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $request->tanggal)
            ? $request->tanggal : now()->format('Y-m-d');
        $tglObj = \Carbon\Carbon::createFromFormat('Y-m-d', $tanggalPresensi);
        $statusTersimpan = [];
        foreach ($siswas as $s) {
            $st = $detailPresensi[$s->id]['per_tanggal'][$tanggalPresensi] ?? null;
            if ($st) $statusTersimpan[$s->id] = $st;
        }
        $tanggalLabel = $tglObj->locale('id')->translatedFormat('l, d F Y');
        return view('guru.wali-kelas', compact('wali', 'siswas', 'detailPresensi', 'perHari', 'hariIni', 'bulan', 'bulanLabel', 'bulanPrev', 'bulanNext', 'tanggalPresensi', 'tanggalLabel', 'statusTersimpan'));
    }

    /**
     * Simpan presensi harian kelas wali. Hanya siswa kelas wali sendiri
     * (403 untuk guru bukan wali / siswa kelas lain). Upsert ke tabel
     * absensis sumber 'wali' terpisah dari presensi mapel, sehingga
     * langsung tampil di rekap wali, popup detail, dan export PDF.
     */
    public function storePresensiWaliKelas(Request $request)
    {
        $wali = $this->waliAktifSaya();
        $request->validate([
            'tanggal' => 'required|date',
            'absensi' => 'required|array',
            'absensi.*' => 'required|in:hadir,sakit,izin,alpha,dispen',
        ]);
        $siswaIdsKelas = Siswa::where('kelas_id', $wali->kelas_id)->pluck('id')->map(fn ($id) => (int) $id)->all();
        $diminta = array_map('intval', array_keys($request->absensi));
        if (array_diff($diminta, $siswaIdsKelas)) {
            abort(403, 'Presensi hanya untuk siswa kelas wali Anda.');
        }
        // Input sebagian tidak boleh menjadi hari aktif (audit butir 31):
        // seluruh siswa kelas wali harus terisi statusnya.
        if (array_diff($siswaIdsKelas, $diminta)) {
            return back()->withInput()->withErrors([
                'Presensi belum lengkap: ' . count(array_diff($siswaIdsKelas, $diminta))
                . ' siswa belum terisi statusnya. Lengkapi semua siswa lalu simpan lagi.',
            ]);
        }
        $upsertData = $request->absensi;
        $this->simpanPresensi(Absensi::SUMBER_WALI, $request->tanggal, $request->absensi, (int) $wali->kelas_id);
        Audit::catat('simpan_presensi_wali', 'absensis', null,
            "Presensi wali kelas {$wali->kelas_id} tanggal {$request->tanggal} (" . count($upsertData) . ' siswa)');
        $label = \Carbon\Carbon::parse($request->tanggal)->locale('id')->translatedFormat('l, d F Y');
        return redirect('/app/wali-kelas?tanggal=' . $request->tanggal . '&bulan=' . substr($request->tanggal, 0, 7))
            ->with('success', 'Presensi kelas ' . ($wali->kelas->nama_kelas ?? '') . ' tanggal ' . $label . ' berhasil disimpan (' . count($upsertData) . ' siswa).');
    }

    /** Hapus presensi wali satu tanggal milik kelas wali sendiri (butir 31). */
    public function destroyPresensiWaliKelas(Request $request)
    {
        $wali = $this->waliAktifSaya();
        $request->validate(['tanggal' => 'required|date']);
        $query = Absensi::sumber(Absensi::SUMBER_WALI)
            ->where('tanggal', $request->tanggal)
            ->whereHas('siswa', fn ($q) => $q->where('kelas_id', $wali->kelas_id));
        if (Absensi::kolomSumberAda()) {
            $query->where(function ($w) use ($wali) {
                $w->where('kelas_id', $wali->kelas_id)->orWhereNull('kelas_id');
            });
        }
        $count = $query->count();
        $query->delete();
        Audit::catat('hapus_presensi_wali', 'absensis', null,
            "Menghapus $count presensi wali kelas {$wali->kelas_id} tanggal {$request->tanggal}");
        $label = \Carbon\Carbon::parse($request->tanggal)->locale('id')->translatedFormat('l, d F Y');
        return redirect('/app/wali-kelas?tanggal=' . $request->tanggal . '&bulan=' . substr($request->tanggal, 0, 7))
            ->with('success', "Presensi wali tanggal $label dihapus ($count siswa). Tanggal itu tidak lagi dihitung hari aktif.");
    }

    /** Export PDF landscape berkop khusus kelas wali (format sama Rekap Presensi). */
    public function exportWaliKelas(Request $request)
    {
        Audit::catat('export_presensi_wali', null, null, 'Export oleh guru');
        $wali = $this->waliAktifSaya();
        $periode_id = PeriodeAkademik::aktifId();
        $siswas = $this->siswaKelasWali($wali, $periode_id);
        $detail = $this->hitungPresensi($siswas, $periode_id);
        // Hari aktif belajar = tanggal unik yang ada input presensi wali.
        $hariAktif = [];
        foreach ($detail as $d) foreach (array_keys($d['per_tanggal']) as $tgl) {
            $hariAktif[$tgl] = true;
        }
        $bulan = [];
        foreach (collect(array_keys($hariAktif))->sort() as $tgl) {
            $k = substr($tgl, 0, 7);
            $bulan[$k]['label'] = \Carbon\Carbon::parse($tgl)->locale('id')->translatedFormat('F Y');
            $bulan[$k]['tanggal'][] = $tgl;
        }
        $huruf = ['hadir' => 'H', 'sakit' => 'S', 'izin' => 'I', 'dispen' => 'D', 'alpha' => 'A'];
        $rows = [];
        foreach ($siswas as $i => $siswa) {
            $status = [];
            foreach ($detail[$siswa->id]['per_tanggal'] as $tgl => $st) $status[$tgl] = $huruf[$st] ?? '-';
            $rows[] = ['no' => $i + 1, 'nisn' => (string) $siswa->nisn, 'nama' => $siswa->user->name ?? '-',
                'status' => $status,
                'total' => ['H' => $siswa->hadir_count, 'S' => $siswa->sakit_count, 'I' => $siswa->izin_count, 'D' => $siswa->dispen_count, 'A' => $siswa->alpha_count]];
        }
        $namaKelas = $wali->kelas->nama_kelas ?? '-';
        $pdf = ExportPdfPresensi::buatPresensi('Rekap Presensi Kelas ' . $namaKelas, 'Periode: ' . Laporan::labelPeriode($periode_id) . ' | Guru: ' . auth()->user()->name, $rows, array_values($bulan), auth()->user()->name ?? '-', 'Wali Kelas');
        return response($pdf, 200, ['Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="wali_kelas_' . str_replace(' ', '_', $namaKelas) . '.pdf"']);
    }



    /**
     * Laporan Presensi khusus wali kelas (keputusan Wahyu 18 Des 2026):
     * rekap presensi sumber wali per siswa H/S/I/D/A untuk kelas wali
     * aktif saja. Hari tanpa input wali = libur, tidak tampil dan tidak
     * dihitung hari aktif belajar, tanpa peringatan belum-input.
     */
    public function laporanPresensiWali(Request $request)
    {
        $wali = $this->waliAktifSaya();
        $periode_id = $this->periodeFilter($request);
        $periodeLabel = Laporan::labelPeriode($periode_id);
        $daftar_periode = PeriodeAkademik::orderByDesc('tahun_ajaran')->orderBy('semester')->get();
        $nama_siswa = $request->nama_siswa;
        $siswas = $this->siswaKelasWali($wali, $periode_id, true);
        if ($nama_siswa) {
            $siswas = $siswas->filter(fn ($s) => stripos($s->user->name ?? '', $nama_siswa) !== false)->values();
        }
        $detailPresensi = $this->hitungPresensi($siswas, $periode_id);
        $totalHariAktif = collect($detailPresensi)
            ->flatMap(fn ($d) => array_keys($d['per_tanggal']))->unique()->count();
        $stats = [
            'total_siswa' => $siswas->count(),
            'total_hari_aktif' => $totalHariAktif,
            'total_hadir' => $siswas->sum('hadir_count'),
            'total_sakit' => $siswas->sum('sakit_count'),
            'total_izin' => $siswas->sum('izin_count'),
            'total_dispen' => $siswas->sum('dispen_count'),
            'total_alpha' => $siswas->sum('alpha_count'),
        ];
        return view('guru.laporan-presensi-wali', compact('wali', 'siswas', 'detailPresensi', 'stats', 'daftar_periode', 'periode_id', 'periodeLabel', 'nama_siswa'));
    }

    /** Export PDF Laporan Presensi wali, format sama export presensi. */
    public function exportLaporanPresensiWali(Request $request)
    {
        Audit::catat('export_laporan_presensi_wali', null, null, 'Export oleh wali kelas');
        $wali = $this->waliAktifSaya();
        $periode_id = $this->periodeFilter($request);
        $siswas = $this->siswaKelasWali($wali, $periode_id, true);
        $detail = $this->hitungPresensi($siswas, $periode_id);
        // Hari aktif belajar = tanggal unik yang ada input presensi wali.
        $hariAktif = [];
        foreach ($detail as $d) foreach (array_keys($d['per_tanggal']) as $tgl) {
            $hariAktif[$tgl] = true;
        }
        $bulan = [];
        foreach (collect(array_keys($hariAktif))->sort() as $tgl) {
            $k = substr($tgl, 0, 7);
            $bulan[$k]['label'] = \Carbon\Carbon::parse($tgl)->locale('id')->translatedFormat('F Y');
            $bulan[$k]['tanggal'][] = $tgl;
        }
        $huruf = ['hadir' => 'H', 'sakit' => 'S', 'izin' => 'I', 'dispen' => 'D', 'alpha' => 'A'];
        $rows = [];
        foreach ($siswas as $i => $siswa) {
            $status = [];
            foreach ($detail[$siswa->id]['per_tanggal'] as $tgl => $st) $status[$tgl] = $huruf[$st] ?? '-';
            $rows[] = ['no' => $i + 1, 'nisn' => (string) $siswa->nisn, 'nama' => $siswa->user->name ?? '-',
                'status' => $status,
                'total' => ['H' => $siswa->hadir_count, 'S' => $siswa->sakit_count, 'I' => $siswa->izin_count, 'D' => $siswa->dispen_count, 'A' => $siswa->alpha_count]];
        }
        $namaKelas = $wali->kelas->nama_kelas ?? '-';
        $pdf = ExportPdfPresensi::buatPresensi('Rekap Presensi Kelas ' . $namaKelas, 'Periode: ' . Laporan::labelPeriode($periode_id) . ' | Guru: ' . auth()->user()->name, $rows, array_values($bulan), auth()->user()->name ?? '-', 'Wali Kelas');
        return response($pdf, 200, ['Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="laporan_presensi_wali_' . str_replace(' ', '_', $namaKelas) . '.pdf"']);
    }

    /** Export CSV rekap Laporan Presensi wali per siswa. */
    public function exportCsvLaporanPresensiWali(Request $request)
    {
        Audit::catat('export_csv_laporan_presensi_wali', null, null, 'Export oleh wali kelas');
        $wali = $this->waliAktifSaya();
        $periode_id = $this->periodeFilter($request);
        $periodeLabel = Laporan::labelPeriode($periode_id);
        $siswas = $this->siswaKelasWali($wali, $periode_id, true);
        $detail = $this->hitungPresensi($siswas, $periode_id);
        $totalHariAktif = collect($detail)
            ->flatMap(fn ($d) => array_keys($d['per_tanggal']))->unique()->count();
        $namaKelas = $wali->kelas->nama_kelas ?? '-';
        $filename = 'laporan_presensi_wali_' . str_replace(' ', '_', $namaKelas) . '.csv';
        $columns = ['No', 'NISN', 'Nama Siswa', 'Kelas', 'Periode', 'Hadir (H)', 'Sakit (S)', 'Izin (I)', 'Dispen (D)', 'Alpha (A)', 'Total Hari Aktif'];
        $callback = function () use ($siswas, $columns, $periodeLabel, $namaKelas, $totalHariAktif) {
            $file = fopen('php://output', 'w');
            fprintf($file, chr(0xEF) . chr(0xBB) . chr(0xBF));
            fputcsv($file, \App\Support\CsvAman::baris($columns), ';');
            foreach ($siswas as $i => $siswa) {
                fputcsv($file, \App\Support\CsvAman::baris([
                    $i + 1, $siswa->nisn, $siswa->user->name ?? '-', $namaKelas, $periodeLabel,
                    $siswa->hadir_count, $siswa->sakit_count, $siswa->izin_count,
                    $siswa->dispen_count, $siswa->alpha_count, $totalHariAktif,
                ]), ';');
            }
            fclose($file);
        };
        return response()->stream($callback, 200, Laporan::csvHeaders($filename));
    }

    /**
     * Menu Anak Bermasalah: catatan MANUAL khusus wali kelas (keputusan
     * Wahyu 18 Des 2026), bukan deteksi otomatis. Wali menambah siswa
     * kelas walinya; isi masalah/catatan,
     * tanggal, tindak lanjut, status aktif/selesai. Daftar per kelas.
     */
    public function anakBermasalah(Request $request)
    {
        // Khusus wali kelas aktif (koreksi Wahyu 18 Des 2026 07:43 WIB):
        // guru mapel bukan wali tidak bisa melihat menu ini (403).
        $wali = $this->waliAktifSaya();
        $kelasIds = [(int) $wali->kelas_id];

        $tabelAda = Schema::hasTable('anak_bermasalahs');
        $catatan = collect();
        if ($tabelAda) {
            $catatan = AnakBermasalah::with(['siswa.user', 'kelas', 'guru'])
                ->whereIn('kelas_id', $kelasIds)
                ->orderByRaw("CASE WHEN status = 'aktif' THEN 0 ELSE 1 END")
                ->orderByDesc('tanggal')->orderByDesc('id')->get();
        }

        $siswaPerKelas = Siswa::with('user')->whereIn('kelas_id', $kelasIds)
            ->join('users', 'users.id', '=', 'siswas.user_id')
            ->select('siswas.*')->orderByRaw('LOWER(users.name) ASC')->get()
            ->groupBy('kelas_id');

        $grup = [[
            'kelas' => $wali->kelas,
            'peran' => 'Wali Kelas',
            'catatan' => $catatan->where('kelas_id', $wali->kelas_id)->values(),
            'siswas' => $siswaPerKelas->get($wali->kelas_id, collect()),
        ]];

        return view('guru.anak-bermasalah', compact('grup', 'tabelAda', 'wali'));
    }

    /** Khusus wali: siswa harus dari kelas wali guru login; 403 selain itu. */
    protected function assertSiswaKelasWali(Siswa $siswa): WaliKelas
    {
        $wali = $this->waliAktifSaya();
        if ((int) $wali->kelas_id !== (int) $siswa->kelas_id) {
            abort(403, 'Anak Bermasalah khusus wali kelas untuk siswa kelas walinya.');
        }
        return $wali;
    }

    public function storeAnakBermasalah(Request $request)
    {
        if (!Schema::hasTable('anak_bermasalahs')) {
            return back()->withErrors(['anak' => 'Database belum diperbarui. Admin perlu menekan Jalankan Pembaruan Database di Pengaturan terlebih dahulu.']);
        }
        $data = $request->validate([
            'siswa_id' => 'required|integer',
            'tanggal' => 'required|date',
            'masalah' => 'required|string|max:2000',
            'tindak_lanjut' => 'nullable|string|max:2000',
            'status' => 'required|in:aktif,selesai',
        ]);
        $siswa = Siswa::findOrFail($data['siswa_id']);
        $this->assertSiswaKelasWali($siswa);
        $peran = 'wali';
        $catatanBaru = AnakBermasalah::create($data + [
            'kelas_id' => $siswa->kelas_id,
            'guru_id' => auth()->id(),
            'peran' => $peran,
            'periode_id' => PeriodeAkademik::aktifId(),
        ]);
        Audit::catat('tambah_anak_bermasalah', 'anak_bermasalahs', $catatanBaru->id, 'Menambah catatan anak bermasalah');
        return redirect('/app/anak-bermasalah')->with('success', 'Catatan anak bermasalah berhasil ditambahkan.');
    }

    /** Hanya wali kelas siswa yang boleh mengubah/menghapus catatan. */
    protected function assertBolehUbahCatatan(AnakBermasalah $catatan): void
    {
        $wali = $this->waliAktifSaya();
        if ((int) $wali->kelas_id === (int) $catatan->kelas_id) return;
        abort(403, 'Anak Bermasalah khusus wali kelas siswa tersebut.');
    }

    public function updateAnakBermasalah(Request $request, $id)
    {
        $catatan = AnakBermasalah::findOrFail($id);
        $this->assertBolehUbahCatatan($catatan);
        $data = $request->validate([
            'tanggal' => 'required|date',
            'masalah' => 'required|string|max:2000',
            'tindak_lanjut' => 'nullable|string|max:2000',
            'status' => 'required|in:aktif,selesai',
        ]);
        $catatan->update($data);
        Audit::catat('ubah_anak_bermasalah', 'anak_bermasalahs', $catatan->id, 'Mengubah catatan anak bermasalah');
        return redirect('/app/anak-bermasalah')->with('success', 'Catatan anak bermasalah berhasil diubah.');
    }

    public function destroyAnakBermasalah($id)
    {
        $catatan = AnakBermasalah::findOrFail($id);
        $this->assertBolehUbahCatatan($catatan);
        $catatan->delete();
        Audit::catat('hapus_anak_bermasalah', 'anak_bermasalahs', $catatan->id, 'Menghapus catatan anak bermasalah');
        return redirect('/app/anak-bermasalah')->with('success', 'Catatan anak bermasalah berhasil dihapus.');
    }

    public function rekapAbsensi(Request $request)
    {
        $kelas = $this->getKelasGuru();
        $kelas_id = $request->kelas_id;
        $nama_siswa = $request->nama_siswa;
        $periode_id = $this->periodeFilter($request);
        $cetak = $request->boolean('cetak');
        $periodeLabel = Laporan::labelPeriode($periode_id);
        $daftar_periode = PeriodeAkademik::orderByDesc('tahun_ajaran')->orderBy('semester')->get();

        if ($kelas_id && !$kelas->contains('id', $kelas_id)) {
            $kelas_id = null;
        }
        $kelasObj = $kelas_id ? $kelas->firstWhere('id', (int) $kelas_id) : null;

        if (!$kelas_id && !$nama_siswa) {
            $siswas = new \Illuminate\Pagination\LengthAwarePaginator([], 0, 35);
            $stats = null;
            $detailPresensi = [];
            return view('guru.rekap-absensi', compact('kelas', 'kelas_id', 'kelasObj', 'nama_siswa', 'siswas', 'stats', 'daftar_periode', 'periode_id', 'periodeLabel', 'cetak', 'detailPresensi'));
        }

        $query = Siswa::with(['user', 'kelas', 'absensis' => function ($q) use ($periode_id) {
                $q->sumber(Absensi::SUMBER_MAPEL);
                if ($periode_id) $q->where('periode_id', $periode_id);
                $q->orderBy('tanggal');
            }])
            ->whereIn('kelas_id', $this->kelasIdsGuru())
            ->join('users', 'users.id', '=', 'siswas.user_id')
            ->select('siswas.*')
            ->orderByRaw('LOWER(users.name) ASC');

        if ($kelas_id) {
            $query->where('siswas.kelas_id', $kelas_id);
        }
        if ($nama_siswa) {
            $query->where('users.name', 'like', '%' . $nama_siswa . '%');
        }

        $allSiswas = $query->get();
        $detailPresensi = $this->hitungPresensi($allSiswas, $periode_id);

        $totalHadir = $allSiswas->sum('hadir_count');
        $totalSakit = $allSiswas->sum('sakit_count');
        $totalIzin = $allSiswas->sum('izin_count');
        $totalDispen = $allSiswas->sum('dispen_count');
        $totalAlpha = $allSiswas->sum('alpha_count');
        $grandTotal = $totalHadir + $totalSakit + $totalIzin + $totalDispen + $totalAlpha;
        $avgKehadiran = $grandTotal > 0 ? round(($totalHadir / $grandTotal) * 100, 1) : 0;

        // Total Hadir hanya menampilkan total hari yang ada presensinya
        // (tanggal unik), bukan jumlah siswa yang hadir di semua hari.
        $totalHariPresensi = collect($detailPresensi)
            ->flatMap(fn ($d) => array_keys($d['per_tanggal']))
            ->unique()
            ->count();

        $stats = [
            'total_siswa' => $allSiswas->count(),
            'total_hadir' => $totalHariPresensi,
            'total_sakit' => $totalSakit,
            'total_izin' => $totalIzin,
            'total_dispen' => $totalDispen,
            'total_alpha' => $totalAlpha,
            'avg_kehadiran' => $avgKehadiran,
        ];

        $page = max(1, (int) $request->input('page', 1));
        $siswas = $cetak
            ? new \Illuminate\Pagination\LengthAwarePaginator($allSiswas, $allSiswas->count(), max(1, $allSiswas->count()), 1, ['path' => $request->url(), 'query' => $request->query()])
            : new \Illuminate\Pagination\LengthAwarePaginator($allSiswas->forPage($page, 35)->values(), $allSiswas->count(), 35, $page, ['path' => $request->url(), 'query' => $request->query()]);

        return view('guru.rekap-absensi', compact('kelas', 'kelas_id', 'kelasObj', 'nama_siswa', 'siswas', 'stats', 'daftar_periode', 'periode_id', 'periodeLabel', 'cetak', 'detailPresensi'));
    }

    public function exportRekapAbsensi(Request $request)
    {
        Audit::catat('export_rekap_presensi', null, null, 'Export oleh guru');
        $kelas_id = $request->kelas_id;
        if ($kelas_id) $this->assertKelasAmpuan($kelas_id);
        $nama_siswa = $request->nama_siswa;
        $periode_id = $this->periodeFilter($request);
        $periodeLabel = Laporan::labelPeriode($periode_id);

        $query = Siswa::with(['user', 'kelas', 'absensis' => function ($q) use ($periode_id) {
                $q->sumber(Absensi::SUMBER_MAPEL);
                if ($periode_id) $q->where('periode_id', $periode_id);
                $q->orderBy('tanggal');
            }])
            ->whereIn('kelas_id', $this->kelasIdsGuru())
            ->join('users', 'users.id', '=', 'siswas.user_id')
            ->select('siswas.*')
            ->orderBy('siswas.kelas_id')->orderByRaw('LOWER(users.name) ASC');

        $namaKelas = 'Semua Kelas Ampuan';
        if ($kelas_id) {
            $query->where('siswas.kelas_id', $kelas_id);
            $kelas = Kelas::find($kelas_id);
            if ($kelas) $namaKelas = $kelas->nama_kelas;
        }
        if ($nama_siswa) {
            $query->where('users.name', 'like', '%' . $nama_siswa . '%');
        }

        $siswas = $query->get();
        $detail = $this->hitungPresensi($siswas, $periode_id);

        // Hari aktif = tanggal yang benar-benar ada presensinya, per bulan.
        $hariAktif = [];
        foreach ($detail as $d) {
            foreach (array_keys($d['per_tanggal']) as $tgl) $hariAktif[$tgl] = true;
        }
        $bulan = [];
        foreach (collect(array_keys($hariAktif))->sort() as $tgl) {
            $kunci = substr($tgl, 0, 7);
            $bulan[$kunci]['label'] = \Carbon\Carbon::parse($tgl)->locale('id')->translatedFormat('F Y');
            $bulan[$kunci]['tanggal'][] = $tgl;
        }

        $huruf = ['hadir' => 'H', 'sakit' => 'S', 'izin' => 'I', 'dispen' => 'D', 'alpha' => 'A'];
        $rows = [];
        foreach ($siswas as $i => $siswa) {
            $status = [];
            foreach ($detail[$siswa->id]['per_tanggal'] as $tgl => $st) {
                $status[$tgl] = $huruf[$st] ?? '-';
            }
            $rows[] = [
                'no' => $i + 1,
                'nisn' => (string) $siswa->nisn,
                'nama' => $siswa->user->name ?? '-',
                'status' => $status,
                'total' => ['H' => $siswa->hadir_count, 'S' => $siswa->sakit_count, 'I' => $siswa->izin_count, 'D' => $siswa->dispen_count, 'A' => $siswa->alpha_count],
            ];
        }

        $pdf = ExportPdfPresensi::buatPresensi(
            'Rekap Presensi Kelas ' . $namaKelas,
            'Periode: ' . $periodeLabel . ' | Guru: ' . auth()->user()->name,
            $rows,
            array_values($bulan),
            auth()->user()->name ?? '-',
            'Guru Mata Pelajaran'
        );
        $filename = 'rekap_presensi_' . str_replace(' ', '_', $namaKelas) . '.pdf';

        return response($pdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ]);
    }

    public function rekapAbsensiSiswa(Request $request, $id)
    {
        $periode_id = $this->periodeFilter($request);
        $siswa = Siswa::with(['user', 'kelas', 'absensis' => function ($q) use ($periode_id) {
            $q->sumber(Absensi::SUMBER_MAPEL);
            if ($periode_id) $q->where('periode_id', $periode_id);
            $q->orderBy('tanggal', 'desc');
        }])->findOrFail($id);
        $this->assertKelasAmpuan($siswa->kelas_id);
        $daftar_periode = PeriodeAkademik::orderByDesc('tahun_ajaran')->orderBy('semester')->get();
        $periodeLabel = Laporan::labelPeriode($periode_id);
        $rentangLabel = null;
        $cetak = $request->boolean('cetak');

        return view('guru.rekap-absensi-detail', compact('siswa', 'daftar_periode', 'periode_id', 'periodeLabel', 'rentangLabel', 'cetak'));
    }

    public function exportRekapAbsensiSiswa(Request $request, $id)
    {
        Audit::catat('export_detail_presensi', null, null, 'Export oleh guru');
        $periode_id = $this->periodeFilter($request);
        $periodeLabel = Laporan::labelPeriode($periode_id);
        $rentangLabel = null;
        $siswa = Siswa::with(['user', 'kelas', 'absensis' => function ($q) use ($periode_id) {
            $q->sumber(Absensi::SUMBER_MAPEL);
            if ($periode_id) $q->where('periode_id', $periode_id);
            $q->orderBy('tanggal', 'asc');
        }])->findOrFail($id);
        $this->assertKelasAmpuan($siswa->kelas_id);

        $filename = 'rekap_detail_presensi_' . str_replace(' ', '_', $siswa->user->name ?? $siswa->nisn) . '.csv';
        $columns = ['No', 'NISN', 'Nama Lengkap', 'Kelas', 'Periode', 'Tanggal', 'Hari', 'Status Kehadiran'];

        $callback = function () use ($siswa, $columns, $periodeLabel) {
            $file = fopen('php://output', 'w');
            fprintf($file, chr(0xEF) . chr(0xBB) . chr(0xBF));
            fputcsv($file, \App\Support\CsvAman::baris($columns), ';');
            foreach ($siswa->absensis as $index => $absensi) {
                $tgl = \Carbon\Carbon::parse($absensi->tanggal);
                fputcsv($file, \App\Support\CsvAman::baris([
                    $index + 1, $siswa->nisn, $siswa->user->name ?? '-', $siswa->kelas->nama_kelas ?? '-',
                    $periodeLabel,
                    $tgl->translatedFormat('d F Y'), $tgl->translatedFormat('l'), ucfirst($absensi->status),
                ]), ';');
            }
            fclose($file);
        };

        return response()->stream($callback, 200, Laporan::csvHeaders($filename));
    }

    // ==========================================
    // TUGAS KELAS (ROMBEL)
    // ==========================================
    public function tugasKelas(Request $request)
    {
        $kelas = $this->getKelasGuru();

        $query = Tugas::where('guru_id', auth()->id())
            ->where('tipe_target', 'kelas')
            ->with(['kelases', 'kelas']);

        if ($request->filled('kelas_id')) {
            $selectedKelas = $request->kelas_id;
            $query->where(function($q) use ($selectedKelas) {
                $q->whereHas('kelases', function($qk) use ($selectedKelas) {
                    $qk->where('kelas.id', $selectedKelas);
                })->orWhere('kelas_id', $selectedKelas);
            });
        }

        $tugasList = $query->latest()->paginate(15)->withQueryString();

        return view('guru.tugas-kelas', compact('tugasList', 'kelas'));
    }

    public function storeTugasKelas(Request $request)
    {
        $request->validate([
            'judul' => 'required|string|max:255',
            'kelas_ids' => 'required|array|min:1',
            'kelas_ids.*' => 'exists:kelas,id',
            'deadline' => 'nullable|date',
            'deskripsi' => 'nullable|string',
            'link' => 'nullable|url',
            'file_tugas' => 'nullable|file|mimes:pdf,doc,docx,ppt,pptx,xls,xlsx,zip,rar,jpg,jpeg,png|max:4096',
        ], [
            'file_tugas.max' => 'Ukuran berkas tugas maksimal 4 MB. Untuk file berukuran lebih besar, silakan gunakan kolom tautan Google Drive / link eksternal.',
            'file_tugas.mimes' => 'Format berkas harus berupa PDF, Word, Excel, PPT, Zip, RAR, atau Gambar.',
        ]);

        foreach ($request->kelas_ids as $kid) $this->assertKelasAmpuan($kid);

        $data = [
            'guru_id' => auth()->id(),
            'judul' => $request->judul,
            'deskripsi' => $request->deskripsi,
            'tipe_target' => 'kelas',
            'kelas_id' => $request->kelas_ids[0] ?? null,
            'deadline' => $request->deadline,
            'link' => $request->link,
        ];

        if (Schema::hasColumn('tugas', 'periode_id')) {
            $data['periode_id'] = PeriodeAkademik::aktifId();
        }
        if ($request->hasFile('file_tugas')) {
            $data['file_tugas'] = \App\Services\FileStorageService::upload($request->file('file_tugas'), 'tugas');
        }

        $tugas = Tugas::create($data);
        $tugas->kelases()->sync($request->kelas_ids);

        Audit::catat('tambah_tugas_kelas', 'tugas', $tugas->id, 'Menerbitkan tugas kelas');
        return back()->with('success', 'Tugas kelas berhasil diterbitkan untuk rombel yang dipilih!');
    }

    // ==========================================
    // TUGAS INDIVIDU (SISWA)
    // ==========================================
    public function tugasIndividu(Request $request)
    {
        $kelas = $this->getKelasGuru();
        $kelasIds = $kelas->pluck('id');

        $siswas = Siswa::whereIn('kelas_id', $kelasIds)
            ->with(['user', 'kelas'])
            ->get()
            ->sortBy(['kelas.nama_kelas', 'user.name'])
            ->values();

        $query = Tugas::where('guru_id', auth()->id())
            ->where('tipe_target', 'individu')
            ->with(['siswas.user', 'siswas.kelas', 'siswa.user', 'siswa.kelas']);

        if ($request->filled('kelas_id')) {
            $selectedKelas = $request->kelas_id;
            $query->where(function($q) use ($selectedKelas) {
                $q->whereHas('siswas', function($qs) use ($selectedKelas) {
                    $qs->where('kelas_id', $selectedKelas);
                })->orWhere('kelas_id', $selectedKelas);
            });
        }

        $tugasList = $query->latest()->paginate(15)->withQueryString();

        return view('guru.tugas-individu', compact('tugasList', 'kelas', 'siswas'));
    }

    public function storeTugasIndividu(Request $request)
    {
        $request->validate([
            'judul' => 'required|string|max:255',
            'siswa_ids' => 'required|array|min:1',
            'siswa_ids.*' => 'exists:siswas,id',
            'deadline' => 'nullable|date',
            'deskripsi' => 'nullable|string',
            'link' => 'nullable|url',
            'file_tugas' => 'nullable|file|mimes:pdf,doc,docx,ppt,pptx,xls,xlsx,zip,rar,jpg,jpeg,png|max:4096',
        ], [
            'file_tugas.max' => 'Ukuran berkas tugas maksimal 4 MB. Untuk file berukuran lebih besar, silakan gunakan kolom tautan Google Drive / link eksternal.',
            'file_tugas.mimes' => 'Format berkas harus berupa PDF, Word, Excel, PPT, Zip, RAR, atau Gambar.',
        ]);

        $this->assertSiswaAmpuan($request->siswa_ids);
        $firstSiswa = Siswa::find($request->siswa_ids[0]);

        $data = [
            'guru_id' => auth()->id(),
            'judul' => $request->judul,
            'deskripsi' => $request->deskripsi,
            'tipe_target' => 'individu',
            'kelas_id' => $firstSiswa ? $firstSiswa->kelas_id : null,
            'siswa_id' => $request->siswa_ids[0] ?? null,
            'deadline' => $request->deadline,
            'link' => $request->link,
        ];

        if (Schema::hasColumn('tugas', 'periode_id')) {
            $data['periode_id'] = PeriodeAkademik::aktifId();
        }
        if ($request->hasFile('file_tugas')) {
            $data['file_tugas'] = \App\Services\FileStorageService::upload($request->file('file_tugas'), 'tugas');
        }

        $tugas = Tugas::create($data);
        $tugas->siswas()->sync($request->siswa_ids);

        Audit::catat('tambah_tugas_individu', 'tugas', $tugas->id, 'Menerbitkan tugas individu');
        return back()->with('success', 'Tugas individu berhasil dibagikan ke siswa terpilih!');
    }

    public function destroyTugas($id)
    {
        $tugas = Tugas::where('id', $id)->where('guru_id', auth()->id())->firstOrFail();

        if ($tugas->file_tugas) {
            \App\Services\FileStorageService::delete($tugas->file_tugas, 'tugas');
        }

        $tugas->delete();
        Audit::catat('hapus_tugas', 'tugas', $id, 'Menghapus tugas');

        return back()->with('success', 'Tugas berhasil dihapus!');
    }
}
