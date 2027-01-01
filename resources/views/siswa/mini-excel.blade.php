{{--
    SPENSA Mini Excel — tampilan (view) saja.
    Integrasi backend (akun, database, soal, hasil siswa) dikerjakan terpisah.
    Tanpa backend pun tampilan ini jalan penuh: data contoh + localStorage.

    Variabel Blade opsional dari controller (semua boleh kosong):
      $studentName   : nama siswa yang login
      $initialProgress : array progres awal, mis. ['done'=>[0=>1],'points'=>10]
      $saveProgressUrl : URL POST simpan progres (kosong = nonaktif)
--}}
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>{{ ($mode ?? 'excel') === 'learn' ? 'Pelajari — SPENSA Mini Excel' : 'SPENSA Mini Excel — Latihan Bebas' }}</title>
<link rel="stylesheet" href="{{ asset('css/spensa-mini-excel.css').'?v='.(@filemtime(public_path('css/spensa-mini-excel.css')) ?: '1') }}">
</head>
<body data-mode="{{ $mode ?? 'excel' }}">
@isset($studentName)
<p class="student-name" hidden>{{ $studentName }}</p>
@endisset
<header>
 <div class="hrow"><a class="backLink" href="{{ route('siswa.latihan-sheet') }}">← Latihan Lembar Kerja</a><div class="logo">SPENSA <span>Mini Excel</span></div><span class="ver">SPENSA Mini Excel</span><span id="saveStatus">Belum tersimpan</span></div>
 <div class="modes"><button id="modeExcelBtn" class="on">Lembar Kerja</button><button id="modeLearnBtn">Pelajari</button></div>
