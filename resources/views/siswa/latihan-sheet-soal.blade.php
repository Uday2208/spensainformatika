@extends('layouts.app')
@section('title',$soal?->judul ?? 'Excel Mini')
@section('page_title','Latihan Lembar Kerja')
@section('content')
@php $tabelAwal=$soal?->tabel ?? [];
$petunjukAwal=$soal?[$soal->petunjuk1,$soal->petunjuk2,$soal->petunjuk3]:[]; @endphp
<div class="excel-mini" id="latihan-sheet"
 data-tabel='@json($tabelAwal)'
 data-target="{{ $soal?->sel_target ?? 'D2' }}"
 data-soal="{{ $soal?1:0 }}"
 data-fungsi="{{ $soal?->fungsi ?? '' }}"
 data-rumus-awal="{{ $hasil?->rumus_siswa ?? '' }}"
 data-petunjuk='@json($petunjukAwal)'>
<main>
@if($soal)
@if(!empty($pratinjau))<p role="status" class="ls-sukses">Pratinjau sebagai siswa — jawaban tidak disimpan. <a href="{{ route('guru.latihan-sheet',['tab'=>'kelola','tampil'=>1]) }}">← Kembali ke Kelola Soal</a></p>
@else<a href="{{ route('siswa.latihan-sheet.daftar',$soal->tingkat) }}">← Daftar {{ $soal->fungsi }}</a>@endif
<h1>{{ $soal->judul }}</h1><p>{{ $soal->cerita }}</p>
@else
<h1>SPENSA Mini Excel</h1><p>Ketuk sel, tulis di kotak rumus. Rumus diawali =.</p>
@endif
<div class="card">
@unless($soal)
<div class="ls-ribbon" id="ls-ribbon">
<div class="ls-rtabs" role="tablist" aria-label="Pita menu">
<button type="button" data-lstab="home" class="on">Beranda</button><button type="button" data-lstab="insert">Sisipkan</button><button type="button" data-lstab="formulas">Rumus</button><button type="button" data-lstab="data">Data</button><button type="button" data-lstab="view">Tampilan</button>
</div>
<div class="ls-rpanel on" data-lspanel="home">
<div class="ls-rgroup"><div class="ls-rrow">
<button type="button" id="ls-undo" title="Urungkan">↩ Urungkan</button>
<button type="button" id="ls-redo" title="Ulangi">↪ Ulangi</button>
<button type="button" id="ls-copy">⧉ Salin</button>
<button type="button" id="ls-paste">▣ Tempel</button>
</div><div class="ls-rlabel">Papan Klip</div></div>
<div class="ls-rgroup"><div class="ls-rrow">
<button type="button" id="ls-bold" title="Tebal"><b>B</b></button>
<button type="button" id="ls-italic" title="Miring"><i>I</i></button>
<button type="button" id="ls-underline" title="Garis Bawah"><u>U</u></button>
<span class="ls-dd"><button type="button" data-lsdd="ls-fontfamily-menu" title="Jenis huruf">Calibri ▾</button><span class="ls-ddmenu" id="ls-fontfamily-menu">
<button type="button" data-lsfont="Calibri">Calibri</button>
<button type="button" data-lsfont="Arial">Arial</button>
<button type="button" data-lsfont="Georgia">Georgia</button>
<button type="button" data-lsfont="'Times New Roman'">Times New Roman</button>
<button type="button" data-lsfont="'Courier New'">Courier New</button>
<button type="button" data-lsfont="Verdana">Verdana</button>
</span></span>
<span class="ls-dd"><button type="button" data-lsdd="ls-fontsize-menu" title="Ukuran huruf">11 ▾</button><span class="ls-ddmenu" id="ls-fontsize-menu">
<button type="button" data-lssize="10">10</button>
<button type="button" data-lssize="11">11</button>
<button type="button" data-lssize="12">12</button>
<button type="button" data-lssize="14">14</button>
<button type="button" data-lssize="16">16</button>
<button type="button" data-lssize="18">18</button>
<button type="button" data-lssize="20">20</button>
<button type="button" data-lssize="24">24</button>
</span></span>
<span class="ls-dd"><button type="button" data-lsdd="ls-fontcolor-menu" title="Warna Huruf"><b class="ls-fontcolor-a">A</b> ▾</button><span class="ls-ddmenu" id="ls-fontcolor-menu"><span class="ls-pal" id="ls-text-colors"></span></span></span>
<span class="ls-dd"><button type="button" data-lsdd="ls-fillcolor-menu" title="Warna Isi">🪣 ▾</button><span class="ls-ddmenu" id="ls-fillcolor-menu"><span class="ls-pal" id="ls-bg-colors"></span></span></span>
</div><div class="ls-rrow">
<span class="ls-dd"><button type="button" data-lsdd="ls-borders-menu">▦ Garis Tepi ▾</button><span class="ls-ddmenu" id="ls-borders-menu">
<button type="button" data-lsborder="all">▦ Semua Garis Tepi</button>
<button type="button" data-lsborder="outside">▢ Garis Tepi Luar</button>
<button type="button" data-lsborder="bottom">▁ Garis Tepi Bawah</button>
<button type="button" data-lsborder="none">✕ Tanpa Garis Tepi</button>
</span></span>
</div><div class="ls-rlabel">Huruf</div></div>
<div class="ls-rgroup"><div class="ls-rrow">
<span class="ls-dd"><button type="button" data-lsdd="ls-align-menu">☰ Perataan ▾</button><span class="ls-ddmenu" id="ls-align-menu"><button type="button" data-lsalign="left">⬅ Rata Kiri</button><button type="button" data-lsalign="center">↔ Tengah</button><button type="button" data-lsalign="right">➡ Rata Kanan</button></span></span>
<button type="button" id="ls-merge">Gabung &amp; Tengah</button>
<button type="button" id="ls-unmerge">Pisah Sel</button>
</div><div class="ls-rlabel">Perataan</div></div>
<div class="ls-rgroup"><div class="ls-rrow">
<span class="ls-dd"><button type="button" data-lsdd="ls-numfmt-menu"><span id="ls-numfmt-label">Umum</span> ▾</button><span class="ls-ddmenu" id="ls-numfmt-menu">
<button type="button" data-lsfmt="general">Umum</button>
<button type="button" data-lsfmt="number">Angka</button>
<button type="button" data-lsfmt="currency">Mata Uang</button>
<button type="button" data-lsfmt="percentage">Persentase</button>
<button type="button" data-lsfmt="date">Tanggal</button>
</span></span>
</div><div class="ls-rlabel">Angka</div></div>
<div class="ls-rgroup"><div class="ls-rrow">
<span class="ls-dd"><button type="button" data-lsdd="ls-insert-menu">Sisipkan ▾</button><span class="ls-ddmenu" id="ls-insert-menu">
<button type="button" data-lsinscell="rows">Sisipkan Baris</button>
<button type="button" data-lsinscell="cols">Sisipkan Kolom</button>
</span></span>
<span class="ls-dd"><button type="button" data-lsdd="ls-delete-menu">Hapus ▾</button><span class="ls-ddmenu" id="ls-delete-menu">
<button type="button" data-lsdelcell="rows">Hapus Baris</button>
<button type="button" data-lsdelcell="cols">Hapus Kolom</button>
</span></span>
</div><div class="ls-rlabel">Sel</div></div>
</div>
<div class="ls-rpanel" data-lspanel="insert">
<div class="ls-rgroup"><div class="ls-rrow">
<span class="ls-dd"><button type="button" data-lsdd="ls-chart-menu">📊 Sisipkan Grafik ▾</button><span class="ls-ddmenu" id="ls-chart-menu"><button type="button" data-lschart="column">📊 Column</button><button type="button" data-lschart="pie">🥧 Pie</button><button type="button" data-lschart="line">📈 Line</button></span></span>
<button type="button" id="ls-insert-table">▦ Sisipkan Tabel</button>
</div><div class="ls-rlabel">Grafik &amp; Tabel</div></div>
</div>
<div class="ls-rpanel" data-lspanel="formulas">
<div class="ls-rgroup"><div class="ls-rrow">
<span class="ls-dd"><button type="button" data-lsdd="ls-func-menu"><i>fx</i> Sisipkan Fungsi ▾</button><span class="ls-ddmenu" id="ls-func-menu"></span></span>
<span class="ls-dd"><button type="button" data-lsdd="ls-autosum-menu">Σ Jumlah Otomatis ▾</button><span class="ls-ddmenu" id="ls-autosum-menu"><button type="button" data-lsautosum="SUM">SUM</button><button type="button" data-lsautosum="AVERAGE">AVERAGE</button><button type="button" data-lsautosum="MAX">MAX</button><button type="button" data-lsautosum="MIN">MIN</button><button type="button" data-lsautosum="COUNT">COUNT</button></span></span>
</div><div class="ls-rlabel">Pustaka Fungsi</div></div>
</div>
<div class="ls-rpanel" data-lspanel="data">
<div class="ls-rgroup"><div class="ls-rrow">
<button type="button" id="ls-sort-asc">A↓ Urut A ke Z</button>
<button type="button" id="ls-sort-desc">Z↓ Urut Z ke A</button>
<button type="button" id="ls-range">▦ Pilih Rentang</button>
<button type="button" id="ls-filter">⧩ Saring</button>
<button type="button" id="ls-clear-filter">✕ Hapus Saringan</button>
</div><div class="ls-rlabel">Urut &amp; Saring</div></div>
</div>
<div class="ls-rpanel" data-lspanel="view">
<div class="ls-rgroup"><div class="ls-rrow">
<span class="ls-dd"><button type="button" data-lsdd="ls-freeze-menu" id="ls-freeze">▦ Bekukan Panel ▾</button><span class="ls-ddmenu" id="ls-freeze-menu">
<button type="button" data-lsfreeze="sel">Bekukan Panel</button>
<button type="button" data-lsfreeze="top">Bekukan Baris Atas</button>
<button type="button" data-lsfreeze="first">Bekukan Kolom Pertama</button>
<button type="button" data-lsfreeze="off">Lepas Bekuan Panel</button>
</span></span>
<span class="ls-dd"><button type="button" data-lsdd="ls-hide-menu">◫ Sembunyi &amp; Tampilkan ▾</button><span class="ls-ddmenu" id="ls-hide-menu">
<button type="button" data-lshide="rows">Sembunyikan Baris</button>
<button type="button" data-lshide="cols">Sembunyikan Kolom</button>
<button type="button" data-lshide="unrows">Tampilkan Baris</button>
<button type="button" data-lshide="uncols">Tampilkan Kolom</button>
</span></span>
<button type="button" id="ls-gridlines">▩ Garis Kisi</button>
</div><div class="ls-rlabel">Tampilkan</div></div>
</div>
</div>
@endunless
<div id="ls-chart" hidden><canvas id="ls-chart-canvas" width="600" height="360"></canvas><button type="button" id="ls-chart-close">Tutup</button></div>
<div class="bar"><div class="addr" id="addr">{{ $soal?->sel_target ?? 'D2' }}</div><button id="fxbtn" type="button" aria-label="Pilih fungsi" aria-haspopup="true">fx ▾</button><input id="formula" aria-label="Kotak rumus" placeholder="Tulis isi sel di sini" autocomplete="off"></div>
<div id="menu"></div>
@if($soal)<div class="ls-chip-fungsi"><span>Fungsi soal ini:</span><button type="button" id="ls-chip" data-f="{{ strtoupper($soal->fungsi) }}">{{ strtoupper($soal->fungsi) }}</button></div>@endif
<div class="hasil" aria-live="polite">Hasil: <b id="hasil">—</b></div>
<div class="gridwrap ls-tabel-geser"><table id="grid"></table></div>
<div id="ls-filter-menu" role="dialog" aria-label="Saring kolom"></div>
@if(!$soal)<div class="aksi"><button class="utama" id="contoh" type="button">Contoh Kantin</button><button id="kosong" type="button">Kosongkan</button><button id="tambahbaris" type="button">+ Baris</button><button id="tambahkolom" type="button">+ Kolom</button></div>@endif
<div id="pesan" role="status" aria-live="polite"></div>@if($soal)<p class="hint">Ketuk sel target, tulis rumus diawali =, atau ketuk fx untuk memilih fungsi. Saat menulis rumus, ketuk sel lain untuk menyisipkan alamatnya. Escape membatalkan, Enter selesai.</p>@else<p class="hint">Ketuk satu sel untuk berpindah (rentang lama hilang). Seret sel untuk memilih rentang, lalu pakai ribbon untuk Gabung &amp; Tengah / Garis Tepi / Sisipkan Tabel. Tarik titik kuning di pojok sel aktif untuk menyalin rumus (referensi bergeser). Saat menulis rumus, ketuk sel lain untuk menyisipkan alamatnya; Escape membatalkan tulisan, Enter selesai dan pindah ke bawah. Fungsi: SUM AVERAGE MAX MIN COUNT COUNTA IF SUMIF COUNTIF AVERAGEIF MEDIAN LARGE SMALL AND OR NOT VLOOKUP INDEX MATCH SQRT ABS ROUND POWER MOD INT PRODUCT.</p>@endif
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
