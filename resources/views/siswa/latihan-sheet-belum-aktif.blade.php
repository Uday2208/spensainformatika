@extends('layouts.app')
@section('title', 'Latihan Sheet')
@section('page_title', 'Latihan Sheet')
@section('content')

<div class="max-w-3xl mx-auto bg-[#FFFBE8] border border-[#DDE4D6] rounded-md overflow-hidden">
    <div class="bg-[#17663B] text-white px-5 py-5 sm:px-7 border-b-4 border-[#E8C547]">
        <p class="text-[11px] font-bold uppercase tracking-[0.14em] text-blue-200">SMPN 1 Sumedang · Informatika</p>
        <h1 class="sp-serif text-2xl sm:text-3xl font-semibold mt-2">Latihan Sheet</h1>
    </div>
    <div class="px-5 sm:px-7 py-7">
        @include('partials.robot-kapur', ['kelas' => 'sp-kosong-ikon h-16 w-16'])
        <p class="sp-serif mt-2 text-xl font-semibold text-[#17663B]">{{ $pesan }}</p>
        <p class="mt-2 text-sm leading-relaxed text-[#52665A]">Tidak apa-apa, ini bukan kesalahanmu. Latihan akan muncul di sini setelah gurumu mengaktifkannya untuk kelasmu.</p>
        <a href="{{ url('/app/dashboard-siswa') }}"
           class="mt-6 flex min-h-[52px] items-center justify-center rounded-md bg-[#17663B] px-5 py-3 text-base font-bold text-white focus-visible:outline focus-visible:outline-2 focus-visible:outline-[#A84B0B]">
            Kembali ke Beranda
        </a>
    </div>
</div>
@endsection
