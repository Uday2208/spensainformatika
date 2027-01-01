<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\KelasAmpuan;
use App\Models\PeriodeAkademik;
use App\Models\Siswa;
use App\Models\Tugas;
use App\Services\FileStorageService;
use App\Support\Audit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

/**
 * Tugas kelas dan individu guru. Diekstrak dari GuruController
 * (anti-slop tahap 10) tanpa mengubah perilaku, route, maupun nama route.
 */
class TugasGuruController extends Controller
{
    use KelasAmpuan;

    // ==========================================
    // TUGAS KELAS (ROMBEL)
    // ==========================================
    public function tugasKelas(Request $request)
    {
        $kelas = $this->getKelasGuru();

        $query = Tugas::where('guru_id', auth()->id())->select(['tugas.id', 'tugas.guru_id', 'tugas.periode_id', 'tugas.judul', 'tugas.deskripsi', 'tugas.tipe_target', 'tugas.kelas_id', 'tugas.siswa_id', 'tugas.deadline', 'tugas.link', 'tugas.created_at', 'tugas.updated_at'])->selectRaw('CASE WHEN tugas.file_tugas IS NULL OR tugas.file_tugas = ? THEN 0 ELSE 1 END as ada_file', [''])
            ->where('tipe_target', 'kelas')
            ->with(['kelases', 'kelas']);

        if ($request->filled('kelas_id')) {
            $selectedKelas = $request->kelas_id;
            $query->where(function ($q) use ($selectedKelas) {
                $q->whereHas('kelases', function ($qk) use ($selectedKelas) {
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

        foreach ($request->kelas_ids as $kid) {
            $this->assertKelasAmpuan($kid);
        }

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
            $data['file_tugas'] = FileStorageService::upload($request->file('file_tugas'), 'tugas');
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

        $query = Tugas::where('guru_id', auth()->id())->select(['tugas.id', 'tugas.guru_id', 'tugas.periode_id', 'tugas.judul', 'tugas.deskripsi', 'tugas.tipe_target', 'tugas.kelas_id', 'tugas.siswa_id', 'tugas.deadline', 'tugas.link', 'tugas.created_at', 'tugas.updated_at'])->selectRaw('CASE WHEN tugas.file_tugas IS NULL OR tugas.file_tugas = ? THEN 0 ELSE 1 END as ada_file', [''])
            ->where('tipe_target', 'individu')
            ->with(['siswas.user', 'siswas.kelas', 'siswa.user', 'siswa.kelas']);

        if ($request->filled('kelas_id')) {
            $selectedKelas = $request->kelas_id;
            $query->where(function ($q) use ($selectedKelas) {
                $q->whereHas('siswas', function ($qs) use ($selectedKelas) {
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
            $data['file_tugas'] = FileStorageService::upload($request->file('file_tugas'), 'tugas');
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
            FileStorageService::delete($tugas->file_tugas, 'tugas');
        }

        $tugas->delete();
        Audit::catat('hapus_tugas', 'tugas', $id, 'Menghapus tugas');

        return back()->with('success', 'Tugas berhasil dihapus!');
    }
}
