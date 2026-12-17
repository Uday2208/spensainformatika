@extends('layouts.public')

@section('title', 'Semua Artikel & Informasi')

@section('content')
<div class="py-12 min-h-screen">
 <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        
 <div class="sp-rule pt-5 mb-10">
 <p class="sp-section-label">Arsip buletin</p>
 <h1 class="sp-serif text-4xl font-bold text-[#10294a] mt-2">Artikel &amp; informasi</h1>
 <p class="text-[#5d6b7a] mt-2 max-w-xl">Kumpulan kabar, wawasan, dan pengumuman seputar kegiatan pembelajaran.</p>
 </div>

        @if(isset($artikels) && $artikels->count() > 0)
 <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
            @foreach($artikels as $artikel)
 <a href="{{ route('artikel.show', $artikel->slug) }}" class="group bg-white border border-[#e3ddd0] overflow-hidden flex flex-col h-full">
                
 <div class="w-full h-48 overflow-hidden bg-slate-100 relative">
                    @if($artikel->gambar && is_array($artikel->gambar) && count($artikel->gambar) > 0)
 <img loading="lazy" decoding="async" src="{{ \App\Services\FileStorageService::url($artikel->gambar[0], 'artikel') }}" alt="{{ $artikel->judul }}" class="w-full h-full object-cover transition-transform duration-500">
                    @else
 <div class="sp-thumb-empty w-full h-full"><span>{{ strtoupper(substr($artikel->judul, 0, 1)) }}</span></div>
                    @endif
 </div>
                
 <div class="p-6 flex flex-col flex-grow justify-between">
 <div>
 <div class="text-xs font-semibold text-slate-400 mb-2 flex items-center">
 <svg class="w-3.5 h-3.5 mr-1 text-brand" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                            {{ $artikel->created_at->translatedFormat('d M Y') }}
 </div>
 <h3 class="sp-serif text-xl font-bold text-[#10294a] mb-2 group-hover:underline decoration-[#c07a12] decoration-2 underline-offset-4 line-clamp-2 leading-snug">
                            {{ $artikel->judul }}
 </h3>
 <p class="text-slate-600 text-sm line-clamp-3 leading-relaxed">
                            {{ \Illuminate\Support\Str::limit(strip_tags($artikel->konten), 120) }}
 </p>
 </div>
                    
 <div class="mt-5 pt-4 border-t border-slate-100 flex items-center text-sm font-bold text-brand group-hover:translate-x-1 transition-transform">
 <span>Baca Selengkapnya</span>
 <svg class="w-4 h-4 ml-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"></path></svg>
 </div>
 </div>
 </a>
            @endforeach
 </div>

 <div class="mt-12 flex justify-center">
            {{ $artikels->links() }}
 </div>
        @else
 <div class="text-center py-16 bg-white sp-radius-lg border border-slate-100 max-w-xl mx-auto shadow-sm">
 <svg class="w-16 h-16 text-slate-300 mx-auto mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 20H5a2 2 0 01-2-2V6a2 2 0 012-2h10a2 2 0 012 2v1m2 13a2 2 0 01-2-2V7m2 13a2 2 0 002-2V9a2 2 0 00-2-2h-2m-4-3H9M7 16h6M7 8h6v4H7V8z"></path></svg>
 <h3 class="text-lg font-bold text-slate-700 mb-1">Belum Ada Artikel</h3>
 <p class="text-slate-500 text-sm">Artikel dan informasi terbaru akan ditampilkan di halaman ini.</p>
 </div>
        @endif

 </div>
</div>
@endsection
