@extends('layouts.app')
@section('title', 'Beranda Guru')
@section('page_title', 'Dashboard')
@section('content')

{{-- HEADER SELAMAT DATANG (ringkas; aksi utama ada di Tugas Hari Ini) --}}
<div class="sp-banner sp-dash-banner relative overflow-hidden rounded-xl shadow-none p-5 mb-4">
    <div class="relative flex items-center gap-4">
        <div class="w-12 h-12 bg-amber-400 rounded-xl flex items-center justify-center shadow-none flex-shrink-0">
            <svg class="w-7 h-7 text-amber-900" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"></path></svg>
        </div>
        <div class="flex-1 min-w-0">
            <h2 class="text-white font-bold text-xl leading-tight">Selamat Datang, {{ auth()->user()->name ?? 'Guru' }}!</h2>
            <p class="text-blue-200 text-sm mt-0.5">{{ \Carbon\Carbon::now()->locale('id')->translatedFormat('l, d F Y') }}</p>
        </div>
    </div>
</div>

{{-- TUGAS HARI INI: satu fokus besar, dari status absensi yang sudah ada --}}
@if($sudahDiabsen == 0)
<section class="bg-amber-50 border border-amber-200 rounded-xl shadow-none p-5 sm:p-6 mb-4" aria-label="Tugas hari ini">
    <div class="flex flex-col sm:flex-row sm:items-center gap-4">
        <div class="flex-1 min-w-0">
            <p class="text-xs font-black uppercase tracking-widest text-amber-700">Tugas Hari Ini</p>
            <h2 class="text-2xl sm:text-3xl font-black text-slate-800 leading-tight mt-1">Catat presensi kelas hari ini</h2>
            <p class="text-sm text-slate-600 mt-1.5">Belum ada presensi hari ini. Rekam kehadiran siswa sekarang lewat menu Presensi Kelas.</p>
        </div>
        <a href="{{ url('/app/absensi') }}"
           class="flex w-full sm:w-auto justify-center items-center gap-2 bg-amber-400 hover:bg-amber-300 text-amber-900 font-black text-base px-6 min-h-[52px] py-3 rounded-xl border border-amber-500/40 shadow-none transition-colors active:scale-95 flex-shrink-0">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M13 10V3L4 14h7v7l9-11h-7z"></path></svg>
            Input Presensi Sekarang
        </a>
    </div>
</section>
@else
<section class="bg-emerald-50 border border-emerald-200 rounded-xl shadow-none p-5 sm:p-6 mb-4" aria-label="Tugas hari ini">
    <div class="flex flex-col sm:flex-row sm:items-center gap-4">
        <div class="flex-1 min-w-0">
            <p class="text-xs font-black uppercase tracking-widest text-emerald-700">Tugas Hari Ini</p>
            <h2 class="text-2xl sm:text-3xl font-black text-slate-800 leading-tight mt-1">Presensi hari ini sudah direkam</h2>
            <p class="text-sm text-slate-600 mt-1.5">{{ $sudahDiabsen }} data tercatat &mdash; Hadir: {{ $hadirHariIni }}, Sakit: {{ $sakitHariIni }}, Ijin: {{ $izinHariIni }}, Alpa: {{ $alphaHariIni }}</p>
        </div>
        <a href="{{ url('/app/absensi') }}"
           class="flex w-full sm:w-auto justify-center items-center gap-2 bg-emerald-600 hover:bg-emerald-700 text-white font-black text-base px-6 min-h-[52px] py-3 rounded-xl border border-emerald-700 shadow-none transition-colors active:scale-95 flex-shrink-0">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"></path></svg>
            Edit / Tambah Presensi
        </a>
    </div>
</section>
@endif

