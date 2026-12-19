@extends('layouts.app')
@section('title', 'Beranda')
@section('page_title', 'Beranda')
@section('content')

@if(session('success'))
<div class="mb-4 border border-emerald-300 bg-emerald-50 text-emerald-900 px-4 py-3 rounded-md text-sm font-semibold">{{ session('success') }}</div>
@endif
@if($errors->any())
<div class="mb-4 border border-red-300 bg-red-50 text-red-900 px-4 py-3 rounded-md text-sm">
    <strong class="block">Terjadi kesalahan:</strong>
    <ul class="list-disc ml-5 mt-1">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
</div>
@endif

{{-- Beranda Hari Ini siswa: identitas sekolah, kertas hangat, biru solid, aksen kunyit. --}}
<div class="max-w-3xl mx-auto bg-[#FFFBE8] border border-[#DDE4D6] rounded-md overflow-hidden">
    <div class="bg-[#17663B] text-white px-5 py-5 sm:px-7 border-b-4 border-[#E8C547]">
        <p class="text-[11px] font-bold uppercase tracking-[0.14em] text-blue-200">SMPN 1 Sumedang · Informatika</p>
        <h1 class="sp-serif text-2xl sm:text-3xl font-semibold mt-2">Halo, {{ auth()->user()->name }}</h1>
        <p class="text-blue-100 text-sm mt-1">
            Kelas {{ $siswa->kelas->nama_kelas ?? '-' }}
            @if(!empty($periodeAktif)) · {{ $periodeAktif->label() }} @endif
        </p>
    </div>

    <div class="px-5 sm:px-7">
        <p class="text-sm text-[#52665A] py-4 border-b border-[#DDE4D6]">
            {{ now()->locale('id')->translatedFormat('l, d F Y') }}
        </p>

        <section class="py-5 border-b border-[#DDE4D6]" aria-labelledby="ujian-hari-ini">
            <p class="text-[11px] font-bold uppercase tracking-[0.12em] text-[#A84B0B]">Ujian Hari Ini</p>
            @forelse($ujianAktifList as $ujian)
                <h2 id="ujian-hari-ini" class="sp-serif text-xl font-semibold text-[#17663B] mt-1">{{ $ujian->judul }}</h2>
                <p class="text-sm text-[#52665A] mt-1">
                    @if($ujian->bab){{ $ujian->bab }} · @endif
                    {{ $ujian->soals_count }} soal · {{ $ujian->durasi }} menit · token dari guru
                </p>
                <a href="{{ route('siswa.ujian.index') }}"
                   class="mt-4 flex min-h-[52px] w-full items-center justify-center rounded-md bg-[#17663B] px-5 text-base font-bold text-white hover:bg-[#06472F] focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#A84B0B]">
                    Masuk Ujian
                </a>
            @empty
                <h2 id="ujian-hari-ini" class="sp-serif text-xl font-semibold text-[#17663B] mt-1">Tidak ada ujian aktif</h2>
                <p class="text-sm text-[#52665A] mt-1">Bila guru mengaktifkan ujian untuk kelasmu, tombol masuk ujian muncul di sini.</p>
            @endforelse
        </section>

        @if(!empty($pengumuman))
        <section class="py-5 border-b border-[#DDE4D6]" aria-labelledby="pengumuman-sekolah">
            <p class="text-[11px] font-bold uppercase tracking-[0.12em] text-[#A84B0B]">Pengumuman Sekolah</p>
            <h2 id="pengumuman-sekolah" class="sp-serif text-lg font-semibold text-[#17663B] mt-1">{{ $pengumuman->judul }}</h2>
            <p class="text-sm text-[#52665A] mt-1">{{ \Illuminate\Support\Str::limit(strip_tags($pengumuman->konten), 160) }}</p>
            <a href="{{ route('artikel.show', $pengumuman->slug ?: $pengumuman->id) }}"
               class="mt-2 inline-flex min-h-[44px] items-center font-bold text-[#17663B] underline decoration-[#E8C547] decoration-2 underline-offset-4">
                Baca pengumuman
            </a>
        </section>
        @endif

        <section class="py-5 border-b border-[#DDE4D6]" aria-labelledby="materi-terbaru">
            <div class="flex items-center justify-between gap-4">
                <div>
                    <p class="text-[11px] font-bold uppercase tracking-[0.12em] text-[#A84B0B]">Materi &amp; Tugas Terbaru</p>
                    <h2 id="materi-terbaru" class="sp-serif text-lg font-semibold text-[#17663B] mt-1">
                        {{ $tugasTerbaru->first()->judul ?? 'Belum ada materi atau tugas baru' }}
                    </h2>
                </div>
                <a href="{{ route('siswa.materi') }}" aria-label="Lihat semua materi dan tugas"
                   class="flex min-h-[44px] min-w-[44px] items-center justify-center text-2xl text-[#17663B]">›</a>
            </div>
            @if($tugasTerbaru->count() > 1)
                <ul class="mt-2 divide-y divide-[#E7EAD9]">
                    @foreach($tugasTerbaru->skip(1) as $tugas)
                        <li><a href="{{ route('siswa.tugas') }}" class="flex min-h-[44px] items-center justify-between gap-3 py-2 text-sm font-semibold text-[#1C2E24]">
                            <span>{{ $tugas->judul }}</span><span aria-hidden="true" class="text-[#17663B]">›</span>
                        </a></li>
                    @endforeach
                </ul>
            @endif
        </section>

        <section class="py-5" aria-labelledby="kehadiran-bulan-ini">
            <div class="flex items-center justify-between gap-4">
                <div>
                    <p class="text-[11px] font-bold uppercase tracking-[0.12em] text-[#A84B0B]">Kehadiran Bulan Ini</p>
                    <h2 id="kehadiran-bulan-ini" class="text-sm font-semibold text-[#1C2E24] mt-1">
                        Hadir {{ $hadir }} · Sakit {{ $sakit }} · Izin {{ $izin }} · Dispen {{ $dispen }} · Alpha {{ $alpha }}
                    </h2>
                </div>
                <a href="{{ route('siswa.kehadiran') }}" aria-label="Lihat kehadiran saya"
                   class="flex min-h-[44px] min-w-[44px] items-center justify-center text-2xl text-[#17663B]">›</a>
            </div>
        </section>
    </div>
</div>

@endsection
