<?php

namespace App\Http\Controllers;

use App\Models\Kelas;
use App\Models\LatihanSheetHasil;
use App\Models\LatihanSheetSoal;
use App\Models\Siswa;
use App\Support\RumusSheet;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class LatihanSheetController extends Controller
{
    private function siap(): bool
    {
        return Schema::hasTable('latihan_sheet_soals');
    }

    private function siswa(Request $r)
    {
        return $r->user()->siswa;
    }

    // Soal bawaan yang sempat tersimpan rata satu kolom (nama input lama
    // tabel_sel[][] membuat PHP menjadikan tiap sel baris sendiri) dipulihkan
    // dari data awal berdasarkan judul, agar edit/pratinjau/siswa sinkron lagi.
    private function pulihkanTabelRata($soals): void
    {
        $file = database_path('data/latihan-sheet-mudah7.json');
        if (! is_file($file)) {
            return;
        }
        $awal = null;
        foreach ($soals as $soal) {
            $tabel = $soal->tabel;
            if (! is_array($tabel) || count($tabel) < 3) {
                continue;
            }
            if (array_filter($tabel, fn ($b) => ! is_array($b) || count($b) !== 1)) {
                continue;
            }
            $awal ??= collect(json_decode(file_get_contents($file), true))->keyBy('judul');
            $asli = $awal->get($soal->judul);
            if ($asli && count($asli['tabel']) < count($tabel)) {
                $soal->tabel = $asli['tabel'];
                $soal->save();
            }
        }
    }

    // SISWA
    public function siswaIndex(Request $r)
    {
        $siswa = $this->siswa($r);
        $tingkat = [];
        foreach (['mudah' => 'Mudah', 'sedang' => 'Sedang', 'sulit' => 'Sulit'] as $k => $label) {
            $total = $this->siap() ? LatihanSheetSoal::where('aktif', true)->where('tingkat', $k)->count() : 0;
            $selesai = 0;
            $bintang = 0;
            if ($this->siap() && $siswa) {
                $h = LatihanSheetHasil::where('siswa_id', $siswa->id)->where('benar', true)
                    ->whereHas('soal', fn ($q) => $q->where('tingkat', $k))->get();
                $selesai = $h->count();
                $bintang = $h->where('petunjuk_dipakai', 0)->count();
            }
            $tingkat[$k] = compact('label', 'total', 'selesai', 'bintang');
        }

        return view('siswa.latihan-sheet', compact('tingkat'));
    }

    public function siswaDaftar(Request $r, string $tingkat)
    {
        abort_unless(in_array($tingkat, ['mudah', 'sedang', 'sulit']), 404);
        $siswa = $this->siswa($r);
        $soals = $this->siap() ? LatihanSheetSoal::where('aktif', true)->where('tingkat', $tingkat)
            ->orderByRaw("CASE fungsi WHEN 'SUM' THEN 1 WHEN 'AVERAGE' THEN 2 WHEN 'MAX' THEN 3 WHEN 'MIN' THEN 4 WHEN 'COUNT' THEN 5 ELSE 6 END")->orderBy('urutan')->get() : collect();
        $hasil = $siswa && $this->siap() ? LatihanSheetHasil::where('siswa_id', $siswa->id)->get()->keyBy('soal_id') : collect();

        return view('siswa.latihan-sheet-daftar', compact('tingkat', 'soals', 'hasil'));
    }

    public function siswaSoal(Request $r, int $id)
    {
        $soal = LatihanSheetSoal::where('aktif', true)->findOrFail($id);
        $this->pulihkanTabelRata([$soal]);
        $siswa = $this->siswa($r);
        $hasil = $siswa ? LatihanSheetHasil::firstOrCreate(['siswa_id' => $siswa->id, 'soal_id' => $soal->id], ['mulai_at' => now()]) : null;
        $berikutnya = LatihanSheetSoal::where('aktif', true)->where('tingkat', $soal->tingkat)
            ->where(fn ($q) => $q->where('fungsi', '>', $soal->fungsi)->orWhere(fn ($q2) => $q2->where('fungsi', $soal->fungsi)->where('urutan', '>', $soal->urutan)))
            ->orderBy('fungsi')->orderBy('urutan')->first();

        return view('siswa.latihan-sheet-soal', compact('soal', 'hasil', 'berikutnya'));
    }

    public function siswaCek(Request $r, int $id)
    {
        $data = $r->validate(['rumus' => 'nullable|string|max:255', 'petunjuk_dipakai' => 'nullable|integer|min:0|max:3']);
        $soal = LatihanSheetSoal::where('aktif', true)->findOrFail($id);
        $siswa = $this->siswa($r);
        // Sel target kosong (belum diisi / rumus ditulis di sel lain) wajib
        // diberi keterangan jelas, bukan ditolak validasi diam-diam.
        if (! trim((string) ($data['rumus'] ?? ''))) {
            $pesan = 'Sel target '.$soal->sel_target.' masih kosong. Ketuk sel kuning '.$soal->sel_target.', tulis rumusmu di kotak rumus, lalu Cek Jawaban lagi.';

            return $r->wantsJson() ? response()->json(['benar' => false, 'pesan' => $pesan]) : back()->with('error', $pesan);
        }
        $benar = RumusSheet::benar($data['rumus'], $soal);
        if ($siswa) {
            $h = LatihanSheetHasil::firstOrCreate(['siswa_id' => $siswa->id, 'soal_id' => $soal->id],
                ['mulai_at' => now(), 'percobaan' => 0, 'petunjuk_dipakai' => 0, 'benar' => false]);
            // (int) wajib: max(null,0) di PHP menghasilkan null dan simpan hasil
            // gagal NOT NULL (500) pada percobaan pertama tanpa petunjuk.
            $h->percobaan = (int) $h->percobaan + 1;
            $h->petunjuk_dipakai = max((int) $h->petunjuk_dipakai, (int) ($data['petunjuk_dipakai'] ?? 0));
            $h->rumus_siswa = $data['rumus'];
            if ($benar) {
                $h->benar = true;
                $h->selesai_at = now();
            } $h->save();
        }
        $pesan = $benar
          ? ((int) ($data['petunjuk_dipakai'] ?? 0) > 0 ? 'Benar dengan petunjuk. Kerja bagus!' : 'Benar! Kerja bagus, tanpa petunjuk.')
          : 'Hasilnya belum tepat, periksa rentang selnya.';
        if ($r->wantsJson()) {
            $berikutnya = $benar ? LatihanSheetSoal::where('aktif', true)->where('tingkat', $soal->tingkat)
                ->where(fn ($q) => $q->where('fungsi', '>', $soal->fungsi)->orWhere(fn ($q2) => $q2->where('fungsi', $soal->fungsi)->where('urutan', '>', $soal->urutan)))
                ->orderBy('fungsi')->orderBy('urutan')->first() : null;

            return response()->json(['benar' => $benar, 'pesan' => $pesan,
                'berikutnya_url' => $berikutnya ? route('siswa.latihan-sheet.soal', $berikutnya->id) : null]);
        }

        return back()->with($benar ? 'success' : 'error', $pesan);
    }

    public function siswaBebas()
    {
        return view('siswa.mini-excel', ['mode' => 'excel']);
    }

    public function siswaLearn()
    {
        return view('siswa.mini-excel', ['mode' => 'learn']);
    }

    // GURU
    public function guruIndex(Request $r)
    {
        $tab = in_array($r->query('tab'), ['kelola', 'hasil'], true) ? $r->query('tab') : 'kelola';
        $siap = $this->siap();
        $kelasList = Kelas::orderBy('nama_kelas')->get();
        $tampil = $r->boolean('tampil') || $r->filled('kelas') || $r->filled('fungsi');
        $soals = collect();
        if ($siap && $tampil) {
            $soals = LatihanSheetSoal::withCount(['hasils', 'hasils as benar_count' => fn ($q) => $q->where('benar', true)])
                ->when($r->kelas, fn ($q) => $q->where('kelas', (int) $r->kelas))
                ->when($r->fungsi, fn ($q) => $q->where('fungsi', $r->fungsi))
                ->orderBy('kelas')->orderBy('tingkat')->orderBy('fungsi')->orderBy('urutan')->get();
            $this->pulihkanTabelRata($soals);
        }
        // Filter kelas awal "Pilih Kelas": belum ada kelas terpilih sampai guru memilih.
        $kelasId = $r->filled('kelas_id') ? (int) $r->kelas_id : null;
        // Hasil Siswa kosong dulu: data kelas hanya dimuat setelah guru memilih
        // kelas lalu menekan Tampilkan.
        $tampilHasil = $tab === 'hasil' && $r->boolean('tampil_hasil') && $kelasId;
        $siswaKelas = collect();
        $totalAktif = $siap ? LatihanSheetSoal::where('aktif', true)->count() : 0;
        if ($tampilHasil && $siap && $kelasId) {
            $siswaKelas = Siswa::with(['user', 'kelas'])->where('kelas_id', $kelasId)
                ->join('users', 'users.id', '=', 'siswas.user_id')->orderByRaw('LOWER(users.name) ASC')->select('siswas.*')->get();
            $hasilsKelas = LatihanSheetHasil::with('soal')->whereIn('siswa_id', $siswaKelas->pluck('id'))
                ->when($r->fungsi, fn ($q) => $q->whereHas('soal', fn ($x) => $x->where('fungsi', $r->fungsi)))
                ->latest('updated_at')->get()->groupBy('siswa_id');
            foreach ($siswaKelas as $sw) {
                $sw->hasil_latihan = $hasilsKelas->get($sw->id, collect());
            }
        }

        return view('guru.latihan-sheet', compact('tab', 'soals', 'kelasList', 'tampil', 'tampilHasil', 'siswaKelas', 'totalAktif', 'kelasId'));
    }

    private function dataSoal(Request $r)
    {
        $d = $r->validate(['judul' => 'required|string|max:255', 'kelas' => 'required|in:7,8,9', 'tingkat' => 'required|in:mudah,sedang,sulit',
            'fungsi' => 'required|string|max:20', 'cerita' => 'required|string', 'tabel' => 'nullable|string', 'tabel_sel' => 'nullable|array|max:20', 'tabel_sel.*' => 'array|max:10', 'tabel_sel.*.*' => 'nullable|string|max:255', 'sel_target' => 'required|string|max:10',
            'rumus_diharapkan' => 'required|string|max:255', 'pemeriksaan' => 'required|in:wajib_fungsi,bebas',
            'petunjuk1' => 'required|string', 'petunjuk2' => 'required|string', 'petunjuk3' => 'required|string']);
        $tabel = ! empty($d['tabel_sel']) ? array_values(array_map(fn ($baris) => array_values(array_map(function ($sel) {
            $sel = trim((string) $sel);

            return is_numeric($sel) ? (str_contains($sel, '.') ? (float) $sel : (int) $sel) : $sel;
        }, $baris)), $d['tabel_sel']))
          : json_decode($d['tabel'] ?? '', true);
        while (is_array($tabel) && $tabel && ! array_filter(end($tabel), fn ($sel) => $sel !== '' && $sel !== null)) {
            array_pop($tabel);
        }
        if (! is_array($tabel) || count($tabel) < 2) {
            return back()->withErrors(['tabel' => 'Tabel data minimal dua baris.'])->withInput();
        }
        unset($d['tabel_sel']);
        $d['tabel'] = $tabel;
        $d['guru_id'] = $r->user()->id;
        $d['urutan'] = (int) LatihanSheetSoal::where('kelas', $d['kelas'])->where('tingkat', $d['tingkat'])->where('fungsi', $d['fungsi'])->max('urutan') + 1;

        return $d;
    }

    public function guruStore(Request $r)
    {
        $d = $this->dataSoal($r);
        if (! is_array($d)) {
            return $d;
        }
        LatihanSheetSoal::create($d);

        return redirect()->route('guru.latihan-sheet', ['tab' => 'kelola'])->with('success', 'Soal tersimpan.');
    }

    private function soalMilikGuru(Request $r, int $id)
    {
        $s = LatihanSheetSoal::findOrFail($id);
        abort_if($s->guru_id && (int) $s->guru_id !== (int) $r->user()->id, 403, 'Soal ini milik guru lain.');

        return $s;
    }

    public function guruUpdate(Request $r, int $id)
    {
        $soal = $this->soalMilikGuru($r, $id);
        $d = $this->dataSoal($r);
        if (! is_array($d)) {
            return $d;
        }
        unset($d['guru_id'],$d['urutan']);
        $soal->update($d);

        return redirect()->route('guru.latihan-sheet', ['tab' => 'kelola', 'tampil' => 1])->with('success', 'Soal diperbarui.');
    }

    public function guruPreview(Request $r)
    {
        // Pratinjau boleh dari draf belum lengkap: isi bawaan agar layar siswa tetap tampil.
        $r->merge(['judul' => $r->judul ?: 'Soal tanpa judul', 'kelas' => $r->kelas ?: 7, 'tingkat' => $r->tingkat ?: 'mudah',
            'fungsi' => $r->fungsi ?: 'SUM', 'cerita' => $r->cerita ?: 'Kerjakan soal ini di tabel.', 'sel_target' => $r->sel_target ?: 'B4',
            'rumus_diharapkan' => $r->rumus_diharapkan ?: '=SUM(B2:B3)', 'pemeriksaan' => $r->pemeriksaan ?: 'bebas',
            'petunjuk1' => $r->petunjuk1 ?: 'Perhatikan data pada tabel.', 'petunjuk2' => $r->petunjuk2 ?: 'Ingat fungsi yang dipakai.',
            'petunjuk3' => $r->petunjuk3 ?: 'Tulis rumus diawali tanda =.']);
        $d = $this->dataSoal($r);
        if (! is_array($d)) {
            return $d;
        }
        $soal = new LatihanSheetSoal($d);
        $soal->id = 0;

        return view('siswa.latihan-sheet-soal', ['soal' => $soal, 'hasil' => null, 'berikutnya' => null, 'pratinjau' => true]);
    }

    public function guruToggle(Request $r, int $id)
    {
        $s = $this->soalMilikGuru($r, $id);
        $s->aktif = false;
        $s->save();

        return back()->with('success', 'Soal dinonaktifkan, riwayat hasil tetap utuh.');
    }

    public function guruExport(Request $r)
    {
        $kelasIds = Kelas::whereHas('gurus', fn ($q) => $q->where('users.id', $r->user()->id))->pluck('id');
        $rows = LatihanSheetHasil::with(['soal', 'siswa.user', 'siswa.kelas'])
            ->whereHas('siswa', fn ($q) => $q->whereIn('kelas_id', $kelasIds))->latest('updated_at')->get();
        $aman = fn ($v) => is_string($v) && preg_match('/^[=+\-@\t\r]/', $v) ? "'".$v : $v;

        return response()->streamDownload(function () use ($rows, $aman) {
            $o = fopen('php://output', 'w');
            fputcsv($o, ['Nama', 'Kelas', 'Latihan', 'Tingkat', 'Benar', 'Percobaan', 'Petunjuk', 'Rumus Siswa', 'Selesai']);
            foreach ($rows as $h) {
                fputcsv($o, array_map($aman, [$h->siswa?->user?->name, $h->siswa?->kelas?->nama_kelas, $h->soal?->judul, $h->soal?->tingkat, $h->benar ? 'Ya' : 'Tidak', $h->percobaan, $h->petunjuk_dipakai, $h->rumus_siswa, $h->selesai_at]));
            }
            fclose($o);
        }, 'hasil-latihan-sheet.csv', ['Content-Type' => 'text/csv']);
    }
}
