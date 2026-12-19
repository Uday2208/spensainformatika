@extends('layouts.app')
@section('title', 'Hasil Ujian')
@section('page_title', 'Hasil Ujian')
@section('content')

@if(session('success'))
<div data-sp-sukses class="mb-4 bg-green-100 text-green-800 p-3 rounded text-sm border border-green-200 shadow-sm">
    {{ session('success') }}
</div>
@endif

<div class="max-w-md mx-auto bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden p-6 text-center">
    
    <!-- Icon/Illustration -->
    <div data-sp-sukses class="sp-kosong-ikon w-20 h-20 bg-blue-50 border border-blue-100 rounded-full flex items-center justify-center mx-auto mb-5 shadow-inner">
        <svg class="w-10 h-10 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
    </div>

    <h2 class="text-xl font-black text-slate-800 mb-1">Ujian Selesai Dikirim!</h2>
    <p class="text-xs text-slate-500 mb-5">Terima kasih telah menyelesaikan ujian ini dengan jujur.</p>

    <!-- Details Card -->
    <div class="bg-slate-50 rounded-xl border border-slate-200 p-4 text-left mb-6 space-y-2.5">
        <div class="flex justify-between text-xs">
            <span class="text-slate-400 font-semibold">Nama Ujian:</span>
            <span class="font-extrabold text-slate-700 text-right max-w-[200px] truncate">{{ $ujian->judul }}</span>
        </div>
        <div class="flex justify-between text-xs">
            <span class="text-slate-400 font-semibold">Materi / Bab:</span>
            <span class="font-bold text-slate-700">{{ $ujian->bab }}</span>
        </div>
        <div class="flex justify-between text-xs">
            <span class="text-slate-400 font-semibold">Tanggal Pelaksanaan:</span>
            <span class="font-medium text-slate-600">{{ \Carbon\Carbon::parse($ujian->tanggal)->translatedFormat('d F Y') }}</span>
        </div>
        <div class="flex justify-between text-xs">
            <span class="text-slate-400 font-semibold">Waktu Pengumpulan:</span>
            <span class="font-mono text-slate-600">{{ $hasil->finished_at ? \Carbon\Carbon::parse($hasil->finished_at)->translatedFormat('d M H:i') : '-' }}</span>
        </div>
    </div>

    <!-- Back Button -->
    <a href="{{ route('siswa.ujian.index') }}" class="block w-full text-center bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold py-3 rounded-xl border border-slate-200 transition-all active:scale-[0.98] text-sm min-h-[44px] flex items-center justify-center">
        Kembali ke Ujian
    </a>
</div>

@endsection
