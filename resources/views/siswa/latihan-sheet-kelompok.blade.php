@extends('layouts.app')
@section('title', $judul)
@section('page_title', 'Latihan Sheet')
@section('content')

<div class="max-w-3xl mx-auto bg-[#FFFBE8] border border-[#DDE4D6] rounded-md overflow-hidden">
    <div class="bg-[#17663B] text-white px-5 py-5 sm:px-7 border-b-4 border-[#E8C547]">
        <p class="text-[12px] font-bold uppercase tracking-[0.14em] text-blue-200">Latihan Sheet</p>
        <h1 class="sp-serif text-2xl sm:text-3xl font-semibold mt-2">{{ $judul }}</h1>
        <p class="text-blue-100 text-sm mt-1">Progresmu: {{ $selesai }} dari {{ count($soals) }} soal selesai.</p>
        <div class="mt-3 h-3 max-w-sm overflow-hidden rounded-full bg-white/25" role="img" aria-label="Progres {{ count($soals) ? round($selesai / count($soals) * 100) : 0 }} persen">
            <div class="sp-progres-isi h-full rounded-full bg-[#E8C547]" data-bar-persen="{{ count($soals) ? round($selesai / count($soals) * 100) : 0 }}"></div>
        </div>
    </div>

    <div class="px-5 sm:px-7">
        @foreach($soals as $i => $soal)
        <a href="{{ url('/app/latihan-sheet/' . $soal['kode']) }}"
           class="sp-kartu flex min-h-[64px] items-center justify-between gap-4 py-4 border-b border-[#DDE4D6] focus-visible:outline focus-visible:outline-2 focus-visible:outline-[#A84B0B]">
            <span>
                <span class="block text-[12px] font-bold uppercase tracking-[0.12em] text-[#A84B0B]">
                    Soal {{ $i + 1 }} · {{ $soal['tingkat'] }}@if($soal['fungsi']) · {{ $soal['fungsi'] }}@endif
                </span>
                <span class="sp-serif block text-lg font-semibold text-[#17663B] mt-0.5">{{ $soal['judul'] }}</span>
            </span>
            @if(!empty($progres[$soal['kode']]))
            <span class="sp-lencana shrink-0 rounded-md bg-emerald-700 px-3 py-1.5 text-xs font-bold text-white">✓ Selesai</span>
            @else
            <span class="shrink-0 text-2xl text-[#17663B]" aria-hidden="true">›</span>
            @endif
        </a>
        @endforeach

        <a href="{{ url('/app/latihan-sheet') }}"
           class="my-6 flex min-h-[52px] items-center justify-center rounded-md border border-[#CBD8C4] bg-white px-4 font-bold text-[#17663B]">
            Kembali ke Kelompok Latihan
        </a>
    </div>
</div>
@endsection
