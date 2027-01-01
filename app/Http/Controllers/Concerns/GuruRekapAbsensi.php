<?php

namespace App\Http\Controllers\Concerns;

use App\Models\Absensi;
use App\Models\Kelas;
use App\Models\PeriodeAkademik;
use App\Models\Siswa;
use App\Support\Audit;
use App\Support\CsvAman;
use App\Support\ExportExcelPresensi;
use App\Support\ExportPdfPresensi;
use App\Support\Laporan;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;

trait GuruRekapAbsensi
{
    public function rekapAbsensi(Request $request)
    {
        $kelas = $this->getKelasGuru();
        $kelas_id = $request->kelas_id;
        $nama_siswa = $request->nama_siswa;
        $periode_id = $this->periodeFilter($request);
        $cetak = $request->boolean('cetak');
        $periodeLabel = Laporan::labelPeriode($periode_id);
        $daftar_periode = PeriodeAkademik::daftar();

        if ($kelas_id && ! $kelas->contains('id', $kelas_id)) {
            $kelas_id = null;
        }
        $kelasObj = $kelas_id ? $kelas->firstWhere('id', (int) $kelas_id) : null;

        if (! $kelas_id && ! $nama_siswa) {
            $siswas = new LengthAwarePaginator([], 0, 35);
            $stats = null;
            $detailPresensi = [];

            return view('guru.rekap-absensi', compact('kelas', 'kelas_id', 'kelasObj', 'nama_siswa', 'siswas', 'stats', 'daftar_periode', 'periode_id', 'periodeLabel', 'cetak', 'detailPresensi'));
        }

        $query = Siswa::with(['user', 'kelas'])
            ->whereIn('kelas_id', $this->kelasIdsGuru())
            ->join('users', 'users.id', '=', 'siswas.user_id')
            ->select('siswas.*')
            ->orderByRaw('LOWER(users.name) ASC');
        if ($kelas_id) {
            $query->where('siswas.kelas_id', $kelas_id);
        }
        if ($nama_siswa) {
            $query->where('users.name', 'like', '%'.$nama_siswa.'%');
        }
        // Statistik agregasi SQL (audit 21 Des): tidak memuat semua siswa
        // + absensi ke memori hanya untuk dipaginasi di PHP.
        $idsQuery = (clone $query)->reorder()->select('siswas.id');
        $agg = Absensi::sumber(Absensi::SUMBER_MAPEL)->whereIn('siswa_id', $idsQuery)
            ->when($periode_id, fn ($q) => $q->where('periode_id', $periode_id))
            ->selectRaw('status, COUNT(*) as total')->groupBy('status')->get()->keyBy('status');
        $totalHariPresensi = (int) Absensi::sumber(Absensi::SUMBER_MAPEL)
            ->whereIn('siswa_id', clone $idsQuery)
            ->when($periode_id, fn ($q) => $q->where('periode_id', $periode_id))
            ->distinct()->count('tanggal');
        $perStatus = fn ($st) => (int) ($agg[$st]->total ?? 0);
        $totalHadir = $perStatus('hadir');
        $totalSakit = $perStatus('sakit');
        $totalIzin = $perStatus('izin');
        $totalDispen = $perStatus('dispen');
        $totalAlpha = $perStatus('alpha');
        $grandTotal = $totalHadir + $totalSakit + $totalIzin + $totalDispen + $totalAlpha;
        $avgKehadiran = $grandTotal > 0 ? round(($totalHadir / $grandTotal) * 100, 1) : 0;
        $siswas = $cetak ? $query->paginate(max(1, (clone $query)->count()))->withQueryString()
                         : $query->paginate(35)->withQueryString();
        $siswas->getCollection()->load(['absensis' => function ($q) use ($periode_id) {
            $q->sumber(Absensi::SUMBER_MAPEL);
            if ($periode_id) {
                $q->where('periode_id', $periode_id);
            }
            $q->orderBy('tanggal');
        }]);
        $detailPresensi = $this->hitungPresensi($siswas->getCollection(), $periode_id);
        $stats = ['total_siswa' => $siswas->total(), 'total_hadir' => $totalHariPresensi,
            'total_sakit' => $totalSakit, 'total_izin' => $totalIzin, 'total_dispen' => $totalDispen,
            'total_alpha' => $totalAlpha, 'avg_kehadiran' => $avgKehadiran];

        return view('guru.rekap-absensi', compact('kelas', 'kelas_id', 'kelasObj', 'nama_siswa', 'siswas', 'stats', 'daftar_periode', 'periode_id', 'periodeLabel', 'cetak', 'detailPresensi'));
    }

