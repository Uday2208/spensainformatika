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
        <span class="sp-papan-bintang" style="top:12px;right:18%" aria-hidden="true">✦</span>
        <span class="sp-papan-bintang" style="top:44px;right:6%;animation-delay:1.6s" aria-hidden="true">★</span>
        <span class="sp-papan-bintang" style="bottom:14px;right:34%;animation-delay:3.1s" aria-hidden="true">✦</span>
        <p class="text-[11px] font-bold uppercase tracking-[0.14em] text-blue-200">SMPN 1 Sumedang · Informatika</p>
        <h1 class="sp-serif text-2xl sm:text-3xl font-semibold mt-2">Halo, {{ auth()->user()->name }}</h1>
        <p class="text-blue-100 text-sm mt-1">
            Kelas {{ $siswa->kelas->nama_kelas ?? '-' }}
            @if(!empty($periodeAktif)) · {{ $periodeAktif->label() }} @endif
        </p>
        <div class="mt-4 flex items-center gap-3">
            @include('partials.robot-kapur', ['kelas' => 'sp-robot-sambut h-20 w-20 shrink-0', 'sentuh' => true])
            <p class="sp-gelembung max-w-xs rounded-2xl bg-[#FFFBE8] px-4 py-3 text-sm font-semibold text-[#17365B]">
                <span id="sp-gelembung-teks">@if($ujianAktifList->isNotEmpty())Hari ini ada ujian. Semangat, kamu bisa!@elseif($tugasTerbaru->isNotEmpty())Ada materi &amp; tugas menunggumu. Kita selesaikan pelan-pelan, ya.@else Belum ada tugas baru. Mau latihan sebentar?@endif</span>
            </p>
        </div>
    </div>

    <div class="px-5 sm:px-7">
        <p class="text-sm text-[#52665A] py-4 border-b border-[#DDE4D6]">
            {{ now()->locale('id')->translatedFormat('l, d F Y') }}
        </p>

        @php
            $misiPos = [
                ['label' => 'Hadir', 'href' => route('siswa.kehadiran'), 'selesai' => $hadir > 0],
                ['label' => 'Materi', 'href' => route('siswa.materi'), 'selesai' => $tugasTerbaru->isEmpty()],
                ['label' => 'Latihan', 'href' => url('/app/latihan-sheet'), 'selesai' => false],
                ['label' => 'Ujian', 'href' => route('siswa.ujian.index'), 'selesai' => $ujianAktifList->isEmpty()],
                ['label' => 'Bintang', 'href' => null, 'selesai' => false],
            ];
            $misiTarget = collect($misiPos)->search(fn ($p) => ! $p['selesai']);
            $misiTarget = $misiTarget === false ? count($misiPos) - 1 : $misiTarget;
            $misiPersen = $misiTarget / (count($misiPos) - 1) * 100;
        @endphp
        <section class="py-6 border-b border-[#DDE4D6]" aria-labelledby="misi-hari-ini">
            <p class="text-[11px] font-bold uppercase tracking-[0.12em] text-[#A84B0B]">Jalur Misi Hari Ini</p>
            <h2 id="misi-hari-ini" class="sr-only">Jalur Misi Hari Ini</h2>
            <div class="sp-misi-jalur mt-10">
                <div class="absolute left-[10%] right-[10%] top-5 border-t-[3px] border-dashed border-[#CBD8C4]" aria-hidden="true"></div>
                <div id="sp-misi-robot" class="sp-misi-robot" data-tujuan="{{ $misiPersen * 0.8 + 10 }}" style="left:calc(10% - 20px)" aria-hidden="true">
                    @include('partials.robot-kapur', ['kelas' => 'h-10 w-10'])
                </div>
                <ol class="relative grid grid-cols-5">
                    @foreach($misiPos as $i => $pos)
                    <li class="sp-misi-pos {{ $i === $misiTarget ? 'sp-misi-pos-target' : '' }} flex flex-col items-center gap-1.5 text-center">
                        @if($pos['href'])<a href="{{ $pos['href'] }}" class="flex flex-col items-center gap-1.5 rounded-md focus-visible:outline focus-visible:outline-2 focus-visible:outline-[#A84B0B]" aria-label="Misi {{ $pos['label'] }}{{ $pos['selesai'] ? ' selesai' : ($i === $misiTarget ? ' berikutnya' : '') }}">@endif
                        <span class="sp-misi-lingkaran flex h-10 w-10 items-center justify-center rounded-full border-[3px] text-sm font-black {{ $pos['selesai'] ? 'border-[#17663B] bg-[#17663B] text-white' : ($i === $misiTarget ? 'border-[#E8C547] bg-[#FFF18A] text-[#17365B]' : 'border-[#CBD8C4] bg-white text-[#52665A]') }}">
                            @if($pos['selesai'])
                            <svg class="sp-centang-gambar h-5 w-5" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M5 13l4 4L19 7" stroke="currentColor" stroke-width="3.5" stroke-linecap="round" stroke-linejoin="round"/></svg>
                            @elseif($pos['label'] === 'Bintang')
                            <span aria-hidden="true">★</span>
                            @else
                            {{ $i + 1 }}
                            @endif
                        </span>
                        <span class="text-[11px] font-bold {{ $i === $misiTarget ? 'text-[#17663B]' : 'text-[#52665A]' }}">{{ $pos['label'] }}</span>
                        @if($pos['href'])</a>@endif
                    </li>
                    @endforeach
                </ol>
            </div>
            <p class="mt-3 text-center text-sm font-semibold text-[#17365B]">
                @if($misiTarget >= count($misiPos) - 1)Hebat, misi hari ini selesai semua!@else Berikutnya: {{ $misiPos[$misiTarget]['label'] }}. Kamu sudah maju sejauh ini.@endif
            </p>
        </section>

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
            @if($totalAbsen > 0)
            <div class="mt-3" role="img" aria-label="Kehadiran bulan ini {{ round($persentaseHadir) }} persen">
                <div class="h-3 overflow-hidden rounded-full bg-[#DDE4D6]">
                    <div class="sp-progres-isi h-full rounded-full bg-[#17663B]" style="width: {{ min(100, round($persentaseHadir)) }}%"></div>
                </div>
                <p class="mt-1.5 text-xs font-bold text-[#52665A]">{{ round($persentaseHadir) }}% hadir bulan ini
                    @if($persentaseHadir >= 100)· Sempurna, pertahankan!@elseif($persentaseHadir >= 75)· Sudah tiga perempat jalan.@elseif($persentaseHadir >= 50)· Sudah separuh jalan.@elseif($persentaseHadir >= 25)· Mulai bagus.@endif
                </p>
            </div>
            <div class="mt-3 flex flex-wrap gap-2">
                @if($persentaseHadir >= 90)
                <span class="sp-lencana sp-lencana-kilau inline-flex items-center gap-1.5 rounded-full border border-[#E8C547] bg-[#FFF18A] px-3 py-1.5 text-xs font-black text-[#17365B]"><span aria-hidden="true">★</span> Rajin Hadir</span>
                @endif
                @if($ujianAktifList->isEmpty())
                <span class="sp-lencana inline-flex items-center gap-1.5 rounded-full border border-[#CBD8C4] bg-white px-3 py-1.5 text-xs font-black text-[#17663B]" style="animation-delay:.15s"><span aria-hidden="true">✓</span> Ujian Beres</span>
                @endif
                @if($tugasTerbaru->isNotEmpty())
                <span class="sp-lencana inline-flex items-center gap-1.5 rounded-full border border-[#CBD8C4] bg-white px-3 py-1.5 text-xs font-black text-[#17663B]" style="animation-delay:.3s"><span aria-hidden="true">✦</span> Penjelajah Materi</span>
                @endif
            </div>
            @endif
        </section>
    </div>
</div>

@endsection
