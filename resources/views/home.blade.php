@extends('layouts.public')
@section('title', 'Beranda - Kabar Terbaru dari Kelas')
@section('content')

{{-- Kepala buletin sekolah: rata kiri, garis ganda, tanpa hero gradasi --}}
<section class="border-b border-[#DDE4D6]">
 <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-10 pb-8">
 <div class="sp-rule pt-5 flex flex-col md:flex-row md:items-end md:justify-between gap-4">
 <div class="max-w-2xl">
 <p class="sp-section-label">Buletin Kelas Informatika</p>
 <h1 class="sp-serif text-4xl sm:text-5xl font-bold text-[#06472F] leading-[1.08] mt-2">
                    Kabar terbaru<br>dari kelas
 </h1>
 <p class="mt-3 text-[15px] text-[#52665A] max-w-xl">
                    Pengumuman, materi, dan cerita kegiatan pembelajaran Informatika,
                    ditulis untuk siswa dan orang tua.
 </p>
 </div>
 <dl class="flex gap-8 md:pb-1 shrink-0">
 <div>
 <dt class="text-[11px] font-bold uppercase tracking-widest text-[#52665A]">Siswa</dt>
 <dd class="sp-serif text-3xl font-bold text-[#17663B]">{{ $stats['siswa'] ?? 0 }}</dd>
 </div>
 <div>
 <dt class="text-[11px] font-bold uppercase tracking-widest text-[#52665A]">Kelas</dt>
 <dd class="sp-serif text-3xl font-bold text-[#17663B]">{{ $stats['kelas'] ?? 0 }}</dd>
 </div>
 <div>
 <dt class="text-[11px] font-bold uppercase tracking-widest text-[#52665A]">Materi</dt>
 <dd class="sp-serif text-3xl font-bold text-[#17663B]">{{ $stats['materi'] ?? 0 }}</dd>
 </div>
 </dl>
 </div>
 </div>
</section>

{{-- Artikel: satu unggulan besar, sisanya daftar baris tanpa tanggal tampil --}}
<section id="artikel" class="py-10 md:py-14">
 <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        @if(isset($artikels) && $artikels->count() > 0)
            @php $unggulan = $artikels->first(); $lainnya = $artikels->skip(1); @endphp

 <div class="grid grid-cols-1 lg:grid-cols-12 gap-10">
 <a href="{{ route('artikel.show', $unggulan->slug) }}" class="lg:col-span-7 group block">
                    @if($unggulan->gambar && is_array($unggulan->gambar) && count($unggulan->gambar) > 0)
 <div class="overflow-hidden border border-[#DDE4D6] bg-white">
 <img loading="lazy" decoding="async" src="{{ \App\Services\FileStorageService::url($unggulan->gambar[0], 'artikel') }}" alt="{{ $unggulan->judul }}" class="w-full h-72 sm:h-96 object-cover">
 </div>
                    @else
 <div class="sp-thumb-empty h-72 sm:h-96 border border-[#DDE4D6]">
 <span>{{ strtoupper(substr($unggulan->judul, 0, 1)) }}</span>
 </div>
                    @endif
 <h2 class="sp-serif text-3xl sm:text-4xl font-bold text-[#06472F] leading-tight mt-5 group-hover:underline decoration-[#A84B0B] decoration-2 underline-offset-4">
                        {{ $unggulan->judul }}
 </h2>
 <p class="mt-3 text-[#52665A] leading-relaxed max-w-2xl">
                        {{ \Illuminate\Support\Str::limit(strip_tags($unggulan->konten), 220) }}
 </p>
 <span class="inline-block mt-4 text-sm font-bold text-[#17663B]">Baca selengkapnya &rarr;</span>
 </a>

 <div class="lg:col-span-5">
 <h2 class="sp-section-label border-b-2 border-[#17663B] pb-2">Kabar sebelumnya</h2>
 <ul class="divide-y divide-[#DDE4D6]">
                        @forelse($lainnya as $artikel)
 <li>
 <a href="{{ route('artikel.show', $artikel->slug) }}" class="group flex gap-5 py-5">
 <div class="min-w-0">
 <h3 class="font-bold text-[#06472F] leading-snug group-hover:underline decoration-[#A84B0B] decoration-2 underline-offset-4">
                                        {{ $artikel->judul }}
 </h3>
 <p class="mt-1 text-sm text-[#52665A] leading-relaxed line-clamp-2">
                                        {{ \Illuminate\Support\Str::limit(strip_tags($artikel->konten), 110) }}
 </p>
 </div>
 </a>
 </li>
                        @empty
 <li class="py-5 text-sm text-[#52665A]">Belum ada kabar lain.</li>
                        @endforelse
 </ul>
 </div>
 </div>
        @else
 <div class="sp-card max-w-xl p-8">
 <p class="sp-section-label">Belum ada kabar</p>
 <p class="mt-2 text-[#52665A]">Artikel dan pengumuman terbaru akan tampil di halaman ini.</p>
 </div>
        @endif
 </div>