{{-- STATISTIK: satu baris ringkas --}}
<div class="sp-stat-strip bg-white border border-slate-200 rounded-xl shadow-none mb-6" aria-label="Statistik kelas">
    <div class="p-3.5">
        <p class="text-[12px] font-bold text-slate-400 uppercase tracking-wide">Total Siswa</p>
        <p class="text-xl font-black text-slate-800 leading-tight">{{ $totalSiswa }}</p>
    </div>
    <div class="p-3.5">
        <p class="text-[12px] font-bold text-slate-400 uppercase tracking-wide">Total Kelas</p>
        <p class="text-xl font-black text-slate-800 leading-tight">{{ $totalKelas }}</p>
    </div>
    <div class="p-3.5 bg-emerald-50">
        <p class="text-[12px] font-bold text-emerald-600 uppercase tracking-wide">Hadir Hari Ini</p>
        <p class="text-xl font-black text-emerald-700 leading-tight">{{ $hadirHariIni }}</p>
    </div>
    <div class="p-3.5 bg-amber-50">
        <p class="text-[12px] font-bold text-amber-600 uppercase tracking-wide">Sakit/Ijin</p>
        <p class="text-xl font-black text-amber-700 leading-tight">{{ $sakitHariIni + $izinHariIni }}</p>
    </div>
    <div class="p-3.5 bg-red-50">
        <p class="text-[12px] font-bold text-red-600 uppercase tracking-wide">Alpa Hari Ini</p>
        <p class="text-xl font-black text-red-700 leading-tight">{{ $alphaHariIni }}</p>
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
    {{-- CHART KEHADIRAN 7 HARI --}}
    <div class="lg:col-span-2 bg-white rounded-xl border border-slate-200 shadow-none p-5">
        <h3 class="font-bold text-slate-700 text-sm mb-1">Grafik Kehadiran 7 Hari Terakhir</h3>@if(collect($chartData)->sum()==0)<p class="text-xs font-semibold text-[#52665A] mb-3">Belum ada data presensi 7 hari terakhir, grafik akan terisi setelah presensi dicatat.</p>@endif
        <div class="h-56">
            <canvas id="absensiChart"></canvas>
        </div>
        @if(collect($chartData)->sum()==0)
        <div class="mt-3 flex flex-wrap gap-2">
            <a href="{{ url('/app/absensi') }}" class="inline-flex min-h-[44px] items-center rounded-xl bg-[#17663B] px-4 text-xs font-bold text-white">Langkah berikutnya: catat presensi</a>
            <a href="{{ url('/app/daftar-nilai') }}" class="inline-flex min-h-[44px] items-center rounded-xl border border-[#CBD8C4] px-4 text-xs font-bold text-[#17663B]">Buka Daftar Nilai</a>
        </div>
        @endif
    </div>

    {{-- QUICK ACCESS --}}
    <div class="bg-white rounded-xl border border-slate-200 shadow-none p-5">
        <h3 class="font-bold text-slate-700 text-sm mb-4"> Akses Cepat</h3>
        <div class="grid grid-cols-2 gap-2">
            {{-- Presensi Kelas (unggulan) --}}
            <a href="{{ url('/app/absensi') }}"
               class="col-span-2 flex items-center gap-3 p-3 sp-solid-warm border-2 border-amber-300 rounded-xl hover:border-amber-400 transition-all group">
                <div class="w-9 h-9 bg-amber-400 rounded-xl flex items-center justify-center flex-shrink-0 group-hover:bg-amber-500 transition-colors">
                    <svg class="w-5 h-5 text-amber-900" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"></path></svg>
                </div>
                <div>
                    <h4 class="font-black text-sm text-amber-900">Presensi Kelas</h4>
                    <p class="text-[12px] text-amber-700">Catat kehadiran siswa hari ini</p>
                </div>
            </a>


            <a href="{{ url('/app/ujian') }}" class="flex flex-col p-3 border border-slate-200 rounded-xl hover:bg-indigo-50 hover:border-indigo-300 transition-colors group">
                <div class="w-7 h-7 bg-indigo-100 rounded-lg flex items-center justify-center mb-2 group-hover:bg-indigo-500 transition-colors">
                    <svg class="w-4 h-4 text-indigo-600 group-hover:text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"></path></svg>
                </div>
                <h4 class="font-bold text-xs text-slate-800">Ujian CBT</h4>
                <p class="text-[12px] text-slate-400 mt-0.5">Buat & kelola ujian</p>
            </a>

            <a href="{{ url('/app/nilai') }}" class="flex flex-col p-3 border border-slate-200 rounded-xl hover:bg-orange-50 hover:border-orange-300 transition-colors group">
                <div class="w-7 h-7 bg-orange-100 rounded-lg flex items-center justify-center mb-2 group-hover:bg-orange-500 transition-colors">
                    <svg class="w-4 h-4 text-orange-600 group-hover:text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                </div>
                <h4 class="font-bold text-xs text-slate-800">Input Nilai</h4>
                <p class="text-[12px] text-slate-400 mt-0.5">Tugas, Quiz, Proyek</p>
            </a>

            <a href="{{ url('/app/rekap-absensi') }}" class="flex flex-col p-3 border border-slate-200 rounded-xl hover:bg-teal-50 hover:border-teal-300 transition-colors group">
                <div class="w-7 h-7 bg-teal-100 rounded-lg flex items-center justify-center mb-2 group-hover:bg-teal-500 transition-colors">
                    <svg class="w-4 h-4 text-teal-600 group-hover:text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                </div>
                <h4 class="font-bold text-xs text-slate-800">Rekap Presensi</h4>
                <p class="text-[12px] text-slate-400 mt-0.5">Laporan Presensi</p>
            </a>

            <a href="{{ url('/app/rekap-jurnal') }}" class="flex flex-col p-3 border border-slate-200 rounded-xl hover:bg-emerald-50 hover:border-emerald-300 transition-colors group">
                <div class="w-7 h-7 bg-emerald-100 rounded-lg flex items-center justify-center mb-2 group-hover:bg-emerald-500 transition-colors">
                    <svg class="w-4 h-4 text-emerald-600 group-hover:text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"></path></svg>
                </div>
                <h4 class="font-bold text-xs text-slate-800">Jurnal Mengajar</h4>
                <p class="text-[12px] text-slate-400 mt-0.5">Rekap agenda kelas</p>
            </a>
        </div>
    </div>
</div>
<script type="application/json" id="guru-chart-config">@json(['labels' => $chartLabels, 'data' => $chartData])</script>

@endsection
