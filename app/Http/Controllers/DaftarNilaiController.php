<?php

namespace App\Http\Controllers;

use App\Models\Bab;
use App\Models\Kelas;
use App\Models\NilaiFormatif;
use App\Models\NilaiSumatifAkhir;
use App\Models\NilaiSumatifLingkup;
use App\Models\PeriodeAkademik;
use App\Models\Siswa;
use App\Models\TujuanPembelajaran;
use App\Support\Audit;
use App\Support\ExportPdfDaftarNilai;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Daftar Nilai format contoh sekolah (keputusan Wahyu 18 Des 2026):
 * Formatif per TP dalam Lingkup Materi (master babs), Sumatif
 * Lingkup Materi, Sumatif Akhir Semester. Tanpa rumus nilai akhir:
 * ketiganya ditampilkan apa adanya. Nilai lama di tabel nilais tidak
 * dihapus; input baru memakai struktur ini.
 */
class DaftarNilaiController extends Controller
{
    protected function kelasGuru()
    {
        return auth()->user()->kelasMengajar()->orderBy('nama_kelas')->get();
    }

    protected function assertKelasAmpuan($kelasId): void
    {
        if (! $this->kelasGuru()->contains('id', (int) $kelasId)) {
            abort(403, 'Kelas ini bukan kelas ampuan Anda.');
        }
    }

    protected function periodeId(Request $request): ?int
    {
        return $request->filled('periode_id')
            ? (int) $request->input('periode_id')
            : PeriodeAkademik::aktifId();
    }

    /** Periode yang disebut request harus benar-benar ada (audit butir 32). */
    protected function periodeDisebutTidakValid(Request $request): bool
    {
        return $request->filled('periode_id')
            && ! PeriodeAkademik::whereKey((int) $request->input('periode_id'))->exists();
    }

    protected function perluPembaruan()
    {
        return back()->withErrors(['pembaruan' => 'Database belum diperbarui. Jalankan Pembaruan Database di Pengaturan admin terlebih dahulu.']);
    }

    /** Data tabel daftar nilai satu kelas + periode. */
    protected function dataTabel(int $kelasId, ?int $periodeId): array
    {
        $kelas = Kelas::findOrFail($kelasId);
        $periode = $periodeId ? PeriodeAkademik::find($periodeId) : null;
        $babs = Bab::where('periode_id', $periodeId)
            ->orderBy('urutan')->orderBy('id')->get();
        $tps = TujuanPembelajaran::where('periode_id', $periodeId)
            ->orderBy('urutan')->orderBy('id')->get()->groupBy('bab_id');
        $siswas = Siswa::with('user')->where('kelas_id', $kelasId)->get()
            ->sortBy(fn ($s) => mb_strtolower($s->user->name ?? ''))->values();
        $siswaIds = $siswas->pluck('id')->all();

        $formatif = [];
        foreach (NilaiFormatif::whereIn('siswa_id', $siswaIds)->where('periode_id', $periodeId)->get() as $n) {
            $formatif[$n->siswa_id][$n->tujuan_pembelajaran_id] = $n->nilai;
        }
        $sumatif = [];
        foreach (NilaiSumatifLingkup::whereIn('siswa_id', $siswaIds)->where('periode_id', $periodeId)->get() as $n) {
            $sumatif[$n->siswa_id][$n->bab_id] = $n->nilai;
        }
        $sas = NilaiSumatifAkhir::whereIn('siswa_id', $siswaIds)
            ->where('periode_id', $periodeId)->pluck('nilai', 'siswa_id')->all();

        return compact('kelas', 'periode', 'babs', 'tps', 'siswas', 'formatif', 'sumatif', 'sas');
    }