</section>

{{-- Kesan siswa: berjalan pelan, berhenti saat disentuh/diarahkan/fokus --}}
@if(isset($komentars) && $komentars->count() > 0)
<section class="border-t border-[#DDE4D6] bg-white">
 <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
 <div class="flex items-baseline justify-between gap-4 border-b-2 border-[#17663B] pb-3">
 <h2 class="sp-serif text-2xl font-bold text-[#06472F]">Suara dari kelas kita</h2>
 <p class="sp-section-label hidden sm:block">Kesan siswa</p>
 </div>
 <div class="sp-voices mt-8" tabindex="0" role="region" aria-label="Kesan siswa, berjalan pelan. Ketuk untuk berhenti, ketuk lagi untuk berjalan lagi.">
  <div class="sp-voices-track" style="animation-duration: {{ max(36, $komentars->count() * 7) }}s">
   @foreach([false, true] as $salinan)
   <div class="sp-voices-set" @if($salinan) aria-hidden="true" @endif>
            @foreach($komentars as $komentar)
 <figure class="border-l-2 border-[#A84B0B] pl-5">
 <blockquote class="text-[#1C2E24] leading-relaxed">
                    &ldquo;{{ $komentar->isi_komentar }}&rdquo;
 </blockquote>
 <figcaption class="mt-3 text-sm">
 <span class="font-bold text-[#06472F]">{{ $komentar->is_anonim ? 'Siswa anonim' : ($komentar->siswa->user->name ?? 'Anonim') }}</span>
 </figcaption>
 </figure>
            @endforeach
   </div>
   @endforeach
  </div>
 </div>
 </div>
</section>
<style>
.sp-voices{height:26rem;overflow:hidden;mask-image:linear-gradient(to bottom,transparent,#000 2.5rem,#000 calc(100% - 2.5rem),transparent);-webkit-mask-image:linear-gradient(to bottom,transparent,#000 2.5rem,#000 calc(100% - 2.5rem),transparent)}
.sp-voices-track{display:flex;flex-direction:column;animation:sp-voices-scroll linear infinite;will-change:transform}
.sp-voices-set{display:grid;grid-template-columns:1fr;gap:2rem;padding-bottom:2rem}
@media(min-width:768px){.sp-voices-set{grid-template-columns:repeat(2,1fr);column-gap:2.5rem}}
@media(min-width:1024px){.sp-voices-set{grid-template-columns:repeat(3,1fr)}}
.sp-voices{cursor:pointer}.sp-voices.sp-voices-paused .sp-voices-track{animation-play-state:paused}
@keyframes sp-voices-scroll{from{transform:translateY(0)}to{transform:translateY(-50%)}}
@media(prefers-reduced-motion:reduce){.sp-voices{height:auto;max-height:26rem;overflow-y:auto;mask-image:none;-webkit-mask-image:none}.sp-voices-track{animation:none !important}.sp-voices-set[aria-hidden="true"]{display:none}}
</style>
<script>
(function(){var box=document.querySelector('.sp-voices');if(!box)return;function toggle(){box.classList.toggle('sp-voices-paused')}box.addEventListener('click',toggle);box.addEventListener('keydown',function(e){if(e.key==='Enter'||e.key===' '){e.preventDefault();toggle()}})})();
</script>
@endif

@endsection
