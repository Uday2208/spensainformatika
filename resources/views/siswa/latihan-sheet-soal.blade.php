@extends('layouts.app')
@section('title',$soal?->judul ?? 'Excel Mini')
@section('page_title','Latihan Sheet')
@section('content')
@php $tabelAwal=$soal?->tabel ?? [['Menu','Penjualan'],['Nasi bungkus',120000],['Es teh',40000],['Total','']];
$petunjukAwal=$soal?[$soal->petunjuk1,$soal->petunjuk2,$soal->petunjuk3]:[]; @endphp
<div class="max-w-3xl mx-auto p-4 space-y-4" id="latihan-sheet"
 data-tabel='@json($tabelAwal)'
 data-target="{{ $soal?->sel_target ?? 'B4' }}"
 data-petunjuk='@json($petunjukAwal)'>
 @if($soal)
 <a href="{{ route('siswa.latihan-sheet.daftar',$soal->tingkat) }}">← Daftar {{ $soal->fungsi }}</a>
 <h1 class="text-2xl font-bold">{{ $soal->judul }}</h1><p>{{ $soal->cerita }}</p>
 @else <h1 class="text-2xl font-bold">Excel Mini — Latihan Bebas</h1><p>Coba-coba rumus tanpa nilai.</p> @endif
 @if(session('success'))<p class="bg-emerald-100 p-3 rounded">{{ session('success') }}</p>@endif
 @if(session('error'))<p class="bg-amber-100 p-3 rounded">{{ session('error') }}</p>@endif
 <div class="flex gap-2">
  <span id="ls-alamat" class="border rounded px-3 py-2 font-bold">{{ $soal?->sel_target ?? 'B4' }}</span>
  <div class="relative">
   <button type="button" id="ls-fx" class="border rounded px-3 py-2 font-bold">fx</button>
   <div id="ls-fx-menu" class="hidden absolute bg-white border rounded shadow z-10">
    @foreach(['SUM','AVERAGE','MAX','MIN','COUNT','IF'] as $f)
    <button type="button" class="ls-fungsi block px-4 py-2 w-full text-left" data-fungsi="{{ $f }}">{{ $f }}</button>@endforeach
   </div>
  </div>
  <input id="ls-rumus" class="flex-1 border rounded px-3 py-2" placeholder="Tulis rumusmu di sini" autocomplete="off">
 </div>
 <p class="text-sm">Saat menulis rumus, ketuk sel lain untuk menyisipkan alamatnya. Titik dua rentang diketik manual. Tarik titik hijau ke bawah untuk menyalin.</p>
 <div class="overflow-x-auto"><table id="ls-grid" class="border-collapse bg-white"></table></div>
 <div class="flex gap-2 flex-wrap">
  <button type="button" id="ls-tambah-baris" class="border rounded px-3 py-2">+ Baris</button>
  <button type="button" id="ls-tambah-kolom" class="border rounded px-3 py-2">+ Kolom</button>
  <button type="button" id="ls-reset" class="border rounded px-3 py-2">Reset</button>
 </div>
 @if($soal)
 <form method="POST" action="{{ route('siswa.latihan-sheet.cek',$soal->id) }}" id="ls-form">
  @csrf <input type="hidden" name="rumus" id="ls-rumus-kirim">
  <input type="hidden" name="petunjuk_dipakai" id="ls-petunjuk-kirim" value="{{ $hasil?->petunjuk_dipakai ?? 0 }}">
  <button class="w-full bg-emerald-700 text-white rounded-xl p-4 font-bold">Cek Jawaban</button>
 </form>
 <div>
  <p id="ls-petunjuk-tanda">Petunjuk dipakai: {{ $hasil?->petunjuk_dipakai ?? 0 }}</p>
  <div id="ls-petunjuk-kotak" class="hidden bg-amber-50 border border-amber-300 rounded p-3"></div>
  <button type="button" id="ls-petunjuk" class="border rounded px-4 py-2 mt-2">Minta Petunjuk</button>
 </div>
 @if(session('success')&&$berikutnya)<a class="block text-center bg-emerald-700 text-white rounded-xl p-4 font-bold" href="{{ route('siswa.latihan-sheet.soal',$berikutnya->id) }}">Latihan Berikutnya</a>@endif
 @endif
</div>
@endsection
