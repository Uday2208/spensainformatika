@extends('layouts.app')
@section('title', 'Dashboard')
@section('page_title', 'Dashboard')
@section('content')

@if(session('success'))
<div class="mb-4 flex items-center gap-3 bg-emerald-50 border border-emerald-200 text-emerald-800 p-4 rounded-2xl shadow-xs">
    <p class="font-semibold text-sm">{{ session('success') }}</p>
</div>
@endif

@if($errors->any())
<div class="mb-4 flex items-start gap-3 bg-red-50 border border-red-200 text-red-800 p-4 rounded-2xl shadow-xs">
    <div class="flex-1">
        <strong class="block text-sm font-bold">Terjadi Kesalahan:</strong>
        <ul class="list-disc ml-5 text-xs text-red-700 mt-1">
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
</div>
@endif

{{-- ============================================================
     1. BANNER SAMBUTAN & STATUS AKADEMIK SISWA (HERO SECTION)
     ============================================================ --}}
<div class="sp-banner    p-5 sm:p-6 mb-6 relative overflow-hidden text-white">
    <div class="absolute inset-0 opacity-10 pointer-events-none">
        <div class="absolute -top-12 -right-12 w-64 h-64 bg-white rounded-full blur-2xl"></div>
    </div>
    
    <div class="relative z-10 flex flex-col md:flex-row items-start md:items-center justify-between gap-5">
        <!-- Identitas Siswa -->
        <div class="flex items-center gap-3 sm:gap-4 min-w-0">
            <img src="{{ auth()->user()->avatar_url }}" class="w-16 h-16 sm:w-20 sm:h-20 rounded-2xl object-cover border-2 border-amber-400/80 shadow-lg flex-shrink-0 bg-white/10" alt="{{ auth()->user()->name }}">
            <div>
                <div class="flex items-center gap-2 mb-1 flex-wrap">
                    <span class="px-2.5 py-0.5 rounded-lg bg-amber-400 text-amber-950 font-black text-[11px] shadow-xs">
                        Kelas {{ $siswa->kelas->nama_kelas ?? '-' }}
                    </span>
                    <span class="px-2.5 py-0.5 rounded-lg bg-white/10 text-blue-200 font-mono font-bold text-[11px] border border-white/10">
                        NIS: {{ $siswa->nis ?? '-' }}
                    </span>
                </div>
                <h1 class="text-lg sm:text-2xl font-black leading-tight">{{ auth()->user()->name }}</h1>
                <p class="text-blue-200 text-xs mt-1">Selamat datang di Portal Pembelajaran Digital Informatika Spensa.</p>
            </div>
        </div>

        <!-- Quick Summary Badges -->
        <div class="grid grid-cols-1 gap-2 sm:gap-3 w-full md:w-auto">
            <!-- Kehadiran -->
            <div class="bg-white/10 border border-white/15 rounded-lg p-2 sm:p-3 text-center flex-1 min-w-0">
                <span class="text-[10px] uppercase font-bold text-blue-200 block">Kehadiran</span>
                <span class="text-lg sm:text-xl font-black block mt-0.5 text-blue-300">
                    {{ number_format($persentaseHadir, 0) }}%
                </span>
                <span class="text-[9px] text-blue-200 font-bold block mt-0.5">
                    {{ $totalAbsen }} Hari
                </span>
            </div>

        </div>
    </div>

    <!-- Alert Ujian Aktif (Jika Ada) -->
    @if(isset($ujianAktifCount) && $ujianAktifCount > 0)
    <div class="mt-4 pt-3.5 border-t border-white/10 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3 bg-amber-400/15 border-amber-300/30 p-3 rounded-2xl">
        <div class="flex items-center gap-2.5">
            <span class="relative flex h-3 w-3 flex-shrink-0">
                <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-amber-400 opacity-75"></span>
                <span class="relative inline-flex rounded-full h-3 w-3 bg-amber-400"></span>
            </span>
            <p class="text-xs font-bold text-amber-200">
                Ada <span class="font-black text-amber-300">{{ $ujianAktifCount }} Ujian Harian</span> yang sedang aktif untuk kelasmu!
            </p>
        </div>
        <a href="{{ route('siswa.ujian.index') }}" class="px-4 py-1.5 bg-amber-400 hover:bg-amber-300 text-amber-950 font-black text-xs rounded-xl shadow-md transition-all active:scale-95 whitespace-nowrap">
            Masuk Ruang Ujian →
        </a>
    </div>
    @endif
</div>

<div class="bg-white rounded-3xl border border-slate-200 shadow-sm overflow-hidden mb-6">
    <div class="p-5 border-b border-slate-100">
        <h2 class="text-base sm:text-lg font-black text-slate-800">Akses Cepat</h2>
        <p class="text-xs text-slate-500 mt-0.5">Materi, tugas, ujian, dan kehadiranmu.</p>
    </div>
    <div class="p-4 sm:p-6 grid grid-cols-2 lg:grid-cols-4 gap-3">
        <a href="{{ route('siswa.materi') }}" class="p-4 rounded-2xl border border-slate-200 bg-slate-50/40 hover:bg-blue-50 font-bold text-sm text-slate-800 min-h-[44px] flex items-center">Materi Belajar</a>
        <a href="{{ route('siswa.tugas') }}" class="p-4 rounded-2xl border border-slate-200 bg-slate-50/40 hover:bg-blue-50 font-bold text-sm text-slate-800 min-h-[44px] flex items-center">Tugas</a>
        <a href="{{ route('siswa.ujian.index') }}" class="p-4 rounded-2xl border border-slate-200 bg-slate-50/40 hover:bg-blue-50 font-bold text-sm text-slate-800 min-h-[44px] flex items-center">Ujian</a>
        <a href="{{ route('siswa.kehadiran') }}" class="p-4 rounded-2xl border border-slate-200 bg-slate-50/40 hover:bg-blue-50 font-bold text-sm text-slate-800 min-h-[44px] flex items-center">Kehadiran Saya</a>
    </div>
</div>

@endsection
