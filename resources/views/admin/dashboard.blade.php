@extends('layouts.app')
@section('title', 'Beranda Admin')
@section('page_title', 'Beranda Admin')

@section('content')

{{-- SAMBUTAN RINGKAS --}}
<div class="sp-banner sp-dash-banner relative overflow-hidden rounded-xl shadow-none p-5 mb-4">
    <div class="relative flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
        <div class="flex items-center gap-4">
            @include('partials.robot-kapur', ['kelas' => 'w-14 h-14 shrink-0', 'gerak' => 'sambut'])
            <div class="min-w-0">
                <h2 class="text-white font-bold text-xl leading-tight">Selamat Datang, {{ auth()->user()->name ?? 'Administrator' }}!</h2>
                <p class="text-blue-200 text-xs sm:text-sm mt-0.5">{{ \Carbon\Carbon::now()->locale('id')->translatedFormat('l, d F Y') }}</p>
            </div>
        </div>
        <a href="{{ url('/app/admin/pengaturan') }}"
           class="inline-flex items-center justify-center p-2.5 bg-white/10 hover:bg-white/20 text-white rounded-xl border border-white/15 transition-colors shadow-none"
           title="Pengaturan Web" aria-label="Pengaturan Web">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"></path>
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
            </svg>
        </a>
    </div>
</div>

{{-- TUGAS HARI INI: satu fokus besar, dari status presensi yang sudah ada --}}
<section class="{{ $sudahDiabsen ? 'bg-emerald-50 border-emerald-200' : 'bg-amber-50 border-amber-200' }} border rounded-xl shadow-none p-5 sm:p-6 mb-4" aria-label="Tugas hari ini">
    <div class="flex flex-col sm:flex-row sm:items-center gap-4">
        <div class="flex-1 min-w-0">
            @if($sudahDiabsen)
                <h2 class="text-2xl sm:text-3xl font-black text-slate-800 leading-tight mt-1">Presensi hari ini sudah tercatat</h2>
                <p class="text-sm text-slate-500 mt-1.5">Hadir {{ $hadirHariIni }} &middot; Sakit/Ijin {{ $sakitHariIni + $izinHariIni }} &middot; Alpa {{ $alphaHariIni }} &middot; Ujian aktif {{ $ujianAktif }}</p>
            @else
                <h2 class="text-2xl sm:text-3xl font-black text-slate-800 leading-tight mt-1">Presensi hari ini belum tercatat</h2>
                <p class="text-sm text-slate-500 mt-1.5">Belum ada data kehadiran masuk hari ini. Periksa guru yang bertugas mencatat presensi kelas.</p>
            @endif
        </div>
        <a href="{{ url('/app/admin/data-guru') }}"
           class="flex w-full sm:w-auto justify-center items-center gap-2 bg-amber-400 hover:bg-amber-300 text-amber-900 font-black text-base px-6 min-h-[52px] py-3 rounded-xl border border-amber-500/40 shadow-none transition-colors active:scale-95 flex-shrink-0">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"></path>
            </svg>
            Kelola Guru
        </a>
    </div>
</section>

{{-- STATISTIK: satu baris ringkas --}}
<div class="sp-stat-strip bg-white border border-slate-200 rounded-xl shadow-none mb-6" aria-label="Statistik sekolah">
    <div class="p-3">
        <p class="text-[12px] font-bold text-slate-500">Total Guru</p>
        <p class="text-xl font-black text-slate-800 leading-tight">{{ $totalGuru }}</p>
        <p class="text-[12px] text-slate-500 font-semibold">Pengajar aktif</p>
    </div>
    <div class="p-3">
        <p class="text-[12px] font-bold text-slate-500">Total Siswa</p>
        <p class="text-xl font-black text-slate-800 leading-tight">{{ $totalSiswa }}</p>
        <p class="text-[12px] text-slate-500 font-semibold">Siswa terdaftar</p>
    </div>
    <div class="p-3">
        <p class="text-[12px] font-bold text-slate-500">Total Kelas</p>
        <p class="text-xl font-black text-slate-800 leading-tight">{{ $totalKelas }}</p>
        <p class="text-[12px] text-slate-500 font-semibold">Rombel belajar</p>
    </div>
    <div class="p-3">
        <p class="text-[12px] font-bold text-slate-500">Hadir Hari Ini</p>
        <p class="text-xl font-black text-slate-800 leading-tight">{{ $hadirHariIni }}</p>
        <p class="text-[12px] text-slate-500 font-semibold">Siswa di kelas</p>
    </div>
    <div class="p-3">
        <p class="text-[12px] font-bold text-slate-500">Sakit / Ijin</p>
        <p class="text-xl font-black text-slate-800 leading-tight">{{ $sakitHariIni + $izinHariIni }}</p>
        <p class="text-[12px] text-slate-500 font-semibold">S: {{ $sakitHariIni }} | I: {{ $izinHariIni }}</p>
    </div>
    <div class="p-3">
        <p class="text-[12px] font-bold text-slate-500">Alpa Hari Ini</p>
        <p class="text-xl font-black text-slate-800 leading-tight">{{ $alphaHariIni }}</p>
        <p class="text-[12px] text-slate-500 font-semibold">Tanpa keterangan</p>
    </div>
    <div class="p-3">
        <p class="text-[12px] font-bold text-slate-800">Status Presensi</p>
        <p class="text-xl font-black text-slate-800 leading-tight">{{ $sudahDiabsen ? 'Sudah' : 'Belum' }}</p>
        <p class="text-[12px] text-slate-800 font-semibold">{{ $sudahDiabsen ? 'Diabsen hari ini' : 'Belum ada data' }}</p>
    </div>
    <div class="p-3">
        <p class="text-[12px] font-bold text-slate-500">Ujian Aktif</p>
        <p class="text-xl font-black text-slate-800 leading-tight">{{ $ujianAktif }}</p>
        <p class="text-[12px] text-slate-500 font-semibold">Sedang berjalan</p>
    </div>
