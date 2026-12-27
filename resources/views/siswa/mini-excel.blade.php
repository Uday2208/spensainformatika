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
<title>{{ ($mode ?? 'excel') === 'learn' ? 'Learn — SPENSA Mini Excel' : 'Excel Mini — Latihan Bebas' }}</title>
<link rel="stylesheet" href="{{ asset('css/spensa-mini-excel.css') }}">
</head>
<body data-mode="{{ $mode ?? 'excel' }}">
@isset($studentName)
<p class="student-name" hidden>{{ $studentName }}</p>
@endisset
<header>
 <div class="hrow"><a class="backLink" href="{{ route('siswa.latihan-sheet') }}">← Latihan Sheet</a><div class="logo">SPENSA <span>Mini Excel</span></div><span class="ver">SPENSA Mini Excel</span><span id="saveStatus">Not saved yet</span></div>
 <div class="modes"><button id="modeExcelBtn" class="on">Workbook</button><button id="modeLearnBtn">Learn</button></div>
</header>
<main>
<section id="excelView">
 <div class="ribbon" id="ribbon">
  <div class="rtabs" role="tablist">
   <button data-tab="file">File</button><button data-tab="home" class="on">Home</button><button data-tab="insert">Insert</button><button data-tab="formulas">Formulas</button><button data-tab="data">Data</button><button data-tab="view">View</button>
  </div>
  <div class="rpanel" data-panel="file">
   <div class="rgroup"><div class="rrow">
    <button class="rbtn big" id="newBtn"><span class="ic">▦</span>New</button>
    <button class="rbtn big" id="exampleBtn"><span class="ic">▤</span>Example</button>
   </div><div class="rlabel">Workbook</div></div>
   <div class="rgroup"><div class="rrow">
    <button class="rbtn big" id="undoBtn"><span class="ic">↩</span>Undo</button>
    <button class="rbtn big" id="redoBtn"><span class="ic">↪</span>Redo</button>
   </div><div class="rlabel">History</div></div>
  </div>
  <div class="rpanel on" data-panel="home">
   <div class="rgroup"><div class="rrow">
    <button class="rbtn big" id="copyBtn"><span class="ic">⧉</span>Copy</button>
    <button class="rbtn big" id="pasteBtn"><span class="ic">▣</span>Paste</button>
   </div><div class="rlabel">Clipboard</div></div>
   <div class="rgroup"><div class="rrow">
    <button class="rbtn" id="boldBtn" title="Bold"><b>B</b></button>
    <button class="rbtn" id="italicBtn" title="Italic"><i>I</i></button>
    <button class="rbtn" id="underlineBtn" title="Underline"><u>U</u></button>
    <span class="dd"><button class="rbtn" data-dd="fontColorMenu" title="Font Color"><b class="fontColorA">A</b> ▾</button>
     <span class="ddmenu" id="fontColorMenu"><span class="pal" id="textColors"></span></span></span>
    <span class="dd"><button class="rbtn" data-dd="fillColorMenu" title="Fill Color">🪣 ▾</button>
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
    <span class="dd"><button class="rbtn" data-dd="bordersMenu">▦ Borders ▾</button>
     <span class="ddmenu" id="bordersMenu">
      <button data-border="all">▦ All Borders</button>
      <button data-border="outside">▢ Outside Borders</button>
      <button data-border="bottom">▁ Bottom Border</button>
      <button data-border="none">✕ No Border</button>
     </span></span>
   </div><div class="rlabel">Font</div></div>
   <div class="rgroup"><div class="rrow">
    <span class="dd"><button class="rbtn" data-dd="alignMenu">☰ Alignment ▾</button>
     <span class="ddmenu" id="alignMenu">
      <button data-align="left">⬅ Align Left</button>
      <button data-align="center">↔ Center</button>
      <button data-align="right">➡ Align Right</button>
     </span></span>
    <button class="rbtn" id="mergeBtn">Merge &amp; Center</button>
    <button class="rbtn" id="splitBtn">Unmerge Cells</button>
   </div><div class="rlabel">Alignment</div></div>
   <div class="rgroup"><div class="rrow">
    <span class="dd"><button class="rbtn" data-dd="numFmtMenu"><span id="numFmtLabel">General</span> ▾</button>
     <span class="ddmenu" id="numFmtMenu">
      <button data-fmt="general">General</button>
      <button data-fmt="number">Number</button>
      <button data-fmt="currency">Currency</button>
      <button data-fmt="percentage">Percentage</button>
      <button data-fmt="date">Date</button>
     </span></span>
   </div><div class="rlabel">Number</div></div>
   <div class="rgroup"><div class="rrow">
    <span class="dd"><button class="rbtn" data-dd="insertMenu">Insert ▾</button>
     <span class="ddmenu" id="insertMenu">
      <button data-inscell="rows">Insert Rows</button>
      <button data-inscell="cols">Insert Columns</button>
      <button data-inscell="sheet">Insert Sheet</button>
     </span></span>
    <span class="dd"><button class="rbtn" data-dd="deleteMenu">Delete ▾</button>
     <span class="ddmenu" id="deleteMenu">
      <button data-delcell="rows">Delete Rows</button>
      <button data-delcell="cols">Delete Columns</button>
      <button data-delcell="sheet">Delete Sheet</button>
     </span></span>
   </div><div class="rrow">
    <button class="rbtn" id="addRowBtn">+ Rows</button>
    <button class="rbtn" id="addColBtn">+ Columns</button>
   </div><div class="rlabel">Cells</div></div>
  </div>
  <div class="rpanel" data-panel="insert">
   <div class="rgroup"><div class="rrow">
    <span class="dd"><button class="rbtn big" data-dd="chartMenu"><span class="ic">📊</span>Insert Chart ▾</button>
     <span class="ddmenu" id="chartMenu">
      <button id="chartBarBtn">📊 Column</button>
      <button id="chartPieBtn">🥧 Pie</button>
      <button id="chartLineBtn">📈 Line</button>
     </span></span>
    <button class="rbtn big" id="insertSheetBtn"><span class="ic">▤</span>Sheet</button>
    <button class="rbtn big" id="insertTableBtn"><span class="ic">▦</span>Insert Table</button>
   </div><div class="rlabel">Charts &amp; Table</div></div>
  </div>
  <div class="rpanel" data-panel="formulas">
   <div class="rgroup"><div class="rrow">
    <span class="dd"><button class="rbtn big" data-dd="funcMenu"><span class="ic"><i>fx</i></span>Insert Function ▾</button>
     <span class="ddmenu" id="funcMenu"></span></span>
    <span class="dd"><button class="rbtn big" data-dd="autosumMenu"><span class="ic">Σ</span>AutoSum ▾</button>
     <span class="ddmenu" id="autosumMenu">
      <button data-autosum="SUM">SUM</button>
      <button data-autosum="AVERAGE">AVERAGE</button>
      <button data-autosum="MAX">MAX</button>
      <button data-autosum="MIN">MIN</button>
      <button data-autosum="COUNT">COUNT</button>
     </span></span>
   </div><div class="rlabel">Function Library</div></div>
  </div>
  <div class="rpanel" data-panel="data">
   <div class="rgroup"><div class="rrow">
    <button class="rbtn big" id="sortAscBtn"><span class="ic">A↓</span>Sort A to Z</button>
    <button class="rbtn big" id="sortDescBtn"><span class="ic">Z↓</span>Sort Z to A</button>
    <button class="rbtn big" id="rangeBtn"><span class="ic">▦</span>Select Range</button>
    <button class="rbtn big" id="filterBtn"><span class="ic">⧩</span>Filter</button>
    <button class="rbtn big" id="clearFilterBtn"><span class="ic">✕</span>Clear Filter</button>
   </div><div class="rlabel">Sort &amp; Filter</div></div>
  </div>
  <div class="rpanel" data-panel="view">
   <div class="rgroup"><div class="rrow">
    <span class="dd"><button class="rbtn big" data-dd="freezeMenu" id="freezeBtn"><span class="ic">▦</span>Freeze Panes ▾</button>
     <span class="ddmenu" id="freezeMenu">
      <button data-freeze="sel">Freeze Panes</button>
      <button data-freeze="top">Freeze Top Row</button>
      <button data-freeze="first">Freeze First Column</button>
      <button data-freeze="off">Unfreeze Panes</button>
     </span></span>
    <span class="dd"><button class="rbtn big" data-dd="hideMenu"><span class="ic">◫</span>Hide &amp; Unhide ▾</button>
     <span class="ddmenu" id="hideMenu">
      <button data-hide="rows">Hide Rows</button>
      <button data-hide="cols">Hide Columns</button>
      <button data-hide="unrows">Unhide Rows</button>
      <button data-hide="uncols">Unhide Columns</button>
     </span></span>
    <button class="rbtn big" id="gridlinesBtn"><span class="ic">▩</span>Gridlines</button>
   </div><div class="rlabel">Show</div></div>
  </div>
 </div>
 <div id="gridWrap"><table id="grid"></table><div id="fillHandle" title="Seret titik ini untuk menyalin isi/rumus"><i></i></div></div>
 <div class="sheets" id="sheetTabs"></div>
 <div class="formulaBar">
  <div class="frow"><div id="addr">A1</div><input id="fxInput" placeholder="Type a value or a formula starting with =" autocomplete="off" autocapitalize="off"><button id="enterBtn" class="primary">Enter ⏎</button></div>
  <div class="quick">
   <button id="fxBtn"><i>fx</i> Insert Function ▾</button>
   <button data-ins="=">=</button><button data-ins="+">+</button><button data-ins="-">−</button><button data-ins="*">×</button><button data-ins="/">÷</button><button data-ins=":">:</button><button data-ins="(">(</button><button data-ins=")">)</button><button data-ins="%">%</button><button data-ins=";">;</button><button data-ins=",">,</button>
  </div>
  <div id="fxMenu" role="dialog" aria-label="Insert Function">
   <div id="fxHead"><span><i>fx</i> Insert Function — seret kepala ini untuk menggeser panel</span><button id="fxClose" aria-label="Tutup panel fungsi">×</button></div>
   <div id="fxList"></div>
  </div>
  <div id="msg">Ketuk sel, lalu ketik isinya. Untuk memilih rentang: <b>seret jari/mouse dari sel awal ke sel akhir</b> (atau Data &gt; Select Range), lalu Home &gt; Merge &amp; Center / Borders. Titik kuning di pojok kanan bawah sel terpilih: <b>seret titik itu</b> untuk menyalin isi/rumus ke sel lain. Rumus diawali tanda = contoh <code>=SUM(B2:B6)</code>. Saat menulis rumus, ketuk sel lain untuk menyisipkan alamatnya.</div>
 </div>
</section>
<section id="learnView" class="hidden"></section>
</main>
<div id="filterMenu"></div>
<div class="modal" id="chartModal"><div class="sheetBox">
 <h3 id="chartTitle" class="chartTitle">Chart</h3>
 <canvas id="chartCanvas" width="600" height="400"></canvas>
 <p><small>Chart diambil dari rentang terpilih. Ubah data di sheet, lalu buka lagi chart-nya untuk melihat perubahan.</small></p>
 <button class="primary chartClose" id="chartClose">Close</button>
</div></div>
<div class="modal" id="confirmModal"><div class="sheetBox confirmBox" role="alertdialog" aria-modal="true" aria-labelledby="confirmTitle" aria-describedby="confirmText">
 <h3 id="confirmTitle">Konfirmasi</h3>
 <p id="confirmText"></p>
 <div class="confirmBtns"><button id="confirmCancel">Batal</button><button class="danger" id="confirmOk">Hapus</button></div>
</div></div>
<script src="{{ asset('js/spensa-mini-excel.js') }}" defer></script>
</body>
</html>
