@extends('layouts.app')
@section('title','Latihan '.ucfirst($tingkat))
@section('page_title','Latihan Lembar Kerja')
@section('content')
<div class="max-w-2xl mx-auto p-4 space-y-5">
 <a href="{{ route('siswa.latihan-sheet') }}">← Pilih tingkat</a>
 <h1 class="text-2xl font-bold">Tingkat {{ ucfirst($tingkat) }}</h1>
 @forelse($soals->groupBy('fungsi') as $fungsi=>$daftar)
 <section><h2 class="font-bold text-lg">{{ $fungsi }}</h2><div class="space-y-2">
  @foreach($daftar as $soal) @php $h=$hasil->get($soal->id); @endphp
  <a href="{{ route('siswa.latihan-sheet.soal',$soal->id) }}" class="flex justify-between bg-white rounded-xl border p-4">
   <span>{{ $soal->urutan }}. {{ $soal->judul }}</span>
   @if($h&&$h->benar&&$h->petunjuk_dipakai)<span class="text-amber-600 font-bold" role="img" aria-label="Benar dengan petunjuk">✓</span>@elseif($h&&$h->benar)<span class="text-emerald-700 font-bold" role="img" aria-label="Sudah benar">✓</span>@elseif($h&&$h->percobaan)<span class="text-orange-500 font-bold" role="img" aria-label="Sudah dicoba, belum benar">•</span>@else<span class="text-stone-400" role="img" aria-label="Belum dikerjakan">○</span>@endif
  </a>@endforeach
 </div></section>
 @empty <div class="bg-white rounded-xl border p-5 space-y-3"><p>Belum ada soal tingkat ini.</p><a class="inline-block bg-emerald-700 text-white rounded-xl px-4 py-3 font-bold" href="{{ route('siswa.latihan-sheet.bebas') }}">Coba SPENSA Mini Excel — Latihan Bebas</a></div> @endforelse
</div>
@endsection