</header>
<main>
<section id="excelView">
 <div class="ribbon" id="ribbon">
  <div class="rtabs" role="tablist">
   <button data-tab="file">Berkas</button><button data-tab="home" class="on">Beranda</button><button data-tab="insert">Sisipkan</button><button data-tab="formulas">Rumus</button><button data-tab="data">Data</button><button data-tab="view">Tampilan</button>
  </div>
  <div class="rpanel" data-panel="file">
   <div class="rgroup"><div class="rrow">
    <button class="rbtn big" id="newBtn"><span class="ic">▦</span>Baru</button>
    <button class="rbtn big" id="exampleBtn"><span class="ic">▤</span>Contoh</button>
   </div><div class="rlabel">Lembar Kerja</div></div>
   <div class="rgroup"><div class="rrow">
    <button class="rbtn big" id="undoBtn"><span class="ic">↩</span>Urungkan</button>
    <button class="rbtn big" id="redoBtn"><span class="ic">↪</span>Ulangi</button>
   </div><div class="rlabel">Riwayat</div></div>
  </div>
  <div class="rpanel on" data-panel="home">
   <div class="rgroup"><div class="rrow">
    <button class="rbtn big" id="copyBtn"><span class="ic">⧉</span>Salin</button>
    <button class="rbtn big" id="pasteBtn"><span class="ic">▣</span>Tempel</button>
   </div><div class="rlabel">Papan Klip</div></div>
   <div class="rgroup"><div class="rrow">
    <button class="rbtn" id="boldBtn" title="Tebal"><b>B</b></button>
    <button class="rbtn" id="italicBtn" title="Miring"><i>I</i></button>
    <button class="rbtn" id="underlineBtn" title="Garis Bawah"><u>U</u></button>
    <span class="dd"><button class="rbtn" data-dd="fontColorMenu" title="Warna Huruf"><b class="fontColorA">A</b> ▾</button>
     <span class="ddmenu" id="fontColorMenu"><span class="pal" id="textColors"></span></span></span>
    <span class="dd"><button class="rbtn" data-dd="fillColorMenu" title="Warna Isi">🪣 ▾</button>
     <span class="ddmenu" id="fillColorMenu"><span class="pal" id="bgColors"></span></span></span>
   </div><div class="rrow">
    <span class="dd"><button class="rbtn" data-dd="fontFamilyMenu" title="Jenis huruf"><span id="fontFamilyLabel">Calibri</span> ▾</button>
     <span class="ddmenu" id="fontFamilyMenu">
      <button data-fontfamily="Calibri">Calibri</button>
      <button data-fontfamily="Arial">Arial</button>
      <button data-fontfamily="Georgia">Georgia</button>
      <button data-fontfamily="Times New Roman">Times New Roman</button>
      <button data-fontfamily="Courier New">Courier New</button>
      <button data-fontfamily="Verdana">Verdana</button>
     </span></span>
    <span class="dd"><button class="rbtn" data-dd="fontSizeMenu" title="Ukuran huruf"><span id="fontSizeLabel">14</span> ▾</button>
     <span class="ddmenu" id="fontSizeMenu">
      <button data-fontsize="10">10</button>
      <button data-fontsize="11">11</button>
      <button data-fontsize="12">12</button>
      <button data-fontsize="14">14</button>
      <button data-fontsize="16">16</button>
      <button data-fontsize="18">18</button>
      <button data-fontsize="20">20</button>
      <button data-fontsize="24">24</button>
     </span></span>
    <span class="dd"><button class="rbtn" data-dd="bordersMenu">▦ Garis Tepi ▾</button>
     <span class="ddmenu" id="bordersMenu">
      <button data-border="all">▦ Semua Garis Tepi</button>
      <button data-border="outside">▢ Garis Tepi Luar</button>
      <button data-border="bottom">▁ Garis Tepi Bawah</button>
      <button data-border="none">✕ Tanpa Garis Tepi</button>
     </span></span>
   </div><div class="rlabel">Huruf</div></div>
   <div class="rgroup"><div class="rrow">
    <span class="dd"><button class="rbtn" data-dd="alignMenu">☰ Perataan ▾</button>
     <span class="ddmenu" id="alignMenu">
      <button data-align="left">⬅ Rata Kiri</button>
      <button data-align="center">↔ Tengah</button>
      <button data-align="right">➡ Rata Kanan</button>
     </span></span>
    <button class="rbtn" id="mergeBtn">Gabung &amp; Tengah</button>
    <button class="rbtn" id="splitBtn">Pisah Sel</button>
   </div><div class="rlabel">Perataan</div></div>
   <div class="rgroup"><div class="rrow">
    <span class="dd"><button class="rbtn" data-dd="numFmtMenu"><span id="numFmtLabel">Umum</span> ▾</button>
     <span class="ddmenu" id="numFmtMenu">
      <button data-fmt="general">Umum</button>
      <button data-fmt="number">Angka</button>
      <button data-fmt="currency">Mata Uang</button>
      <button data-fmt="percentage">Persentase</button>
      <button data-fmt="date">Tanggal</button>
     </span></span>
   </div><div class="rlabel">Angka</div></div>
   <div class="rgroup"><div class="rrow">
    <span class="dd"><button class="rbtn" data-dd="insertMenu">Sisipkan ▾</button>
     <span class="ddmenu" id="insertMenu">
      <button data-inscell="rows">Sisipkan Baris</button>
      <button data-inscell="cols">Sisipkan Kolom</button>
      <button data-inscell="sheet">Sisipkan Lembar</button>
     </span></span>
    <span class="dd"><button class="rbtn" data-dd="deleteMenu">Hapus ▾</button>
     <span class="ddmenu" id="deleteMenu">
      <button data-delcell="rows">Hapus Baris</button>
      <button data-delcell="cols">Hapus Kolom</button>
      <button data-delcell="sheet">Hapus Lembar</button>
     </span></span>
   </div><div class="rrow">
    <button class="rbtn" id="addRowBtn">+ Baris</button>
    <button class="rbtn" id="addColBtn">+ Kolom</button>
   </div><div class="rlabel">Sel</div></div>
  </div>
  <div class="rpanel" data-panel="insert">
   <div class="rgroup"><div class="rrow">
    <span class="dd"><button class="rbtn big" data-dd="chartMenu"><span class="ic">📊</span>Sisipkan Grafik ▾</button>
     <span class="ddmenu" id="chartMenu">
      <button id="chartBarBtn">📊 Batang</button>
      <button id="chartPieBtn">🥧 Lingkaran</button>
      <button id="chartLineBtn">📈 Garis</button>
     </span></span>
    <button class="rbtn big" id="insertSheetBtn"><span class="ic">▤</span>Lembar</button>
    <button class="rbtn big" id="insertTableBtn"><span class="ic">▦</span>Sisipkan Tabel</button>
   </div><div class="rlabel">Grafik &amp; Tabel</div></div>
  </div>
  <div class="rpanel" data-panel="formulas">
   <div class="rgroup"><div class="rrow">
    <span class="dd"><button class="rbtn big" data-dd="funcMenu"><span class="ic"><i>fx</i></span>Sisipkan Fungsi ▾</button>
     <span class="ddmenu" id="funcMenu"></span></span>
    <span class="dd"><button class="rbtn big" data-dd="autosumMenu"><span class="ic">Σ</span>Jumlah Otomatis ▾</button>
     <span class="ddmenu" id="autosumMenu">
      <button data-autosum="SUM">SUM</button>
      <button data-autosum="AVERAGE">AVERAGE</button>
      <button data-autosum="MAX">MAX</button>
      <button data-autosum="MIN">MIN</button>
      <button data-autosum="COUNT">COUNT</button>
     </span></span>
   </div><div class="rlabel">Pustaka Fungsi</div></div>
  </div>
  <div class="rpanel" data-panel="data">
   <div class="rgroup"><div class="rrow">
    <button class="rbtn big" id="sortAscBtn"><span class="ic">A↓</span>Urut A ke Z</button>
    <button class="rbtn big" id="sortDescBtn"><span class="ic">Z↓</span>Urut Z ke A</button>
    <button class="rbtn big" id="rangeBtn"><span class="ic">▦</span>Pilih Rentang</button>
    <button class="rbtn big" id="filterBtn"><span class="ic">⧩</span>Saring</button>
    <button class="rbtn big" id="clearFilterBtn"><span class="ic">✕</span>Hapus Saringan</button>
   </div><div class="rlabel">Urut &amp; Saring</div></div>
  </div>
  <div class="rpanel" data-panel="view">
   <div class="rgroup"><div class="rrow">
    <span class="dd"><button class="rbtn big" data-dd="freezeMenu" id="freezeBtn"><span class="ic">▦</span>Bekukan Panel ▾</button>
     <span class="ddmenu" id="freezeMenu">
      <button data-freeze="sel">Bekukan Panel</button>
      <button data-freeze="top">Bekukan Baris Atas</button>
      <button data-freeze="first">Bekukan Kolom Pertama</button>
      <button data-freeze="off">Lepas Bekuan Panel</button>
     </span></span>
    <span class="dd"><button class="rbtn big" data-dd="hideMenu"><span class="ic">◫</span>Sembunyi &amp; Tampilkan ▾</button>
     <span class="ddmenu" id="hideMenu">
      <button data-hide="rows">Sembunyikan Baris</button>
      <button data-hide="cols">Sembunyikan Kolom</button>
      <button data-hide="unrows">Tampilkan Baris</button>
      <button data-hide="uncols">Tampilkan Kolom</button>
     </span></span>
    <button class="rbtn big" id="gridlinesBtn"><span class="ic">▩</span>Garis Kisi</button>
   </div><div class="rlabel">Tampilkan</div></div>
  </div>
 </div>
 <div id="gridWrap"><table id="grid"></table><div id="fillHandle" title="Seret titik ini untuk menyalin isi/rumus"><i></i></div></div>
 <div class="sheets" id="sheetTabs"></div>
 <div class="formulaBar">
  <div class="frow"><div id="addr">A1</div><input id="fxInput" placeholder="Ketik nilai atau rumus yang diawali =" autocomplete="off" autocapitalize="off"><button id="enterBtn" class="primary">Enter ⏎</button></div>
  <div class="quick">
   <button id="fxBtn"><i>fx</i> Sisipkan Fungsi ▾</button>
   <button data-ins="=">=</button><button data-ins="+">+</button><button data-ins="-">−</button><button data-ins="*">×</button><button data-ins="/">÷</button><button data-ins=":">:</button><button data-ins="(">(</button><button data-ins=")">)</button><button data-ins="%">%</button><button data-ins=";">;</button><button data-ins=",">,</button>
  </div>
  <div id="fxMenu" role="dialog" aria-label="Sisipkan Fungsi">
   <div id="fxHead"><span><i>fx</i> Sisipkan Fungsi — seret kepala ini untuk menggeser panel</span><button id="fxClose" aria-label="Tutup panel fungsi">×</button></div>
   <div id="fxList"></div>
  </div>
  <div id="msg">Ketuk sel, lalu ketik isinya. Untuk memilih rentang: <b>seret jari/tetikus dari sel awal ke sel akhir</b> (atau Data &gt; Pilih Rentang), lalu Beranda &gt; Gabung &amp; Tengah / Garis Tepi. Titik kuning di pojok kanan bawah sel terpilih: <b>seret titik itu</b> untuk menyalin isi/rumus ke sel lain. Rumus diawali tanda = contoh <code>=SUM(B2:B6)</code>. Saat menulis rumus, ketuk sel lain untuk menyisipkan alamatnya.</div>
 </div>
</section>
<section id="learnView" class="hidden"></section>
</main>
<div id="filterMenu"></div>
<div class="modal" id="chartModal"><div class="sheetBox">
 <h3 id="chartTitle" class="chartTitle">Grafik</h3>
 <canvas id="chartCanvas" width="600" height="400"></canvas>
 <p><small>Grafik diambil dari rentang terpilih. Ubah data di lembar, lalu buka lagi grafiknya untuk melihat perubahan.</small></p>
 <button class="primary chartClose" id="chartClose">Tutup</button>
</div></div>
<div class="modal" id="confirmModal"><div class="sheetBox confirmBox" role="alertdialog" aria-modal="true" aria-labelledby="confirmTitle" aria-describedby="confirmText">
 <h3 id="confirmTitle">Konfirmasi</h3>
 <p id="confirmText"></p>
 <div class="confirmBtns"><button id="confirmCancel">Batal</button><button class="danger" id="confirmOk">Hapus</button></div>
</div></div>
<script src="{{ asset('js/spensa-mini-excel.js').'?v='.(@filemtime(public_path('js/spensa-mini-excel.js')) ?: '1') }}" defer></script>
</body>
</html>
