<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\KelasAmpuan;
use App\Http\Requests\StoreJurnalRequest;
use App\Models\JurnalMengajar;
use App\Models\Kelas;
use App\Models\PeriodeAkademik;
use App\Support\Audit;
use App\Support\CsvAman;
use App\Support\Laporan;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

/**
 * Jurnal mengajar guru. Diekstrak dari GuruController (anti-slop tahap 3)
 * tanpa mengubah perilaku, route, maupun nama route.
 */
class JurnalController extends Controller
{
    use KelasAmpuan;

    public function rekapJurnal(Request $request)
    {
        $kelas = $this->getKelasGuru();
        $kelas_id = $request->kelas_id;
        $periode_id = $this->periodeFilter($request);
        [$rentangMulai, $rentangSelesai, $rentangLabel] = Laporan::rentang($request);
        $cetak = $request->boolean('cetak');
        $daftar_periode = PeriodeAkademik::orderByDesc('tahun_ajaran')->orderBy('semester')->get();

        if ($kelas_id && ! $kelas->contains('id', $kelas_id)) {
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
                    ? new LengthAwarePaginator($query->get(), $query->count(), max(1, $query->count()))
                    : $query->paginate(20)->withQueryString();
            } catch (\Exception $e) {
                $jurnals = new LengthAwarePaginator([], 0, 20);
            }
        } else {
            $jurnals = new LengthAwarePaginator([], 0, 20);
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
                'templates' => $templates,
            ]);
        }

        // Cari data pertemuan spesifik terakhir dari kelas mana pun
        $query = JurnalMengajar::with('kelas')->whereIn('kelas_id', $this->kelasIdsGuru())->where('pertemuan', $pertemuan);

        if ($excludeKelasId) {
            $query->orderByRaw('CASE WHEN kelas_id != ? THEN 0 ELSE 1 END', [$excludeKelasId]);
        }

        $jurnal = $query->orderBy('tanggal', 'desc')->orderBy('id', 'desc')->first();

        if ($jurnal) {
            return response()->json([
                'found' => true,
                'kelas_asal' => $jurnal->kelas->nama_kelas ?? 'Kelas Lain',
                'tanggal_asal' => Carbon::parse($jurnal->tanggal)->translatedFormat('d M Y'),
                'materi' => $jurnal->materi ?? '',
                'tujuan_pembelajaran' => $jurnal->tujuan_pembelajaran ?? '',
                'kegiatan' => $jurnal->kegiatan ?? '',
                'tindak_lanjut' => $jurnal->tindak_lanjut ?? '',
            ]);
        }

        return response()->json(['found' => false]);
    }

    public function storeJurnal(StoreJurnalRequest $request)
    {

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
                    .'Periksa nomor pertemuan Anda, atau hubungi guru tersebut bila memang harus diubah.',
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
            Log::error('Gagal menyimpan jurnal', ['error' => $e->getMessage()]);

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
        if ($kelas_id) {
            $this->assertKelasAmpuan($kelas_id);
        }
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
            if ($kelas) {
                $filename_part = str_replace(' ', '_', $kelas->nama_kelas);
            }
        }

        $jurnals = $query->get();
        $filename = 'rekap_jurnal_mengajar_'.$filename_part.'_'.Laporan::slugPeriodeRentang($request, $periode_id).'.csv';
        $guruNama = auth()->user()->name ?? '-';
        $columns = ['No', 'Tanggal', 'Kelas', 'Guru', 'Periode', 'Rentang', 'Pertemuan Ke', 'Materi / Topik', 'Tujuan Pembelajaran', 'Kegiatan Pembelajaran', 'Catatan / Kejadian', 'Tindak Lanjut'];

        $callback = function () use ($jurnals, $columns, $guruNama, $periodeLabel, $rentangLabel) {
            $file = fopen('php://output', 'w');
            fprintf($file, chr(0xEF).chr(0xBB).chr(0xBF));
            fputcsv($file, CsvAman::baris($columns), ';');
            foreach ($jurnals as $index => $j) {
                fputcsv($file, CsvAman::baris([
                    $index + 1,
                    Carbon::parse($j->tanggal)->translatedFormat('d F Y'),
                    $j->kelas->nama_kelas ?? '-',
                    $guruNama,
                    $periodeLabel,
                    $rentangLabel ?? '-',
                    'Ke-'.$j->pertemuan,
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
}
