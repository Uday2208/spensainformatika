@extends('layouts.app')
@section('title', $judul)
@section('page_title', 'Latihan Sheet')
@section('content')

<div class="max-w-3xl mx-auto bg-[#faf8f3] border border-[#e3ddd0] rounded-md overflow-hidden">
    <div class="bg-[#173a63] text-white px-5 py-5 sm:px-7 border-b-4 border-[#d9a441]">
        <p class="text-[11px] font-bold uppercase tracking-[0.14em] text-blue-200">Latihan Sheet</p>
        <h1 class="sp-serif text-2xl sm:text-3xl font-semibold mt-2">{{ $judul }}</h1>
        <p class="text-blue-100 text-sm mt-1">Progresmu: {{ $selesai }} dari {{ count($soals) }} soal selesai.</p>
    </div>

    <div class="px-5 sm:px-7">
        @foreach($soals as $i => $soal)
        <a href="{{ url('/app/latihan-sheet/' . $soal['kode']) }}"
           class="flex min-h-[64px] items-center justify-between gap-4 py-4 border-b border-[#e3ddd0] focus-visible:outline focus-visible:outline-2 focus-visible:outline-[#8a5708]">
            <span>
                <span class="block text-[11px] font-bold uppercase tracking-[0.12em] text-[#8a5708]">
                    Soal {{ $i + 1 }} · {{ $soal['tingkat'] }}@if($soal['fungsi']) · {{ $soal['fungsi'] }}@endif
                </span>
                <span class="sp-serif block text-lg font-semibold text-[#173a63] mt-0.5">{{ $soal['judul'] }}</span>
            </span>
            @if(!empty($progres[$soal['kode']]))
            <span class="shrink-0 rounded-md bg-emerald-700 px-3 py-1.5 text-xs font-bold text-white">Selesai</span>
            @else
            <span class="shrink-0 text-2xl text-[#173a63]" aria-hidden="true">›</span>
            @endif
        </a>
        @endforeach

        <a href="{{ url('/app/latihan-sheet') }}"
           class="my-6 flex min-h-[52px] items-center justify-center rounded-md border border-[#d8d2c4] bg-white px-4 font-bold text-[#173a63]">
            Kembali ke Kelompok Latihan
        </a>
    </div>
</div>
@endsection
