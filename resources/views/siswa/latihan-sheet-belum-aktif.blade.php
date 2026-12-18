@extends('layouts.app')
@section('title', 'Latihan Sheet')
@section('page_title', 'Latihan Sheet')
@section('content')

<div class="max-w-3xl mx-auto bg-[#faf8f3] border border-[#e3ddd0] rounded-md overflow-hidden">
    <div class="bg-[#173a63] text-white px-5 py-5 sm:px-7 border-b-4 border-[#d9a441]">
        <p class="text-[11px] font-bold uppercase tracking-[0.14em] text-blue-200">SMPN 1 Sumedang · Informatika</p>
        <h1 class="sp-serif text-2xl sm:text-3xl font-semibold mt-2">Latihan Sheet</h1>
    </div>
    <div class="px-5 sm:px-7 py-7">
        <p class="sp-serif text-xl font-semibold text-[#173a63]">{{ $pesan }}</p>
        <p class="mt-2 text-sm leading-relaxed text-[#5d6b7a]">Tidak apa-apa, ini bukan kesalahanmu. Latihan akan muncul di sini setelah gurumu mengaktifkannya untuk kelasmu.</p>
        <a href="{{ url('/app/dashboard-siswa') }}"
           class="mt-6 flex min-h-[52px] items-center justify-center rounded-md bg-[#173a63] px-5 py-3 text-base font-bold text-white focus-visible:outline focus-visible:outline-2 focus-visible:outline-[#8a5708]">
            Kembali ke Beranda
        </a>
    </div>
</div>
@endsection