    public function index(Request $request)
    {
        if ($this->periodeDisebutTidakValid($request)) {
            return redirect()->route('guru.daftar-nilai', array_filter([
                'kelas_id' => $request->input('kelas_id'),
            ]))->withErrors(['Periode yang dipilih tidak ditemukan. Ditampilkan periode aktif.']);
        }
        $kelasGuru = $this->kelasGuru();
        $daftarPeriode = PeriodeAkademik::orderByDesc('id')->get();
        $periodeId = $this->periodeId($request);
        $kelasId = $request->filled('kelas_id')
            ? (int) $request->input('kelas_id')
            : (int) ($kelasGuru->first()?->id ?? 0);
        if ($kelasId) {
            $this->assertKelasAmpuan($kelasId);
        }

        if (! TujuanPembelajaran::tabelAda() || ! Bab::kolomPeriodeAda()) {
            return view('guru.daftar-nilai', [
                'perluPembaruan' => true,
                'kelasGuru' => $kelasGuru,
                'daftarPeriode' => $daftarPeriode,
                'kelasId' => $kelasId,
                'periodeId' => $periodeId,
            ]);
        }

        $data = $kelasId
            ? $this->dataTabel($kelasId, $periodeId)
            : ['kelas' => null, 'periode' => null, 'babs' => collect(),
                'tps' => collect(), 'siswas' => collect(), 'formatif' => [], 'sumatif' => [], 'sas' => []];

        return view('guru.daftar-nilai', array_merge($data, [
            'perluPembaruan' => false,
            'kelasGuru' => $kelasGuru,
            'daftarPeriode' => $daftarPeriode,
            'kelasId' => $kelasId,
            'periodeId' => $periodeId,
        ]));
    }

