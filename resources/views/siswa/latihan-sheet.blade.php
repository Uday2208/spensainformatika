@extends('layouts.app')
@section('title', 'Latihan Sheet')
@section('page_title', 'Latihan Sheet')
@section('content')

<div class="max-w-3xl mx-auto bg-[#FFFBE8] border border-[#DDE4D6] rounded-md overflow-hidden">
    <div class="bg-[#17663B] text-white px-5 py-5 sm:px-7 border-b-4 border-[#E8C547]">
        <p class="text-[12px] font-bold uppercase tracking-[0.14em] text-blue-200">SMPN 1 Sumedang · Informatika</p>
        <h1 class="sp-serif text-2xl sm:text-3xl font-semibold mt-2">Latihan Sheet</h1>
        <p class="text-blue-100 text-sm mt-1">Pilih kelompok latihan, lalu kerjakan soalnya langkah demi langkah dari HP.</p>
    </div>

    @if(!empty($perluPembaruan))
    <div class="px-5 sm:px-7 py-6">
        <p class="text-sm text-[#52665A]">Latihan Sheet sedang disiapkan. Beri tahu gurumu bila halaman ini terus muncul.</p>
    </div>
    @else
    <div class="px-5 sm:px-7">
        @forelse($kelompoks as $kelompok)
        <a href="{{ url('/app/latihan-sheet/kelompok/' . $kelompok['slug']) }}"
           class="sp-kartu flex min-h-[72px] items-center justify-between gap-4 py-4 border-b border-[#DDE4D6] focus-visible:outline focus-visible:outline-2 focus-visible:outline-[#A84B0B]">
            <span>
                <span class="sp-serif block text-xl font-semibold text-[#17663B]">{{ $kelompok['judul'] }}</span>
                <span class="mt-1 block text-sm text-[#52665A]">
                    {{ $kelompok['total'] }} soal · {{ $kelompok['selesai'] }} selesai
                </span>
                <span class="mt-2 block h-2 w-44 max-w-full rounded bg-[#DDE4D6]" aria-hidden="true">
                    <span class="sp-progres-isi block h-2 rounded bg-[#E8C547]"
                          data-bar-persen="{{ $kelompok['total'] ? round($kelompok['selesai'] / $kelompok['total'] * 100) : 0 }}"></span>
                </span>
            </span>
            @if($kelompok['selesai'] === $kelompok['total'])
            <span class="sp-lencana sp-lencana-kilau shrink-0 rounded-md bg-emerald-700 px-3 py-1.5 text-xs font-bold text-white">★ Selesai</span>
            @else
            <span class="shrink-0 text-2xl text-[#17663B]" aria-hidden="true">›</span>
            @endif
        </a>
        @empty
        <div class="py-6 text-center">@include('partials.robot-kapur', ['kelas' => 'sp-kosong-ikon h-16 w-16'])<p class="mt-2 text-sm text-[#52665A]">Belum ada kelompok latihan yang diaktifkan guru untuk kelasmu.</p></div>
        @endforelse
    </div>
    @endif
</div>
@endsection
