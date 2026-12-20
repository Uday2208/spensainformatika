@extends('layouts.app')
@section('title',$soal?->judul ?? 'Excel Mini')
@section('page_title','Latihan Sheet')
@section('content')
@php $tabelAwal=$soal?->tabel ?? [];
$petunjukAwal=$soal?[$soal->petunjuk1,$soal->petunjuk2,$soal->petunjuk3]:[]; @endphp
<div class="excel-mini" id="latihan-sheet"
 data-tabel='@json($tabelAwal)'
 data-target="{{ $soal?->sel_target ?? 'D2' }}"
 data-soal="{{ $soal?1:0 }}"
 data-rumus-awal="{{ $hasil?->rumus_siswa ?? '' }}"
 data-petunjuk='@json($petunjukAwal)'>
<main>
@if($soal)
@if(!empty($pratinjau))<p role="status" class="ls-sukses">Pratinjau sebagai siswa — jawaban tidak disimpan. <a href="{{ route('guru.latihan-sheet',['tab'=>'kelola','tampil'=>1]) }}">← Kembali ke Kelola Soal</a></p>
@else<a href="{{ route('siswa.latihan-sheet.daftar',$soal->tingkat) }}">← Daftar {{ $soal->fungsi }}</a>@endif
<h1>{{ $soal->judul }}</h1><p>{{ $soal->cerita }}</p>
@else
<h1>Excel Mini</h1><p>Ketuk sel, tulis di kotak rumus. Rumus diawali =.</p>
@endif
<div class="card">
<div class="bar"><div class="addr" id="addr">{{ $soal?->sel_target ?? 'D2' }}</div><button id="fxbtn" type="button" aria-label="Pilih fungsi" aria-haspopup="true">fx ▾</button><input id="formula" aria-label="Kotak rumus" placeholder="Tulis isi sel di sini" autocomplete="off"></div>
<div id="menu"></div><div class="hasil" aria-live="polite">Hasil: <b id="hasil">—</b></div>
<div class="gridwrap ls-tabel-geser"><table id="grid"></table></div>
@if(!$soal)<div class="aksi"><button class="utama" id="contoh" type="button">Contoh Kantin</button><button id="kosong" type="button">Kosongkan</button><button id="tambahbaris" type="button">+ Baris</button><button id="tambahkolom" type="button">+ Kolom</button></div>@endif
<div id="pesan" role="status" aria-live="polite"></div><p class="hint">Tarik titik hijau sel aktif ke bawah untuk menyalin. Saat menulis rumus, ketuk sel lain untuk menyisipkan alamatnya. Tekan Enter untuk selesai dan pindah ke bawah. Fungsi: SUM AVERAGE MAX MIN COUNT IF SQRT ABS ROUND POWER MOD INT PRODUCT. Simbol: + - * / ^ % ( ) &gt; &lt; &gt;= &lt;= = &lt;&gt;</p>
</div>
@if($soal)
@if(empty($pratinjau))<form method="POST" action="{{ route('siswa.latihan-sheet.cek',$soal->id) }}" id="ls-form" class="ls-cek">
 @csrf <input type="hidden" name="rumus" id="ls-rumus-kirim">
 <input type="hidden" name="petunjuk_dipakai" id="ls-petunjuk-kirim" value="{{ $hasil?->petunjuk_dipakai ?? 0 }}">
 <button class="ls-cek-tombol">Cek Jawaban</button>
</form>
{{-- Keterangan hasil tepat di bawah tombol yang diketik siswa, agar terlihat. --}}
@if(session('success'))<p role="status" class="ls-sukses">{{ session('success') }}</p>@endif
@if(session('error'))<p role="alert" class="ls-gagal">{{ session('error') }}</p>@endif
@if($errors->any())<p role="alert" class="ls-gagal">{{ $errors->first() }}</p>@endif
<p id="ls-keterangan" role="alert" class="ls-gagal" hidden></p>
@endif
<div class="ls-petunjuk-area">
 <p id="ls-petunjuk-tanda">Petunjuk dipakai: {{ $hasil?->petunjuk_dipakai ?? 0 }}</p>
 <div aria-live="polite" id="ls-petunjuk-kotak" class="hidden ls-petunjuk-kotak"></div>
 <button type="button" id="ls-petunjuk" class="ls-petunjuk-tombol">Minta Petunjuk</button>
</div>
@if($berikutnya)<a id="ls-berikutnya" class="ls-berikutnya" href="{{ route('siswa.latihan-sheet.soal',$berikutnya->id) }}" @unless(session('success'))hidden @endunless>Latihan Berikutnya</a>@endif
@endif
</main>
</div>
@endsection
