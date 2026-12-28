@extends('layouts.app')
@section('title', 'Beranda')
@section('page_title', 'Beranda')
@section('content')

@if(session('success'))
<div data-sp-sukses class="mb-4 border border-emerald-300 bg-emerald-50 text-emerald-900 px-4 py-3 rounded-md text-sm font-semibold">{{ session('success') }}</div>
@endif
@if($errors->any())
<div class="mb-4 border border-red-300 bg-red-50 text-red-900 px-4 py-3 rounded-md text-sm">
    <strong class="block">Terjadi kesalahan:</strong>
    <ul class="list-disc ml-5 mt-1">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
</div>
@endif

{{-- Beranda Hari Ini siswa: identitas sekolah, kertas hangat, biru solid, aksen kunyit. --}}
<div class="max-w-3xl mx-auto bg-[#FFFBE8] border border-[#DDE4D6] rounded-md overflow-hidden">
    <div class="sp-papan bg-[#17663B] text-white px-5 py-5 sm:px-7 border-b-4 border-[#E8C547]">
        <span class="sp-papan-bintang sp-bintang-1" aria-hidden="true">✦</span>
        <span class="sp-papan-bintang sp-bintang-2" aria-hidden="true">★</span>
        <span class="sp-papan-bintang sp-bintang-3" aria-hidden="true">✦</span>
        <p class="text-[12px] font-bold uppercase tracking-[0.14em] text-blue-200">SMPN 1 Sumedang · Informatika</p>
        <h1 class="sp-serif text-2xl sm:text-3xl font-semibold mt-2">Halo, {{ auth()->user()->name }}</h1>
        <p class="text-blue-100 text-sm mt-1">
            Kelas {{ $siswa->kelas->nama_kelas ?? '-' }}
            @if(!empty($periodeAktif)) · {{ $periodeAktif->label() }} @endif
        </p>
        <div class="mt-4 flex items-center gap-3">
            @include('partials.robot-kapur', ['kelas' => 'sp-robot-sambut h-20 w-20 shrink-0', 'sentuh' => true, 'gerak' => 'sambut'])
            <p class="sp-gelembung max-w-xs rounded-2xl bg-[#FFFBE8] px-4 py-3 text-sm font-semibold text-[#17365B]">
                <span id="sp-gelembung-teks">@if($ujianAktifList->isNotEmpty())Hari ini ada ujian. Semangat, kamu bisa!@elseif($tugasTerbaru->isNotEmpty())Ada materi &amp; tugas menunggumu. Kita selesaikan pelan-pelan, ya.@else Belum ada tugas baru. Selamat belajar!@endif</span>
            </p>
        </div>
    </div>

    <div class="px-5 sm:px-7">
        <p class="text-sm text-[#52665A] py-4 border-b border-[#DDE4D6]">
            {{ now()->locale('id')->translatedFormat('l, d F Y') }}
        </p>


        <section class="py-5 border-b border-[#DDE4D6]" aria-labelledby="ujian-hari-ini">
            <p class="text-[12px] font-bold uppercase tracking-[0.12em] text-[#A84B0B]">Ujian Hari Ini</p>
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


        <section class="py-5 border-b border-[#DDE4D6]" aria-labelledby="materi-terbaru">
            <div class="flex items-center justify-between gap-4">
                <div>
                    <p class="text-[12px] font-bold uppercase tracking-[0.12em] text-[#A84B0B]">Materi &amp; Tugas Terbaru</p>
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
                        <li><a href="{{ route('siswa.materi') }}" class="flex min-h-[44px] items-center justify-between gap-3 py-2 text-sm font-semibold text-[#1C2E24]">
                            <span>{{ $tugas->judul }}</span><span aria-hidden="true" class="text-[#17663B]">›</span>
                        </a></li>
                    @endforeach
                </ul>
            @endif
        </section>

        <section class="py-5" aria-labelledby="kehadiran-bulan-ini">
            <div class="flex items-center justify-between gap-4">
                <div>
                    <p class="text-[12px] font-bold uppercase tracking-[0.12em] text-[#A84B0B]">Kehadiran Bulan Ini</p>
                    <h2 id="kehadiran-bulan-ini" class="text-sm font-semibold text-[#1C2E24] mt-1">
                        Hadir {{ $hadir }} · Sakit {{ $sakit }} · Ijin {{ $izin }} · Dispen (dispensasi) {{ $dispen }} · Alpa {{ $alpha }}
                    </h2>
                </div>
                <a href="{{ route('siswa.kehadiran') }}" aria-label="Lihat kehadiran saya"
                   class="flex min-h-[44px] min-w-[44px] items-center justify-center text-2xl text-[#17663B]">›</a>
            </div>
            @if($totalAbsen > 0)
            <div class="mt-3" role="img" aria-label="Kehadiran bulan ini {{ round($persentaseHadir) }} persen">
                <div class="h-3 overflow-hidden rounded-full bg-[#DDE4D6]">
                    <div class="sp-progres-isi h-full rounded-full bg-[#17663B]" data-bar-persen="{{ min(100, round($persentaseHadir)) }}"></div>
                </div>
                <p class="mt-1.5 text-xs font-bold text-[#52665A]">{{ round($persentaseHadir) }}% hadir bulan ini
                    @if($persentaseHadir >= 100)· Sempurna, pertahankan!@elseif($persentaseHadir >= 75)· Sudah tiga perempat jalan.@elseif($persentaseHadir >= 50)· Sudah separuh jalan.@elseif($persentaseHadir >= 25)· Mulai bagus.@endif
                </p>
            </div>
            <div class="mt-3 flex flex-wrap gap-2">
                @if($persentaseHadir >= 90)
                <span class="sp-lencana sp-lencana-kilau inline-flex items-center gap-1.5 rounded-full border border-[#E8C547] bg-[#FFF18A] px-3 py-1.5 text-xs font-black text-[#17365B]"><span aria-hidden="true">★</span> Rajin Hadir</span>
                @endif
                @if($ujianSelesaiPeriode)
                <span class="sp-lencana inline-flex items-center gap-1.5 rounded-full border border-[#CBD8C4] bg-white px-3 py-1.5 text-xs font-black text-[#17663B] sp-delay-15"><span aria-hidden="true">✓</span> Ujian Beres</span>
                @endif
                @if($tugasTerbaru->isNotEmpty())
                <span class="sp-lencana inline-flex items-center gap-1.5 rounded-full border border-[#CBD8C4] bg-white px-3 py-1.5 text-xs font-black text-[#17663B] sp-delay-30"><span aria-hidden="true">✦</span> Penjelajah Materi</span>
                @endif
            </div>
            @endif
        </section>

        <section class="py-5 border-t border-[#DDE4D6]" aria-labelledby="kesan-masukan">
            <div class="flex items-center justify-between gap-4">
                <div>
                    <p class="text-[12px] font-bold uppercase tracking-[0.12em] text-[#A84B0B]">Kesan &amp; Masukan</p>
                    <h2 id="kesan-masukan" class="text-sm font-semibold text-[#1C2E24] mt-1">Ceritakan pengalaman belajarmu atau beri saran untuk guru.</h2>
                </div>
                <a href="{{ url('/app/kesan-masukan') }}" class="flex min-h-[44px] shrink-0 items-center rounded-md bg-[#17663B] px-4 text-sm font-bold text-white">Kirim</a>
            </div>
        </section>
    </div>
</div>

@endsection
