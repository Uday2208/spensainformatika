@extends('layouts.app')
@section('title','Latihan '.ucfirst($tingkat))
@section('page_title','Latihan Sheet')
@section('content')
<div class="max-w-2xl mx-auto p-4 space-y-5">
 <a href="{{ route('siswa.latihan-sheet') }}">← Pilih tingkat</a>
 <h1 class="text-2xl font-bold">Tingkat {{ ucfirst($tingkat) }}</h1>
 @forelse($soals->groupBy('fungsi') as $fungsi=>$daftar)
 <section><h2 class="font-bold text-lg">{{ $fungsi }}</h2><div class="space-y-2">
  @foreach($daftar as $soal) @php $h=$hasil->get($soal->id); @endphp
  <a href="{{ route('siswa.latihan-sheet.soal',$soal->id) }}" class="flex justify-between bg-white rounded-xl border p-4">
   <span>{{ $soal->urutan }}. {{ $soal->judul }}</span>
   <span>{{ $h&&$h->benar?($h->petunjuk_dipakai?'✓ kuning':'✓ hijau'):($h&&$h->percobaan?'• oranye':'○') }}</span>
  </a>@endforeach
 </div></section>
 @empty <p>Belum ada soal tingkat ini.</p> @endforelse
</div>
@endsection