    public function storeLingkup(Request $request)
    {
        if (! Bab::kolomPeriodeAda()) {
            return $this->perluPembaruan();
        }
        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:255'],
            'urutan' => ['nullable', 'integer', 'min:1', 'max:99'],
            'periode_id' => ['nullable', 'integer', 'exists:periode_akademiks,id'],
            'kelas_id' => ['nullable', 'integer'],
        ]);
        $periodeId = $validated['periode_id'] ?? PeriodeAkademik::aktifId();
        $bab = Bab::create([
            'nama' => trim($validated['nama']),
            'periode_id' => $periodeId,
            'guru_id' => auth()->id(),
            'urutan' => $validated['urutan'] ?? ((int) Bab::where('periode_id', $periodeId)->max('urutan') + 1),
        ]);
        Audit::catat('tambah_lingkup_materi', 'bab', $bab->id, 'Lingkup materi '.$bab->nama);

        return redirect()->route('guru.daftar-nilai', array_filter([
            'kelas_id' => $validated['kelas_id'] ?? null,
            'periode_id' => $periodeId,
        ]))->with('success', 'Lingkup materi berhasil ditambahkan.');
    }

    public function updateLingkup(Request $request, $id)
    {
        if (! Bab::kolomPeriodeAda()) {
            return $this->perluPembaruan();
        }
        $bab = Bab::findOrFail($id);
        if ((int) $bab->guru_id !== (int) auth()->id()) {
            abort(403, 'Lingkup materi ini dibuat guru lain.');
        }
        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:255'],
            'urutan' => ['nullable', 'integer', 'min:1', 'max:99'],
            'kelas_id' => ['nullable', 'integer'],
        ]);
        $bab->update([
            'nama' => trim($validated['nama']),
            'urutan' => $validated['urutan'] ?? $bab->urutan,
        ]);
        Audit::catat('ubah_lingkup_materi', 'bab', $bab->id, 'Lingkup materi '.$bab->nama);

        return redirect()->route('guru.daftar-nilai', array_filter([
            'kelas_id' => $validated['kelas_id'] ?? null,
            'periode_id' => $bab->periode_id,
        ]))->with('success', 'Lingkup materi berhasil diubah.');
    }

    public function destroyLingkup(Request $request, $id)
    {
        if (! Bab::kolomPeriodeAda()) {
            return $this->perluPembaruan();
        }
        $bab = Bab::findOrFail($id);
        if ((int) $bab->guru_id !== (int) auth()->id()) {
            abort(403, 'Lingkup materi ini dibuat guru lain.');
        }
        $periodeId = $bab->periode_id;
        $jumlahTp = TujuanPembelajaran::where('bab_id', $bab->id)->count();
        $jumlahSumatif = NilaiSumatifLingkup::where('bab_id', $bab->id)->count();
        if (($jumlahTp > 0 || $jumlahSumatif > 0) && ! $request->boolean('konfirmasi_hapus_lingkup')) {
            return redirect()->route('guru.daftar-nilai', array_filter([
                'kelas_id' => $request->input('kelas_id'),
                'periode_id' => $periodeId,
            ]))->withErrors(['Lingkup materi "'.$bab->nama.'" masih memiliki '.$jumlahTp.' TP dan '.$jumlahSumatif.' nilai sumatif. Hapus TP-nya terlebih dahulu.']);
        }
        Audit::catat('hapus_lingkup_materi', 'bab', $bab->id, 'Lingkup materi '.$bab->nama);
        $bab->delete();

        return redirect()->route('guru.daftar-nilai', array_filter([
            'kelas_id' => $request->input('kelas_id'),
            'periode_id' => $periodeId,
        ]))->with('success', 'Lingkup materi berhasil dihapus.');
    }

    public function storeTp(Request $request)
    {
        if (! TujuanPembelajaran::tabelAda()) {
            return $this->perluPembaruan();
        }
        $validated = $request->validate([
            'bab_id' => ['required', 'integer', 'exists:babs,id'],
            'nama' => ['required', 'string', 'max:255'],
            'urutan' => ['nullable', 'integer', 'min:1', 'max:99'],
            'periode_id' => ['nullable', 'integer', 'exists:periode_akademiks,id'],
            'kelas_id' => ['nullable', 'integer'],
        ]);
        $periodeId = $validated['periode_id'] ?? PeriodeAkademik::aktifId();
        if (! Bab::whereKey($validated['bab_id'])->where('periode_id', $periodeId)->exists()) {
            abort(403, 'Lingkup materi ini bukan untuk periode tersebut.');
        }
        $urutan = $validated['urutan'] ?? ((int) TujuanPembelajaran::where('bab_id', $validated['bab_id'])
            ->where('periode_id', $periodeId)->max('urutan') + 1);

        $tp = TujuanPembelajaran::create([
            'bab_id' => $validated['bab_id'],
            'periode_id' => $periodeId,
            'guru_id' => auth()->id(),
            'nama' => trim($validated['nama']),
            'urutan' => $urutan,
        ]);
        Audit::catat('tambah_tp', 'tujuan_pembelajaran', $tp->id, 'TP '.$tp->nama);

        return redirect()->route('guru.daftar-nilai', array_filter([
            'kelas_id' => $validated['kelas_id'] ?? null,
            'periode_id' => $periodeId,
        ]))->with('success', 'TP berhasil ditambahkan.');
    }

    public function updateTp(Request $request, $id)
    {
        if (! TujuanPembelajaran::tabelAda()) {
            return $this->perluPembaruan();
        }
        $tp = TujuanPembelajaran::findOrFail($id);
        if ((int) $tp->guru_id !== (int) auth()->id()) {
            abort(403, 'TP ini dibuat guru lain.');
        }
        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:255'],
            'urutan' => ['nullable', 'integer', 'min:1', 'max:99'],
            'kelas_id' => ['nullable', 'integer'],
        ]);
        $tp->update([
            'nama' => trim($validated['nama']),
            'urutan' => $validated['urutan'] ?? $tp->urutan,
        ]);
        Audit::catat('ubah_tp', 'tujuan_pembelajaran', $tp->id, 'TP '.$tp->nama);

        return redirect()->route('guru.daftar-nilai', array_filter([
            'kelas_id' => $validated['kelas_id'] ?? null,
            'periode_id' => $tp->periode_id,
        ]))->with('success', 'TP berhasil diubah.');
    }

    public function destroyTp(Request $request, $id)
    {
        if (! TujuanPembelajaran::tabelAda()) {
            return $this->perluPembaruan();
        }
        $tp = TujuanPembelajaran::findOrFail($id);
        if ((int) $tp->guru_id !== (int) auth()->id()) {
            abort(403, 'TP ini dibuat guru lain.');
        }
        $periodeId = $tp->periode_id;

        // Audit butir 14: TP bersifat global per periode, menghapusnya
        // menghapus nilai formatif semua kelas. Tampilkan dulu jumlah
        // nilai/siswa/kelas yang ikut terhapus; hapus hanya setelah
        // guru menekan tombol konfirmasi dengan angka tersebut.
        $dampak = NilaiFormatif::where('tujuan_pembelajaran_id', $tp->id)
            ->join('siswas', 'nilai_formatifs.siswa_id', '=', 'siswas.id')
            ->selectRaw('count(*) as jumlah_nilai, count(distinct nilai_formatifs.siswa_id) as jumlah_siswa, count(distinct siswas.kelas_id) as jumlah_kelas')
            ->first();
        if ((int) $dampak->jumlah_nilai > 0 && ! $request->boolean('konfirmasi_hapus_tp')) {
            return redirect()->route('guru.daftar-nilai', array_filter([
                'kelas_id' => $request->input('kelas_id'),
                'periode_id' => $periodeId,
            ]))->with('peringatan_hapus_tp', [
                'tp_id' => $tp->id,
                'nama' => $tp->nama,
                'kelas_id' => $request->input('kelas_id'),
                'jumlah_nilai' => (int) $dampak->jumlah_nilai,
                'jumlah_siswa' => (int) $dampak->jumlah_siswa,
                'jumlah_kelas' => (int) $dampak->jumlah_kelas,
            ]);
        }

        Audit::catat('hapus_tp', 'tujuan_pembelajaran', $tp->id,
            'TP '.$tp->nama.': '.(int) $dampak->jumlah_nilai.' nilai formatif '
            .(int) $dampak->jumlah_siswa.' siswa di '.(int) $dampak->jumlah_kelas.' kelas ikut terhapus');
        $tp->delete(); // nilai formatif TP ini ikut terhapus (cascade)

        return redirect()->route('guru.daftar-nilai', array_filter([
            'kelas_id' => $request->input('kelas_id'),
            'periode_id' => $periodeId,
        ]))->with('success', 'TP berhasil dihapus.');
    }

    /** Simpan massal nilai formatif + sumatif LM + SAS satu kelas. */
    public function storeNilai(Request $request)
    {
        if (! TujuanPembelajaran::tabelAda()) {
            return $this->perluPembaruan();
        }

        // Konfirmasi peringatan timpa/hapus (audit butir 32): data yang
        // tadi diperingatkan disimpan di session agar guru tidak perlu
        // mengisi ulang tabel; berlaku 30 menit.
        if ($request->boolean('konfirmasi_timpa_nilai')) {
            $pending = session('daftar_nilai_pending');
            if (is_array($pending) && ($pending['kedaluwarsa'] ?? 0) >= now()->timestamp) {
                $request->merge([
                    'kelas_id' => $pending['kelas_id'],
                    'periode_id' => $pending['periode_id'],
                    'formatif' => $pending['formatif'],
                    'sumatif' => $pending['sumatif'],
                    'sas' => $pending['sas'],
                ]);
            } else {
                return back()->withErrors(['Konfirmasi sudah kedaluwarsa. Periksa nilai lalu tekan Simpan Nilai lagi.']);
            }
        }

        $request->validate([
            'kelas_id' => ['required', 'integer'],
            'periode_id' => ['nullable', 'integer', 'exists:periode_akademiks,id'],
            'formatif' => ['nullable', 'array'],
            'sumatif' => ['nullable', 'array'],
            'sas' => ['nullable', 'array'],
        ]);
        $kelasId = (int) $request->input('kelas_id');
        $this->assertKelasAmpuan($kelasId);
        $periodeId = $this->periodeId($request);

        $siswaKelas = Siswa::where('kelas_id', $kelasId)->pluck('id')
            ->map(fn ($i) => (int) $i)->all();
        $tpPeriode = TujuanPembelajaran::where('periode_id', $periodeId)->pluck('id')
            ->map(fn ($i) => (int) $i)->all();
        $babIds = Bab::where('periode_id', $periodeId)->pluck('id')->map(fn ($i) => (int) $i)->all();

        // Validasi semua nilai 0-100 di server sebelum menyimpan apa pun.
        $cek = function ($nilai, string $label) {
            if ($nilai === null || $nilai === '') {
                return null;
            }
            if (! is_numeric($nilai) || (float) $nilai < 0 || (float) $nilai > 100) {
                throw ValidationException::withMessages([
                    'nilai' => "Nilai $label harus angka 0 sampai 100.",
                ]);
            }

            return (float) $nilai;
        };

        $formatifInput = $request->input('formatif', []);
        $sumatifInput = $request->input('sumatif', []);
        $sasInput = $request->input('sas', []);

        $siswaDisebut = array_unique(array_merge(
            array_map('intval', array_keys(is_array($formatifInput) ? $formatifInput : [])),
            array_map('intval', array_keys(is_array($sumatifInput) ? $sumatifInput : [])),
            array_map('intval', array_keys(is_array($sasInput) ? $sasInput : []))
        ));
        if (array_diff($siswaDisebut, $siswaKelas)) {
            abort(403, 'Ada siswa di luar kelas ampuan Anda.');
        }

        $bersihFormatif = [];
        foreach ((array) $formatifInput as $siswaId => $perTp) {
            foreach ((array) $perTp as $tpId => $nilai) {
                if (! in_array((int) $tpId, $tpPeriode, true)) {
                    abort(403, 'Ada TP di luar periode ini.');
                }
                $bersihFormatif[(int) $siswaId][(int) $tpId] = $cek($nilai, 'formatif');
            }
        }
        $bersihSumatif = [];
        foreach ((array) $sumatifInput as $siswaId => $perBab) {
            foreach ((array) $perBab as $babId => $nilai) {
                if (! in_array((int) $babId, $babIds, true)) {
                    abort(403, 'Ada lingkup materi tidak dikenal.');
                }
                $bersihSumatif[(int) $siswaId][(int) $babId] = $cek($nilai, 'sumatif lingkup materi');
            }
        }
        $bersihSas = [];
        foreach ((array) $sasInput as $siswaId => $nilai) {
            $bersihSas[(int) $siswaId] = $cek($nilai, 'sumatif akhir semester');
        }

        // Peringatan timpa/hapus + periode historis (audit butir 32):
        // hitung sel yang berubah/terhapus dibanding nilai tersimpan.
        if (! $request->boolean('konfirmasi_timpa_nilai')) {
            $lamaFormatif = [];
            foreach (NilaiFormatif::whereIn('siswa_id', $siswaDisebut)->where('periode_id', $periodeId)->get() as $n) {
                $lamaFormatif[$n->siswa_id][$n->tujuan_pembelajaran_id] = (float) $n->nilai;
            }
            $lamaSumatif = [];
            foreach (NilaiSumatifLingkup::whereIn('siswa_id', $siswaDisebut)->where('periode_id', $periodeId)->get() as $n) {
                $lamaSumatif[$n->siswa_id][$n->bab_id] = (float) $n->nilai;
            }
            $lamaSas = NilaiSumatifAkhir::whereIn('siswa_id', $siswaDisebut)
                ->where('periode_id', $periodeId)->pluck('nilai', 'siswa_id')
                ->map(fn ($v) => (float) $v)->all();
            $ubah = $hapus = $baru = 0;
            $hitung = function ($lama, $baruNilai) use (&$ubah, &$hapus, &$baru) {
                if ($lama === null && $baruNilai !== null) {
                    $baru++;
                } elseif ($lama !== null && $baruNilai === null) {
                    $hapus++;
                } elseif ($lama !== null && $baruNilai !== null && abs($lama - $baruNilai) > 0.001) {
                    $ubah++;
                }
            };
            foreach ($bersihFormatif as $siswaId => $perTp) {
                foreach ($perTp as $tpId => $nilai) {
                    $hitung($lamaFormatif[$siswaId][$tpId] ?? null, $nilai);
                }
            }
            foreach ($bersihSumatif as $siswaId => $perBab) {
                foreach ($perBab as $babId => $nilai) {
                    $hitung($lamaSumatif[$siswaId][$babId] ?? null, $nilai);
                }
            }
            foreach ($bersihSas as $siswaId => $nilai) {
                $hitung($lamaSas[$siswaId] ?? null, $nilai);
            }

            // Objek bersama antar-guru (audit butir 21): sel formatif
            // pada TP buatan guru lain yang diisi/diubah/dihapus harus
            // diperingatkan dulu, walau selnya masih kosong.
            $tpGuruLain = TujuanPembelajaran::where('periode_id', $periodeId)
                ->where('guru_id', '!=', auth()->id())->pluck('id')
                ->map(fn ($i) => (int) $i)->all();
            $milikGuruLain = 0;
            foreach ($bersihFormatif as $siswaId => $perTp) {
                foreach ($perTp as $tpId => $nilai) {
                    if (! in_array($tpId, $tpGuruLain, true)) {
                        continue;
                    }
                    $lama = $lamaFormatif[$siswaId][$tpId] ?? null;
                    if ($lama === null && $nilai !== null) {
                        $milikGuruLain++;
                    } elseif ($lama !== null && $nilai === null) {
                        $milikGuruLain++;
                    } elseif ($lama !== null && $nilai !== null && abs($lama - $nilai) > 0.001) {
                        $milikGuruLain++;
                    }
                }
            }

            $historis = $periodeId !== null && (int) $periodeId !== (int) PeriodeAkademik::aktifId();
            if ($ubah + $hapus > 0 || $milikGuruLain > 0 || ($historis && $baru + $ubah + $hapus > 0)) {
                session()->put('daftar_nilai_pending', [
                    'kelas_id' => $kelasId,
                    'periode_id' => $periodeId,
                    'formatif' => $formatifInput,
                    'sumatif' => $sumatifInput,
                    'sas' => $sasInput,
                    'kedaluwarsa' => now()->addMinutes(30)->timestamp,
                ]);

                return redirect()->route('guru.daftar-nilai', [
                    'kelas_id' => $kelasId,
                    'periode_id' => $periodeId,
                ])->with('peringatan_timpa_nilai', [
                    'ubah' => $ubah,
                    'hapus' => $hapus,
                    'baru' => $baru,
                    'milik_guru_lain' => $milikGuruLain,
                    'historis' => $historis,
                    'periode_label' => PeriodeAkademik::find($periodeId)?->label() ?? '-',
                ]);
            }
        }

        $now = now();
        DB::transaction(function () use ($bersihFormatif, $bersihSumatif, $bersihSas, $periodeId, $now) {
            foreach ($bersihFormatif as $siswaId => $perTp) {
                foreach ($perTp as $tpId => $nilai) {
                    if ($nilai === null) {
                        NilaiFormatif::where('siswa_id', $siswaId)
                            ->where('tujuan_pembelajaran_id', $tpId)
                            ->where('periode_id', $periodeId)->delete();
                    } else {
                        NilaiFormatif::upsert([[
                            'siswa_id' => $siswaId,
                            'tujuan_pembelajaran_id' => $tpId,
                            'periode_id' => $periodeId,
                            'guru_id' => auth()->id(),
                            'nilai' => $nilai,
                            'created_at' => $now,
                            'updated_at' => $now,
                        ]], ['siswa_id', 'tujuan_pembelajaran_id', 'periode_id'], ['guru_id', 'nilai', 'updated_at']);
                    }
                }
            }
            foreach ($bersihSumatif as $siswaId => $perBab) {
                foreach ($perBab as $babId => $nilai) {
                    if ($nilai === null) {
                        NilaiSumatifLingkup::where('siswa_id', $siswaId)
                            ->where('bab_id', $babId)
                            ->where('periode_id', $periodeId)->delete();
                    } else {
                        NilaiSumatifLingkup::upsert([[
                            'siswa_id' => $siswaId,
                            'bab_id' => $babId,
                            'periode_id' => $periodeId,
                            'guru_id' => auth()->id(),
                            'nilai' => $nilai,
                            'sumber' => 'manual',
                            'created_at' => $now,
                            'updated_at' => $now,
                        ]], ['siswa_id', 'bab_id', 'periode_id'], ['guru_id', 'nilai', 'sumber', 'updated_at']);
                    }
                }
            }
            foreach ($bersihSas as $siswaId => $nilai) {
                if ($nilai === null) {
                    NilaiSumatifAkhir::where('siswa_id', $siswaId)
                        ->where('periode_id', $periodeId)->delete();
                } else {
                    NilaiSumatifAkhir::upsert([[
                        'siswa_id' => $siswaId,
                        'periode_id' => $periodeId,
                        'guru_id' => auth()->id(),
                        'nilai' => $nilai,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]], ['siswa_id', 'periode_id'], ['guru_id', 'nilai', 'updated_at']);
                }
            }
        });

        session()->forget('daftar_nilai_pending');
        Audit::catat('simpan_daftar_nilai', 'kelas', $kelasId,
            'Daftar nilai kelas '.$kelasId.' periode '.($periodeId ?? '-'));

        return redirect()->route('guru.daftar-nilai', [
            'kelas_id' => $kelasId,
            'periode_id' => $periodeId,
        ])->with('success', 'Daftar nilai berhasil disimpan.');
    }

    public function exportPdf(Request $request)
    {
        if (! TujuanPembelajaran::tabelAda()) {
            return $this->perluPembaruan();
        }
        if ($this->periodeDisebutTidakValid($request)) {
            return back()->withErrors(['Periode yang dipilih tidak ditemukan.']);
        }
        $kelasId = (int) $request->input('kelas_id');
        $this->assertKelasAmpuan($kelasId);
        $periodeId = $this->periodeId($request);
        $data = $this->dataTabel($kelasId, $periodeId);

        $lingkups = [];
        foreach ($data['babs'] as $bab) {
            $tps = [];
            foreach (($data['tps'][$bab->id] ?? collect()) as $tp) {
                $tps[] = ['id' => $tp->id, 'label' => 'TP'.$tp->urutan];
            }
            $lingkups[] = ['id' => $bab->id, 'nama' => $bab->nama, 'tps' => $tps];
        }
        $rows = [];
        foreach ($data['siswas'] as $i => $siswa) {
            $rows[] = [
                'no' => $i + 1,
                'nisn' => (string) ($siswa->nisn ?? ''),
                'nama' => (string) ($siswa->user->name ?? ''),
                'formatif' => $data['formatif'][$siswa->id] ?? [],
                'sumatif' => $data['sumatif'][$siswa->id] ?? [],
                'sas' => $data['sas'][$siswa->id] ?? null,
            ];
        }

        Audit::catat('export_daftar_nilai', 'kelas', $kelasId,
            'Export PDF daftar nilai kelas '.$kelasId.' periode '.($periodeId ?? '-'));

        $pdf = ExportPdfDaftarNilai::buatDaftarNilai(
            $data['kelas']->nama_kelas,
            $data['periode']?->label() ?? '-',
            auth()->user()->name,
            $lingkups,
            $rows
        );

        return response($pdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="daftar-nilai-'.$data['kelas']->nama_kelas.'.pdf"',
        ]);
    }
}
