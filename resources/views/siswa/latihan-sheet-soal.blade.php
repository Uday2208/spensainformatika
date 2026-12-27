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
 data-fungsi="{{ $soal?->fungsi ?? '' }}"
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
@unless($soal)
<div class="ls-ribbon" id="ls-ribbon">
<div class="ls-rtabs" role="tablist" aria-label="Ribbon">
<button type="button" data-lstab="home" class="on">Home</button><button type="button" data-lstab="insert">Insert</button><button type="button" data-lstab="formulas">Formulas</button><button type="button" data-lstab="data">Data</button><button type="button" data-lstab="view">View</button>
</div>
<div class="ls-rpanel on" data-lspanel="home">
<div class="ls-rgroup"><div class="ls-rrow">
<button type="button" id="ls-undo" title="Undo">↩ Undo</button>
<button type="button" id="ls-redo" title="Redo">↪ Redo</button>
<button type="button" id="ls-copy">⧉ Copy</button>
<button type="button" id="ls-paste">▣ Paste</button>
</div><div class="ls-rlabel">Clipboard</div></div>
<div class="ls-rgroup"><div class="ls-rrow">
<button type="button" id="ls-bold" title="Bold"><b>B</b></button>
<button type="button" id="ls-italic" title="Italic"><i>I</i></button>
<button type="button" id="ls-underline" title="Underline"><u>U</u></button>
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
<span class="ls-dd"><button type="button" data-lsdd="ls-fontcolor-menu" title="Font Color"><b class="ls-fontcolor-a">A</b> ▾</button><span class="ls-ddmenu" id="ls-fontcolor-menu"><span class="ls-pal" id="ls-text-colors"></span></span></span>
<span class="ls-dd"><button type="button" data-lsdd="ls-fillcolor-menu" title="Fill Color">🪣 ▾</button><span class="ls-ddmenu" id="ls-fillcolor-menu"><span class="ls-pal" id="ls-bg-colors"></span></span></span>
</div><div class="ls-rrow">
<span class="ls-dd"><button type="button" data-lsdd="ls-borders-menu">▦ Borders ▾</button><span class="ls-ddmenu" id="ls-borders-menu">
<button type="button" data-lsborder="all">▦ All Borders</button>
<button type="button" data-lsborder="outside">▢ Outside Borders</button>
<button type="button" data-lsborder="bottom">▁ Bottom Border</button>
<button type="button" data-lsborder="none">✕ No Border</button>
</span></span>
</div><div class="ls-rlabel">Font</div></div>
<div class="ls-rgroup"><div class="ls-rrow">
<span class="ls-dd"><button type="button" data-lsdd="ls-align-menu">☰ Alignment ▾</button><span class="ls-ddmenu" id="ls-align-menu"><button type="button" data-lsalign="left">⬅ Align Left</button><button type="button" data-lsalign="center">↔ Center</button><button type="button" data-lsalign="right">➡ Align Right</button></span></span>
<button type="button" id="ls-merge">Merge &amp; Center</button>
<button type="button" id="ls-unmerge">Unmerge Cells</button>
</div><div class="ls-rlabel">Alignment</div></div>
<div class="ls-rgroup"><div class="ls-rrow">
<span class="ls-dd"><button type="button" data-lsdd="ls-numfmt-menu"><span id="ls-numfmt-label">General</span> ▾</button><span class="ls-ddmenu" id="ls-numfmt-menu">
<button type="button" data-lsfmt="general">General</button>
<button type="button" data-lsfmt="number">Number</button>
<button type="button" data-lsfmt="currency">Currency</button>
<button type="button" data-lsfmt="percentage">Percentage</button>
<button type="button" data-lsfmt="date">Date</button>
</span></span>
</div><div class="ls-rlabel">Number</div></div>
<div class="ls-rgroup"><div class="ls-rrow">
<span class="ls-dd"><button type="button" data-lsdd="ls-insert-menu">Insert ▾</button><span class="ls-ddmenu" id="ls-insert-menu">
<button type="button" data-lsinscell="rows">Insert Rows</button>
<button type="button" data-lsinscell="cols">Insert Columns</button>
</span></span>
<span class="ls-dd"><button type="button" data-lsdd="ls-delete-menu">Delete ▾</button><span class="ls-ddmenu" id="ls-delete-menu">
<button type="button" data-lsdelcell="rows">Delete Rows</button>
<button type="button" data-lsdelcell="cols">Delete Columns</button>
</span></span>
</div><div class="ls-rlabel">Cells</div></div>
</div>
<div class="ls-rpanel" data-lspanel="insert">
<div class="ls-rgroup"><div class="ls-rrow">
<span class="ls-dd"><button type="button" data-lsdd="ls-chart-menu">📊 Insert Chart ▾</button><span class="ls-ddmenu" id="ls-chart-menu"><button type="button" data-lschart="column">📊 Column</button><button type="button" data-lschart="pie">🥧 Pie</button><button type="button" data-lschart="line">📈 Line</button></span></span>
<button type="button" id="ls-insert-table">▦ Insert Table</button>
</div><div class="ls-rlabel">Charts &amp; Tables</div></div>
</div>
<div class="ls-rpanel" data-lspanel="formulas">
<div class="ls-rgroup"><div class="ls-rrow">
<span class="ls-dd"><button type="button" data-lsdd="ls-func-menu"><i>fx</i> Insert Function ▾</button><span class="ls-ddmenu" id="ls-func-menu"></span></span>
<span class="ls-dd"><button type="button" data-lsdd="ls-autosum-menu">Σ AutoSum ▾</button><span class="ls-ddmenu" id="ls-autosum-menu"><button type="button" data-lsautosum="SUM">SUM</button><button type="button" data-lsautosum="AVERAGE">AVERAGE</button><button type="button" data-lsautosum="MAX">MAX</button><button type="button" data-lsautosum="MIN">MIN</button><button type="button" data-lsautosum="COUNT">COUNT</button></span></span>
</div><div class="ls-rlabel">Function Library</div></div>
</div>
<div class="ls-rpanel" data-lspanel="data">
<div class="ls-rgroup"><div class="ls-rrow">
<button type="button" id="ls-sort-asc">A↓ Sort A to Z</button>
<button type="button" id="ls-sort-desc">Z↓ Sort Z to A</button>
<button type="button" id="ls-range">▦ Select Range</button>
<button type="button" id="ls-filter">⧩ Filter</button>
<button type="button" id="ls-clear-filter">✕ Clear Filter</button>
</div><div class="ls-rlabel">Sort &amp; Filter</div></div>
</div>
<div class="ls-rpanel" data-lspanel="view">
<div class="ls-rgroup"><div class="ls-rrow">
<span class="ls-dd"><button type="button" data-lsdd="ls-freeze-menu" id="ls-freeze">▦ Freeze Panes ▾</button><span class="ls-ddmenu" id="ls-freeze-menu">
<button type="button" data-lsfreeze="sel">Freeze Panes</button>
<button type="button" data-lsfreeze="top">Freeze Top Row</button>
<button type="button" data-lsfreeze="first">Freeze First Column</button>
<button type="button" data-lsfreeze="off">Unfreeze Panes</button>
</span></span>
<span class="ls-dd"><button type="button" data-lsdd="ls-hide-menu">◫ Hide &amp; Unhide ▾</button><span class="ls-ddmenu" id="ls-hide-menu">
<button type="button" data-lshide="rows">Hide Rows</button>
<button type="button" data-lshide="cols">Hide Columns</button>
<button type="button" data-lshide="unrows">Unhide Rows</button>
<button type="button" data-lshide="uncols">Unhide Columns</button>
</span></span>
<button type="button" id="ls-gridlines">▩ Gridlines</button>
</div><div class="ls-rlabel">Show</div></div>
</div>
</div>
@endunless
<div id="ls-chart" hidden><canvas id="ls-chart-canvas" width="600" height="360"></canvas><button type="button" id="ls-chart-close">Close</button></div>
<div class="bar"><div class="addr" id="addr">{{ $soal?->sel_target ?? 'D2' }}</div><button id="fxbtn" type="button" aria-label="Pilih fungsi" aria-haspopup="true">fx ▾</button><input id="formula" aria-label="Kotak rumus" placeholder="Tulis isi sel di sini" autocomplete="off"></div>
<div id="menu"></div>
@if($soal)<div class="ls-chip-fungsi"><span>Fungsi soal ini:</span><button type="button" id="ls-chip" data-f="{{ strtoupper($soal->fungsi) }}">{{ strtoupper($soal->fungsi) }}</button></div>@endif
<div class="hasil" aria-live="polite">Hasil: <b id="hasil">—</b></div>
<div class="gridwrap ls-tabel-geser"><table id="grid"></table></div>
<div id="ls-filter-menu" role="dialog" aria-label="Filter kolom"></div>
@if(!$soal)<div class="aksi"><button class="utama" id="contoh" type="button">Contoh Kantin</button><button id="kosong" type="button">Kosongkan</button><button id="tambahbaris" type="button">+ Baris</button><button id="tambahkolom" type="button">+ Kolom</button></div>@endif
<div id="pesan" role="status" aria-live="polite"></div>@if($soal)<p class="hint">Ketuk sel target, tulis rumus diawali =, atau ketuk fx untuk memilih fungsi. Saat menulis rumus, ketuk sel lain untuk menyisipkan alamatnya. Escape membatalkan, Enter selesai.</p>@else<p class="hint">Ketuk satu sel untuk berpindah (rentang lama hilang). Seret sel untuk memilih rentang, lalu pakai ribbon untuk Merge &amp; Center / Borders / Insert Table. Tarik titik kuning di pojok sel aktif untuk menyalin rumus (referensi bergeser). Saat menulis rumus, ketuk sel lain untuk menyisipkan alamatnya; Escape membatalkan tulisan, Enter selesai dan pindah ke bawah. Fungsi: SUM AVERAGE MAX MIN COUNT COUNTA IF SUMIF COUNTIF AVERAGEIF MEDIAN LARGE SMALL AND OR NOT VLOOKUP INDEX MATCH SQRT ABS ROUND POWER MOD INT PRODUCT.</p>@endif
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
