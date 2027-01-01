<?php

namespace App\Http\Controllers\Concerns;

use App\Models\Absensi;
use App\Models\PeriodeAkademik;
use App\Models\Siswa;
use Carbon\Carbon;

/**
 * Presensi bersama guru mapel dan wali kelas. Diekstrak dari
 * GuruController (anti-slop tahap 7) tanpa mengubah perilaku.
 */
trait PresensiBersama
{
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
        if (! $upsertData) {
            return ['tersimpan' => 0, 'dilewati' => $dilewati];
        }
        Absensi::upsert(
            $upsertData,
            $adaSumber ? ['siswa_id', 'tanggal', 'sumber'] : ['siswa_id', 'tanggal'],
            $adaSumber
                ? ['status', 'periode_id', 'kelas_id', 'guru_id', 'updated_at']
                : ['status', 'periode_id', 'updated_at']
        );

        return ['tersimpan' => count($upsertData), 'dilewati' => $dilewati];
    }

    protected function hitungPresensi($siswas, $periode_id): array
    {
        $detail = [];
        foreach ($siswas as $siswa) {
            $perStatus = ['hadir' => [], 'sakit' => [], 'izin' => [], 'dispen' => [], 'alpha' => []];
            $perTanggal = [];
            foreach ($siswa->absensis as $a) {
                if ($periode_id && (int) $a->periode_id !== (int) $periode_id) {
                    continue;
                }
                $tgl = Carbon::parse($a->tanggal)->format('Y-m-d');
                if (isset($perStatus[$a->status])) {
                    $perStatus[$a->status][$tgl] = true;
                }
                $perTanggal[$tgl] = $a->status;
            }
            $siswa->hadir_count = count($perStatus['hadir']);
            $siswa->sakit_count = count($perStatus['sakit']);
            $siswa->izin_count = count($perStatus['izin']);
            $siswa->dispen_count = count($perStatus['dispen']);
            $siswa->alpha_count = count($perStatus['alpha']);
            $fmt = fn ($set) => collect(array_keys($set))->sort()
                ->map(fn ($t) => Carbon::parse($t)->locale('id')->translatedFormat('l, d F Y'))->values()->all();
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
}
