<?php

namespace App\Http\Controllers\Concerns;

use App\Models\Absensi;
use App\Models\PeriodeAkademik;
use App\Models\Siswa;

trait GuruDashboard
{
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

}
