<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\KelasAmpuan;
use App\Http\Controllers\Concerns\PresensiBersama;
use App\Models\Absensi;
use App\Models\AnakBermasalah;
use App\Models\PeriodeAkademik;
use App\Models\Siswa;
use App\Models\WaliKelas;
use App\Support\Audit;
use App\Support\CsvAman;
use App\Support\ExportExcelPresensi;
use App\Support\ExportPdfPresensi;
use App\Support\Laporan;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

/**
 * Wali kelas: presensi wali, laporan, anak bermasalah. Diekstrak dari
 * GuruController (anti-slop tahap 7) tanpa mengubah perilaku, route,
 * maupun nama route.
 */
class WaliKelasController extends Controller
{
    use KelasAmpuan, PresensiBersama;

    /** Wali aktif guru login; 403 bila admin belum mengaktifkan. */
    protected function waliAktifSaya(): WaliKelas
    {
        $wali = WaliKelas::aktifUntuk((int) auth()->id());
        if (! $wali) {
            abort(403, 'Anda belum diaktifkan admin sebagai wali kelas.');
        }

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
            if ($periode_id) {
                $q->where('periode_id', $periode_id);
            }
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
        $awal = Carbon::createFromFormat('Y-m-d', $bulan.'-01');
        $siswas = $this->siswaKelasWali($wali, $periode_id);
        $detailPresensi = $this->hitungPresensi($siswas, $periode_id);

        // Hanya tanggal bulan terpilih yang ada input presensi wali.
        $tanggalAktif = collect($detailPresensi)
            ->flatMap(fn ($d) => array_keys($d['per_tanggal']))
            ->filter(fn ($tgl) => str_starts_with($tgl, $bulan))
            ->unique()->sort()->values();
        $perHari = [];
        foreach ($tanggalAktif as $tgl) {
            $d = Carbon::createFromFormat('Y-m-d', $tgl);
            $hitung = ['hadir' => 0, 'sakit' => 0, 'izin' => 0, 'dispen' => 0, 'alpha' => 0];
            $tidakHadir = [];
            foreach ($siswas as $s) {
                $st = $detailPresensi[$s->id]['per_tanggal'][$tgl] ?? null;
                if ($st && isset($hitung[$st])) {
                    $hitung[$st]++;
                    if ($st !== 'hadir') {
                        $tidakHadir[] = ['nama' => $s->user->name ?? '-', 'status' => $st];
                    }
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
        $tglObj = Carbon::createFromFormat('Y-m-d', $tanggalPresensi);
        $statusTersimpan = [];
        foreach ($siswas as $s) {
            $st = $detailPresensi[$s->id]['per_tanggal'][$tanggalPresensi] ?? null;
            if ($st) {
                $statusTersimpan[$s->id] = $st;
            }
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
                'Presensi belum lengkap: '.count(array_diff($siswaIdsKelas, $diminta))
                .' siswa belum terisi statusnya. Lengkapi semua siswa lalu simpan lagi.',
            ]);
        }
        $upsertData = $request->absensi;
        $this->simpanPresensi(Absensi::SUMBER_WALI, $request->tanggal, $request->absensi, (int) $wali->kelas_id);
        Audit::catat('simpan_presensi_wali', 'absensis', null,
            "Presensi wali kelas {$wali->kelas_id} tanggal {$request->tanggal} (".count($upsertData).' siswa)');
        $label = Carbon::parse($request->tanggal)->locale('id')->translatedFormat('l, d F Y');

        return redirect('/app/wali-kelas?tanggal='.$request->tanggal.'&bulan='.substr($request->tanggal, 0, 7))
            ->with('success', 'Presensi kelas '.($wali->kelas->nama_kelas ?? '').' tanggal '.$label.' berhasil disimpan ('.count($upsertData).' siswa).');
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
        $label = Carbon::parse($request->tanggal)->locale('id')->translatedFormat('l, d F Y');

        return redirect('/app/wali-kelas?tanggal='.$request->tanggal.'&bulan='.substr($request->tanggal, 0, 7))
            ->with('success', "Presensi wali tanggal $label dihapus ($count siswa). Tanggal itu tidak lagi dihitung hari aktif.");
    }

    /** Export PDF wali: satu lembar per bulan, lembar terakhir rekapan tiap bulan + tanda tangan wali. */
    public function exportWaliKelas(Request $request)
    {
        Audit::catat('export_presensi_wali', null, null, 'Export oleh guru');
        $wali = $this->waliAktifSaya();
        $periode_id = PeriodeAkademik::aktifId();
        $siswas = $this->siswaKelasWali($wali, $periode_id);
        $detail = $this->hitungPresensi($siswas, $periode_id);
        // Hari aktif belajar = tanggal unik yang ada input presensi wali.
        $hariAktif = [];
        foreach ($detail as $d) {
            foreach (array_keys($d['per_tanggal']) as $tgl) {
                $hariAktif[$tgl] = true;
            }
        }
        $bulan = [];
        foreach (collect(array_keys($hariAktif))->sort() as $tgl) {
            $k = substr($tgl, 0, 7);
            $bulan[$k]['label'] = Carbon::parse($tgl)->locale('id')->translatedFormat('F Y');
            $bulan[$k]['tanggal'][] = $tgl;
        }
        $huruf = ['hadir' => 'H', 'sakit' => 'S', 'izin' => 'I', 'dispen' => 'D', 'alpha' => 'A'];
        $rows = [];
        foreach ($siswas as $i => $siswa) {
            $status = [];
            foreach ($detail[$siswa->id]['per_tanggal'] as $tgl => $st) {
                $status[$tgl] = $huruf[$st] ?? '-';
            }
            $rows[] = ['no' => $i + 1, 'nisn' => (string) $siswa->nisn, 'nama' => $siswa->user->name ?? '-',
                'status' => $status,
                'total' => ['H' => $siswa->hadir_count, 'S' => $siswa->sakit_count, 'I' => $siswa->izin_count, 'D' => $siswa->dispen_count, 'A' => $siswa->alpha_count]];
        }
        $namaKelas = $wali->kelas->nama_kelas ?? '-';
        // Unduh Excel (format=excel) formatnya sama dengan Unduh PDF wali.
        if ($request->input('format') === 'excel') {
            $excel = ExportExcelPresensi::buatPresensiWaliBulanan('Rekap Presensi Kelas '.$namaKelas, $rows, array_values($bulan), auth()->user()->name ?? '-');

            return response($excel, 200, [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'Content-Disposition' => 'attachment; filename="wali_kelas_'.str_replace(' ', '_', $namaKelas).'.xlsx"',
            ]);
        }
        $pdf = ExportPdfPresensi::buatPresensiWaliBulanan('Rekap Presensi Kelas '.$namaKelas, $rows, array_values($bulan), auth()->user()->name ?? '-');

        return response($pdf, 200, ['Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="wali_kelas_'.str_replace(' ', '_', $namaKelas).'.pdf"']);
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

    /** Export PDF Laporan Presensi wali: satu lembar per bulan, rekapan tiap bulan, tanda tangan wali. */
    public function exportLaporanPresensiWali(Request $request)
    {
        Audit::catat('export_laporan_presensi_wali', null, null, 'Export oleh wali kelas');
        $wali = $this->waliAktifSaya();
        $periode_id = $this->periodeFilter($request);
        $siswas = $this->siswaKelasWali($wali, $periode_id, true);
        $detail = $this->hitungPresensi($siswas, $periode_id);
        // Hari aktif belajar = tanggal unik yang ada input presensi wali.
        $hariAktif = [];
        foreach ($detail as $d) {
            foreach (array_keys($d['per_tanggal']) as $tgl) {
                $hariAktif[$tgl] = true;
            }
        }
        $bulan = [];
        foreach (collect(array_keys($hariAktif))->sort() as $tgl) {
            $k = substr($tgl, 0, 7);
            $bulan[$k]['label'] = Carbon::parse($tgl)->locale('id')->translatedFormat('F Y');
            $bulan[$k]['tanggal'][] = $tgl;
        }
        $huruf = ['hadir' => 'H', 'sakit' => 'S', 'izin' => 'I', 'dispen' => 'D', 'alpha' => 'A'];
        $rows = [];
        foreach ($siswas as $i => $siswa) {
            $status = [];
            foreach ($detail[$siswa->id]['per_tanggal'] as $tgl => $st) {
                $status[$tgl] = $huruf[$st] ?? '-';
            }
            $rows[] = ['no' => $i + 1, 'nisn' => (string) $siswa->nisn, 'nama' => $siswa->user->name ?? '-',
                'status' => $status,
                'total' => ['H' => $siswa->hadir_count, 'S' => $siswa->sakit_count, 'I' => $siswa->izin_count, 'D' => $siswa->dispen_count, 'A' => $siswa->alpha_count]];
        }
        $namaKelas = $wali->kelas->nama_kelas ?? '-';
        // Unduh Excel (format=excel) formatnya sama dengan Unduh PDF wali.
        if ($request->input('format') === 'excel') {
            $excel = ExportExcelPresensi::buatPresensiWaliBulanan('Rekap Presensi Kelas '.$namaKelas, $rows, array_values($bulan), auth()->user()->name ?? '-');

            return response($excel, 200, [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'Content-Disposition' => 'attachment; filename="laporan_presensi_wali_'.str_replace(' ', '_', $namaKelas).'.xlsx"',
            ]);
        }
        $pdf = ExportPdfPresensi::buatPresensiWaliBulanan('Rekap Presensi Kelas '.$namaKelas, $rows, array_values($bulan), auth()->user()->name ?? '-');

        return response($pdf, 200, ['Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="laporan_presensi_wali_'.str_replace(' ', '_', $namaKelas).'.pdf"']);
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
        $filename = 'laporan_presensi_wali_'.str_replace(' ', '_', $namaKelas).'.csv';
        $columns = ['No', 'NISN', 'Nama Siswa', 'Kelas', 'Periode', 'Hadir (H)', 'Sakit (S)', 'Izin (I)', 'Dispen (D)', 'Alpa (A)', 'Total Hari Aktif'];
        $callback = function () use ($siswas, $columns, $periodeLabel, $namaKelas, $totalHariAktif) {
            $file = fopen('php://output', 'w');
            fprintf($file, chr(0xEF).chr(0xBB).chr(0xBF));
            fputcsv($file, CsvAman::baris($columns), ';');
            foreach ($siswas as $i => $siswa) {
                fputcsv($file, CsvAman::baris([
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
        if (! Schema::hasTable('anak_bermasalahs')) {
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
        if ((int) $wali->kelas_id === (int) $catatan->kelas_id) {
            return;
        }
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
}