</div>

{{-- ============================================================
     MAIN DASHBOARD CONTENT: CHART & SIDE SECTIONS
     ============================================================ --}}
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-6">
    
    {{-- LEFT / MAIN COLUMN (2 cols): CHART & QUICK ACTIONS --}}
    <div class="lg:col-span-2 space-y-6">
        
        {{-- Chart.js Line Chart: Kehadiran 7 Hari Terakhir --}}
        <div class="bg-white rounded-xl border border-slate-200 shadow-none p-5 sm:p-6">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 mb-4 pb-3 border-b border-slate-100">
                <div>
                    <h3 class="font-bold text-slate-800 text-base flex items-center gap-2">
                        <span class="w-2 h-2 rounded-full bg-blue-600"></span>
                        Tren Kehadiran Siswa (7 Hari Terakhir)
                    </h3>
                    <p class="text-xs text-slate-500 mt-0.5">Persentase rata-rata kehadiran harian siswa</p>
                </div>
                <div class="inline-flex items-center gap-2 px-3 py-1 bg-blue-50 text-slate-500 text-xs font-semibold rounded-lg self-start sm:self-auto">
                    <svg class="w-3.5 h-3.5 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"></path>
                    </svg>
                    Grafik Garis
                </div>
            </div>
            
            @if(collect($chartData ?? [])->sum() > 0)
            <div class="h-64 relative">
                <canvas id="chartKehadiran"></canvas>
            </div>
            @else
            <div class="py-4 text-center">@include('partials.robot-kapur', ['kelas' => 'w-12 h-12 mx-auto', 'gerak' => 'kosong'])<p class="text-sm text-slate-500 mt-1">Belum ada data kehadiran 7 hari terakhir.</p></div>
            @endif
        </div>

        {{-- Quick Links to Admin Pages --}}
        <div class="bg-white rounded-xl border border-slate-200 shadow-none p-5 sm:p-6">
            <h3 class="font-bold text-slate-800 text-base mb-4 flex items-center gap-2">
                <span class="w-2 h-2 rounded-full bg-amber-500"></span>
                Akses Cepat
            </h3>
            
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                {{-- Quick Link: Data Guru --}}
                <a href="{{ url('/app/admin/data-guru') }}"
                   class="flex items-center gap-3.5 p-3.5 border border-slate-200 rounded-xl hover:bg-blue-50/70 hover:border-blue-300 transition-all group">
                    <div class="w-10 h-10 bg-blue-100 text-slate-500 rounded-xl flex items-center justify-center flex-shrink-0 group-hover:bg-blue-600 group-hover:text-white transition-colors shadow-none">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5.121 17.804A13.937 13.937 0 0112 16c2.5 0 4.847.655 6.879 1.804M15 10a3 3 0 11-6 0 3 3 0 016 0zm6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                        </svg>
                    </div>
                    <div class="min-w-0 flex-1">
                        <h4 class="font-bold text-sm text-slate-500 group-hover:text-slate-500 transition-colors">Data Guru</h4>
                        <p class="text-xs text-slate-500 truncate">Kelola akun, tambah, & reset password</p>
                    </div>
                    <svg class="w-4 h-4 text-slate-500 group-hover:text-slate-500 group-hover:translate-x-0.5 transition-all" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path>
                    </svg>
                </a>

                {{-- Quick Link: Data Siswa --}}
                <a href="{{ url('/app/admin/data-siswa') }}"
                   class="flex items-center gap-3.5 p-3.5 border border-slate-200 rounded-xl hover:bg-indigo-50/70 hover:border-indigo-300 transition-all group">
                    <div class="w-10 h-10 bg-indigo-100 text-slate-500 rounded-xl flex items-center justify-center flex-shrink-0 group-hover:bg-indigo-600 group-hover:text-white transition-colors shadow-none">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"></path>
                        </svg>
                    </div>
                    <div class="min-w-0 flex-1">
                        <h4 class="font-bold text-sm text-slate-500 group-hover:text-slate-500 transition-colors">Data Siswa</h4>
                        <p class="text-xs text-slate-500 truncate">Impor CSV & manajemen akun siswa</p>
                    </div>
                    <svg class="w-4 h-4 text-slate-500 group-hover:text-slate-500 group-hover:translate-x-0.5 transition-all" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path>
                    </svg>
                </a>
            </div>
        </div>

    </div>

    {{-- RIGHT COLUMN (1 col): 5 MOST RECENT GURU LIST --}}
    <div class="space-y-6">
        <div class="bg-white rounded-xl border border-slate-200 shadow-none p-5 sm:p-6 flex flex-col h-full">
            <div class="flex items-center justify-between pb-3 mb-4 border-b border-slate-100">
                <div>
                    <h3 class="font-bold text-slate-800 text-base flex items-center gap-2">
                        <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                        Guru Terbaru
                    </h3>
                    <p class="text-xs text-slate-500 mt-0.5">5 akun guru terakhir ditambahkan</p>
                </div>
                <a href="{{ url('/app/admin/data-guru') }}"
                   class="text-xs font-bold text-slate-500 hover:text-slate-500 transition-colors">
                    Lihat Semua &rarr;
                </a>
            </div>

            <div class="flex-1 space-y-3">
                @forelse($guruList as $guru)
                    <div class="flex items-center justify-between p-3 rounded-xl bg-slate-50 hover:bg-blue-50/60 border border-slate-100 transition-colors">
                        <div class="flex items-center gap-3 min-w-0">
                            <div class="w-10 h-10 rounded-full sp-solid-blue text-white font-bold text-sm flex items-center justify-center flex-shrink-0 shadow-none">
                                {{ strtoupper(substr($guru->name, 0, 1)) }}
                            </div>
                            <div class="min-w-0">
                                <h4 class="font-bold text-xs sm:text-sm text-slate-500 truncate" title="{{ $guru->name }}">
                                    {{ $guru->name }}
                                </h4>
                                <p class="text-[12px] text-slate-500 truncate flex items-center gap-1 font-mono">
                                    <span>&#64;{{ $guru->username }}</span>
                                </p>
                            </div>
                        </div>
                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[12px] font-bold bg-blue-100 text-slate-500 flex-shrink-0 ml-2">
                            Guru
                        </span>
                    </div>
                @empty
                    <div class="py-8 text-center text-slate-500">
                        <div class="w-12 h-12 mx-auto mb-2 rounded-xl bg-slate-100 text-slate-500 flex items-center justify-center">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"></path>
                            </svg>
                        </div>
                        <p class="text-xs font-semibold text-slate-500">Belum ada akun guru</p>
                        <p class="text-[12px] text-slate-500 mt-0.5">Tambahkan guru dari menu Data Guru.</p>
                        <a href="{{ url('/app/admin/data-guru') }}" class="inline-block mt-3 px-3 py-1.5 bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold rounded-lg transition-colors">
                            + Tambah Guru
                        </a>
                    </div>
                @endforelse
            </div>

            <div class="mt-4 pt-4 border-t border-slate-100">
                <a href="{{ url('/app/admin/data-guru') }}"
                   class="w-full flex items-center justify-center gap-2 px-4 py-2.5 bg-slate-100 hover:bg-blue-50 text-slate-500 hover:text-slate-500 font-bold text-xs rounded-xl border border-slate-200 transition-colors">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path>
                    </svg>
                    Tambah / Kelola Guru
                </a>
            </div>
        </div>
    </div>

</div>

{{-- ============================================================
     CHART.JS SCRIPT INITIALIZATION
     ============================================================ --}}
@php $chartConfig = ['labels' => $chartLabels ?? [], 'data' => $chartData ?? []]; @endphp
<script type="application/json" id="chart-config">@json($chartConfig)</script>

@endsection