    public function exportRekapAbsensi(Request $request)
    {
        Audit::catat('export_rekap_presensi', null, null, 'Export oleh guru');
        $kelas_id = $request->kelas_id;
        if ($kelas_id) {
            $this->assertKelasAmpuan($kelas_id);
        }
        $nama_siswa = $request->nama_siswa;
        $periode_id = $this->periodeFilter($request);
        $query = Siswa::with(['user', 'kelas', 'absensis' => function ($q) use ($periode_id) {
            $q->sumber(Absensi::SUMBER_MAPEL);
            if ($periode_id) {
                $q->where('periode_id', $periode_id);
            }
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
            if ($kelas) {
                $namaKelas = $kelas->nama_kelas;
            }
        }
        if ($nama_siswa) {
            $query->where('users.name', 'like', '%'.$nama_siswa.'%');
        }

        $siswas = $query->get();
        $detail = $this->hitungPresensi($siswas, $periode_id);

        // Satu lembar per kelas (keputusan Wahyu 20 Des 2026): siswa
        // dikelompokkan per kelas, hari aktif dihitung per kelas agar
        // kolom tanggal hanya tanggal kelas itu sendiri.
        $huruf = ['hadir' => 'H', 'sakit' => 'S', 'izin' => 'I', 'dispen' => 'D', 'alpha' => 'A'];
        $kelasList = [];
        foreach ($siswas->groupBy('kelas_id') as $grup) {
            $hariAktif = [];
            $rows = [];
            $no = 0;
            foreach ($grup as $siswa) {
                $status = [];
                foreach ($detail[$siswa->id]['per_tanggal'] as $tgl => $st) {
                    $status[$tgl] = $huruf[$st] ?? '-';
                    $hariAktif[$tgl] = true;
                }
                $rows[] = [
                    'no' => ++$no,
                    'nisn' => (string) $siswa->nisn,
                    'nama' => $siswa->user->name ?? '-',
                    'status' => $status,
                    'total' => ['H' => $siswa->hadir_count, 'S' => $siswa->sakit_count, 'I' => $siswa->izin_count, 'D' => $siswa->dispen_count, 'A' => $siswa->alpha_count],
                ];
            }
            $bulan = [];
            foreach (collect(array_keys($hariAktif))->sort() as $tgl) {
                $kunci = substr($tgl, 0, 7);
                $bulan[$kunci]['label'] = Carbon::parse($tgl)->locale('id')->translatedFormat('F Y');
                $bulan[$kunci]['tanggal'][] = $tgl;
            }
            $kelasList[] = [
                'nama_kelas' => $grup->first()->kelas->nama_kelas ?? $namaKelas,
                'rows' => $rows,
                'bulan' => array_values($bulan),
            ];
        }

        // Unduh Excel (format=excel) formatnya sama dengan Unduh PDF:
        // satu lembar per kelas, kop, rekap, tanda tangan guru mapel.
        if ($request->input('format') === 'excel') {
            $excel = ExportExcelPresensi::buatPresensiSemuaKelas($kelasList, auth()->user()->name ?? '-');
            $filename = 'rekap_presensi_'.str_replace(' ', '_', $namaKelas).'.xlsx';

            return response($excel, 200, [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'Content-Disposition' => 'attachment; filename="'.$filename.'"',
            ]);
        }

        $pdf = ExportPdfPresensi::buatPresensiSemuaKelas($kelasList, auth()->user()->name ?? '-');
        $filename = 'rekap_presensi_'.str_replace(' ', '_', $namaKelas).'.pdf';

        return response($pdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }

    public function rekapAbsensiSiswa(Request $request, $id)
    {
        $periode_id = $this->periodeFilter($request);
        $siswa = Siswa::with(['user', 'kelas', 'absensis' => function ($q) use ($periode_id) {
            $q->sumber(Absensi::SUMBER_MAPEL);
            if ($periode_id) {
                $q->where('periode_id', $periode_id);
            }
            $q->orderBy('tanggal', 'desc');
        }])->findOrFail($id);
        $this->assertKelasAmpuan($siswa->kelas_id);
        $daftar_periode = PeriodeAkademik::daftar();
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
            if ($periode_id) {
                $q->where('periode_id', $periode_id);
            }
            $q->orderBy('tanggal', 'asc');
        }])->findOrFail($id);
        $this->assertKelasAmpuan($siswa->kelas_id);

        $filename = 'rekap_detail_presensi_'.str_replace(' ', '_', $siswa->user->name ?? $siswa->nisn).'.csv';
        $columns = ['No', 'NISN', 'Nama Lengkap', 'Kelas', 'Periode', 'Tanggal', 'Hari', 'Status Kehadiran'];

        $callback = function () use ($siswa, $columns, $periodeLabel) {
            $file = fopen('php://output', 'w');
            fprintf($file, chr(0xEF).chr(0xBB).chr(0xBF));
            fputcsv($file, CsvAman::baris($columns), ';');
            foreach ($siswa->absensis as $index => $absensi) {
                $tgl = Carbon::parse($absensi->tanggal);
                fputcsv($file, CsvAman::baris([
                    $index + 1, $siswa->nisn, $siswa->user->name ?? '-', $siswa->kelas->nama_kelas ?? '-',
                    $periodeLabel,
                    $tgl->translatedFormat('d F Y'), $tgl->translatedFormat('l'), ucfirst($absensi->status),
                ]), ';');
            }
            fclose($file);
        };

        return response()->stream($callback, 200, Laporan::csvHeaders($filename));
    }
}
