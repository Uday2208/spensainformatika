<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\GuruDashboard;
use App\Http\Controllers\Concerns\GuruNilai;
use App\Http\Controllers\Concerns\GuruRekapAbsensi;
use App\Http\Controllers\Concerns\KelasAmpuan;
use App\Http\Controllers\Concerns\PresensiBersama;
use App\Http\Requests\HapusPresensiRequest;
use App\Http\Requests\StorePresensiRequest;
use App\Models\Absensi;
use App\Models\Siswa;
use App\Support\Audit;
use Carbon\Carbon;
use Illuminate\Http\Request;

class GuruController extends Controller
{
    use GuruDashboard;
    use GuruNilai;
    use GuruRekapAbsensi;
    use KelasAmpuan;
    use PresensiBersama;

    public function absensi(Request $request)
    {
        $kelas = $this->getKelasGuru();
        $tanggal = $request->tanggal ?? date('Y-m-d');
        $kelas_id = $request->kelas_id;

        // Validasi: pastikan kelas yang diminta termasuk kelas yang diampu guru
        if ($kelas_id && ! $kelas->contains('id', $kelas_id)) {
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

    public function storeAbsensi(StorePresensiRequest $request)
    {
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

    public function destroyAbsensiByDate(HapusPresensiRequest $request)
    {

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

        return back()->with('success', "Berhasil menghapus $count data kehadiran pada tanggal ".Carbon::parse($tanggal)->translatedFormat('d F Y').'!');
    }
}
