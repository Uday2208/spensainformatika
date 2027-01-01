@extends('layouts.app')
@section('title','Latihan Lembar Kerja')
@section('page_title','Latihan Lembar Kerja')
@section('content')
<div class="max-w-2xl mx-auto p-4 space-y-4">
 <h1 class="text-2xl font-bold">Latihan Lembar Kerja</h1>
 <p>Mau latihan yang mana hari ini?</p>
 @foreach($tingkat as $k=>$t)
 {{-- Tingkat Sedang/Sulit yang belum ada soalnya disembunyikan, bukan diisi soal karangan. --}}
 @if($k==='mudah'||$t['total']>0)
 <a href="{{ route('siswa.latihan-sheet.daftar',$k) }}" class="block bg-white rounded-xl border p-5 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-700">
  <span class="text-xl font-bold">{{ $t['label'] }}</span>
  <span class="block text-sm">{{ $k==='mudah'?'Satu rumus, data bersih. Contoh SUM, AVERAGE.':($k==='sedang'?'Dua langkah, ada syarat. Contoh IF, diskon.':'Rumus gabungan. Contoh IF dengan rata-rata.') }}</span>
  <span class="block mt-2">Selesai {{ $t['selesai'] }} dari {{ $t['total'] }} soal @if($t['bintang'])· <span role="img" aria-label="Bintang">★</span> {{ $t['bintang'] }} tanpa petunjuk @endif</span>
 </a>
 @endif
 @endforeach
 <div class="grid grid-cols-2 gap-3">
  <a href="{{ route('siswa.latihan-sheet.bebas') }}" class="block text-center bg-emerald-700 text-white rounded-xl p-4 font-bold focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-700">SPENSA Mini Excel<span class="block text-sm font-normal">Latihan Bebas</span></a>
  <a href="{{ route('siswa.latihan-sheet.learn') }}" class="block text-center bg-white border-2 border-emerald-700 text-emerald-800 rounded-xl p-4 font-bold focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-700">Pelajari<span class="block text-sm font-normal">18 Bab Bergambar</span></a>
 </div>
</div>
@endsection
