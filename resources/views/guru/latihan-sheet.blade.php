@extends('layouts.app')
@section('title','Latihan Sheet')
@section('page_title','Latihan Sheet')
@section('content')
<div class="max-w-5xl mx-auto p-3 sm:p-4 space-y-5 min-w-0">
 <h1 class="text-2xl font-bold">Latihan Sheet</h1>
 @if(session('success'))<p role="status" class="bg-emerald-100 p-3 rounded">{{ session('success') }}</p>@endif
 @if($errors->any())<p role="alert" class="bg-red-100 p-3 rounded">{{ $errors->first() }}</p>@endif
 <div class="flex gap-2 flex-wrap">
  <a class="border rounded px-4 py-2 {{ $tab==='kelola'?'bg-emerald-700 text-white':'' }}" href="{{ route('guru.latihan-sheet',['tab'=>'kelola']) }}">Kelola Soal</a>
  <a class="border rounded px-4 py-2 {{ $tab==='hasil'?'bg-emerald-700 text-white':'' }}" href="{{ route('guru.latihan-sheet',['tab'=>'hasil']) }}">Hasil Siswa</a>
 </div>
 @if($tab==='kelola')
 <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5">
    <div class="flex items-center gap-2 mb-4">
        <div class="w-6 h-6 bg-slate-100 rounded-lg flex items-center justify-center"><svg class="w-3.5 h-3.5 text-slate-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"></path></svg></div>
        <h3 class="font-bold text-slate-700 text-sm">Filter Tampilan</h3>
    </div>
    <form method="GET" class="grid grid-cols-1 sm:grid-cols-3 gap-3"><input type="hidden" name="tab" value="kelola"><input type="hidden" name="tampil" value="1">
        <div>
            <label for="ls-kelas" class="block text-xs font-semibold text-slate-500 mb-1.5 uppercase tracking-wide">Filter Kelas</label>
            <select name="kelas" id="ls-kelas" class="w-full text-sm bg-slate-50 border border-slate-200 rounded-xl px-3 py-2.5 focus:outline-none focus:border-blue-400 focus:ring-2 focus:ring-blue-100 cursor-pointer min-h-[44px]" aria-label="Saring kelas"><option value="">Semua kelas</option>@foreach([7,8,9] as $k)<option @selected(request('kelas')==$k)>{{ $k }}</option>@endforeach</select>
        </div>
        <div>
            <label for="ls-fungsi" class="block text-xs font-semibold text-slate-500 mb-1.5 uppercase tracking-wide">Fungsi</label>
            <select name="fungsi" id="ls-fungsi" class="w-full text-sm bg-slate-50 border border-slate-200 rounded-xl px-3 py-2.5 focus:outline-none focus:border-blue-400 focus:ring-2 focus:ring-blue-100 cursor-pointer min-h-[44px]" aria-label="Saring fungsi"><option value="">Semua fungsi</option>@foreach(['SUM','AVERAGE','MAX','MIN','COUNT','IF'] as $f)<option @selected(request('fungsi')==$f)>{{ $f }}</option>@endforeach</select>
        </div>
        <div class="flex items-end">
            <button type="submit" class="w-full flex items-center justify-center gap-2 px-5 py-2.5 bg-blue-600 hover:bg-blue-700 active:scale-95 text-white font-bold text-sm rounded-xl shadow-md shadow-blue-500/25 min-h-[44px]"><svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path></svg>
                Tampilkan Soal
            </button>
        </div>
    </form>
 </div>
 @if(!$tampil)<div class="p-8 bg-blue-50 border border-blue-200 rounded-2xl shadow-sm text-center flex flex-col items-center justify-center"><div class="w-12 h-12 bg-blue-100 rounded-2xl flex items-center justify-center mb-3"><svg class="w-6 h-6 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg></div><h3 class="text-base font-bold text-blue-800 mb-1">Silakan Pilih Saringan Terlebih Dahulu</h3><p class="text-xs text-blue-700 max-w-md leading-relaxed">Untuk melihat daftar soal, pilih kelas dan fungsi pada filter di atas lalu klik tombol <strong>Tampilkan Soal</strong>. Daftar soal belum ditampilkan agar halaman tetap ringkas.</p></div>
 @elseif($soals->isEmpty())<p class="bg-amber-50 border rounded-xl p-4" role="status">Tidak ada soal untuk saringan ini. Coba kelas, tingkat, atau fungsi lain.</p>
 @else<div class="space-y-2">@foreach($soals as $s)
  <div class="bg-white border rounded-xl px-4 py-3" data-kartu-soal>
   <div class="flex items-center justify-between gap-3">
    <div class="min-w-0"><b class="block truncate">{{ $s->judul }}</b><span class="block text-sm">Kelas {{ $s->kelas }} · {{ ucfirst($s->tingkat) }} · {{ $s->fungsi }}@if(!$s->aktif) · <span class="text-red-700 font-semibold">Nonaktif</span>@endif</span></div>
    <details class="relative shrink-0" data-menu-aksi>
     <summary aria-label="Aksi soal {{ $s->judul }}" class="w-10 h-10 border rounded-full font-bold text-lg leading-10 text-center cursor-pointer list-none select-none">⋮</summary>
     <div data-panel-aksi role="menu" class="absolute right-0 top-11 z-30 w-44 bg-white border rounded-xl shadow-lg p-2">
      <button type="button" data-buka-edit role="menuitem" class="block w-full text-left px-3 py-2 rounded-lg font-semibold">Edit</button>
      @if($s->aktif)<form method="POST" action="{{ route('guru.latihan-sheet.toggle',$s->id) }}">@csrf<button role="menuitem" class="block w-full text-left px-3 py-2 rounded-lg font-semibold">Nonaktifkan</button></form>@endif
     </div>
    </details>
   </div>
   <form method="POST" action="{{ route('guru.latihan-sheet.update',$s->id) }}" class="mt-3 space-y-2 w-full min-w-0 border-t pt-3" data-form-edit hidden>@csrf
     <label class="block text-sm font-semibold">Judul soal<input name="judul" value="{{ $s->judul }}" required class="w-full border rounded p-2"></label>
     <div class="grid grid-cols-1 sm:grid-cols-3 gap-2">
      <label class="block text-sm font-semibold">Kelas<select name="kelas" class="block border rounded p-2">@foreach([7,8,9] as $k)<option @selected($s->kelas==$k)>{{ $k }}</option>@endforeach</select></label>
      <label class="block text-sm font-semibold">Tingkat<select name="tingkat" class="block border rounded p-2">@foreach(['mudah','sedang','sulit'] as $t)<option @selected($s->tingkat===$t)>{{ $t }}</option>@endforeach</select></label>
      <label class="block text-sm font-semibold">Fungsi<select name="fungsi" class="block border rounded p-2">@foreach(['SUM','AVERAGE','MAX','MIN','COUNT','IF'] as $f)<option @selected($s->fungsi===$f)>{{ $f }}</option>@endforeach</select></label></div>
     <label class="block text-sm font-semibold">Cerita soal<textarea name="cerita" required class="w-full border rounded p-2">{{ $s->cerita }}</textarea></label>
     <fieldset class="border rounded p-2 min-w-0 max-w-full"><legend class="text-sm font-semibold">Tabel data soal</legend><p class="text-sm mb-2">Geser tabel ke samping bila kolomnya banyak.</p><div class="overflow-x-auto ls-tabel-geser"><table class="ls-tabel-soal ls-editor-grid">
      @php preg_match('/^([A-Z]+)(\d+)$/',strtoupper($s->sel_target),$mt); $kolomTarget=isset($mt[1])?ord($mt[1])-65:-1; $barisTarget=isset($mt[2])?(int)$mt[2]-1:-1; @endphp
      <thead><tr><th class="ls-corner" aria-hidden="true"></th>@foreach($s->tabel[0]??[] as $ci=>$sel)<th scope="col"><span class="ls-huruf-kolom">{{ chr(65+$ci) }} ·</span><input name="tabel_sel[0][]" value="{{ $sel }}" aria-label="Judul kolom {{ chr(65+$ci) }}"></th>@endforeach</tr></thead>
      <tbody>@foreach(array_slice($s->tabel,1) as $bi=>$baris)@php $ri=$bi+1; @endphp<tr class="{{ $ri===$barisTarget?'ls-baris-target':'' }}"><th scope="row" class="ls-nomor-baris">{{ $ri+1 }}</th>@foreach($baris as $ci=>$sel)<td class="{{ $ri===$barisTarget&&$ci===$kolomTarget?'ls-sel-target':'' }}"><input name="tabel_sel[{{ $ri }}][]" value="{{ $sel }}" class="{{ is_numeric(str_replace(['.',','],'',$sel))&&$sel!==''?'ls-angka':'' }}" @if($ri===$barisTarget&&$ci===$kolomTarget)placeholder="Ketuk di sini" @endif aria-label="Sel {{ chr(65+$ci) }}{{ $ri+1 }}"></td>@endforeach</tr>@endforeach</tbody>
     </table></div></fieldset>
     <label class="block text-sm font-semibold">Sel target<input name="sel_target" value="{{ $s->sel_target }}" required class="border rounded p-2"></label>
     <label class="block text-sm font-semibold">Rumus yang diharapkan<input name="rumus_diharapkan" value="{{ $s->rumus_diharapkan }}" required class="w-full border rounded p-2"></label>
     <label class="block text-sm font-semibold">Cara pemeriksaan<select name="pemeriksaan" class="border rounded p-2"><option value="wajib_fungsi" @selected($s->pemeriksaan==='wajib_fungsi')>Wajib fungsi tertentu</option><option value="bebas" @selected($s->pemeriksaan==='bebas')>Bebas asal hasil benar</option></select></label>
     <label class="block text-sm font-semibold">Petunjuk 1<input name="petunjuk1" value="{{ $s->petunjuk1 }}" required class="w-full border rounded p-2"></label>
     <label class="block text-sm font-semibold">Petunjuk 2<input name="petunjuk2" value="{{ $s->petunjuk2 }}" required class="w-full border rounded p-2"></label>
     <label class="block text-sm font-semibold">Petunjuk 3<input name="petunjuk3" value="{{ $s->petunjuk3 }}" required class="w-full border rounded p-2"></label>
     <div class="flex gap-2 flex-wrap"><button class="bg-emerald-700 text-white rounded px-4 py-2 font-bold">Simpan Edit</button><button type="button" data-tutup-edit class="border rounded px-4 py-2 font-bold">Tutup</button></div>
     <button formnovalidate formaction="{{ route('guru.latihan-sheet.preview') }}" class="border rounded px-4 py-2 font-bold">Coba Sebagai Siswa</button>
    </form>
  </div>@endforeach</div>@endif
 <details @if($errors->any())open @endif class="bg-white border rounded-xl p-4">
  <summary class="font-bold text-lg cursor-pointer">Tambah Soal ▾</summary>
 <form method="POST" action="{{ route('guru.latihan-sheet.store') }}" class="bg-white border rounded-xl p-4 space-y-3">
  @csrf <h2 class="font-bold text-lg">Tambah Soal</h2>
  <label class="block text-sm font-semibold">Judul soal<input name="judul" required placeholder="Judul soal" class="w-full border rounded p-2" aria-label="Judul soal"></label>
  <div class="grid grid-cols-3 gap-2">
   <label class="block text-sm font-semibold">Kelas<select name="kelas" class="block border rounded p-2 font-normal" aria-label="Saring kelas">@foreach([7,8,9] as $k)<option>{{ $k }}</option>@endforeach</select></label>
   <label class="block text-sm font-semibold">Tingkat<select name="tingkat" class="block border rounded p-2 font-normal" aria-label="Tingkat soal">@foreach(['mudah','sedang','sulit'] as $t)<option value="{{ $t }}">{{ ucfirst($t) }}</option>@endforeach</select></label>
   <label class="block text-sm font-semibold">Fungsi<select name="fungsi" class="block border rounded p-2 font-normal" aria-label="Fungsi soal">@foreach(['SUM','AVERAGE','MAX','MIN','COUNT','IF'] as $f)<option>{{ $f }}</option>@endforeach</select></label>
  </div>
  <label class="block text-sm font-semibold">Cerita soal<textarea name="cerita" required placeholder="Cerita soal" class="w-full border rounded p-2" aria-label="Cerita soal"></textarea></label>
  <fieldset class="border rounded-xl p-2 sm:p-3 min-w-0 max-w-full" data-editor-tabel>
   <legend class="text-sm font-semibold px-1">Tabel data soal</legend>
   <p class="text-sm mb-2">Baris pertama judul kolom. Sel target dikosongkan. Angka diketik tanpa titik ribuan, contoh 8000. Geser tabel ke samping bila kolomnya banyak.</p>
   <div class="overflow-x-auto ls-tabel-geser"><table class="ls-tabel-soal ls-editor-grid" data-editor-grid>
    <thead><tr><th class="ls-corner" aria-hidden="true"></th>@foreach(['Barang','Harga'] as $ci=>$sel)<th scope="col"><span class="ls-huruf-kolom">{{ chr(65+$ci) }} ·</span><input name="tabel_sel[0][]" value="{{ $sel }}" aria-label="Judul kolom {{ chr(65+$ci) }}"></th>@endforeach<th class="ls-aksi-head" aria-hidden="true"></th></tr></thead>
    <tbody>
    @foreach([['Buku tulis','8000'],['Pensil','4000'],['Total bayar','']] as $bi=>$baris)@php $ri=$bi+1; @endphp
    <tr class="{{ $ri===3?'ls-baris-target':'' }}"><th scope="row" class="ls-nomor-baris">{{ $ri+1 }}</th>@foreach($baris as $ci=>$sel)<td class="{{ $ri===3&&$ci===1?'ls-sel-target':'' }}"><input name="tabel_sel[{{ $ri }}][]" value="{{ $sel }}" class="{{ is_numeric($sel)?'ls-angka':'' }}" @if($ri===3&&$ci===1)placeholder="Ketuk di sini" @endif aria-label="Sel {{ chr(65+$ci) }}{{ $ri+1 }}"></td>@endforeach
     <td class="ls-aksi-sel"><button type="button" data-hapus-baris aria-label="Hapus baris ini" title="Hapus baris">×</button></td></tr>
    @endforeach
    </tbody>
   </table></div>
   <div class="flex gap-2 mt-2 flex-wrap">
    <button type="button" class="border rounded px-3 py-2" data-tambah-baris>+ Baris</button>
    <button type="button" class="border rounded px-3 py-2" data-tambah-kolom>+ Kolom</button>
    <button type="button" class="border rounded px-3 py-2" data-hapus-kolom>Hapus kolom terakhir</button>
   </div>
  </fieldset>
  <div class="grid grid-cols-1 sm:grid-cols-3 gap-2">
   <label class="block text-sm font-semibold">Sel target<input name="sel_target" required placeholder="Sel target B4" class="w-full border rounded p-2" aria-label="Sel target"></label>
   <label class="block text-sm font-semibold">Rumus yang diharapkan<input name="rumus_diharapkan" required placeholder="Rumus diharapkan" class="w-full border rounded p-2" aria-label="Rumus yang diharapkan"></label>
   <label class="block text-sm font-semibold">Cara pemeriksaan<select name="pemeriksaan" class="w-full border rounded p-2" aria-label="Cara pemeriksaan"><option value="wajib_fungsi">Wajib fungsi tertentu</option><option value="bebas">Bebas asal hasil benar</option></select></label>
  </div>
  <p class="text-sm">Petunjuk tidak boleh bisa disalin persis jadi jawaban.</p>
  <label class="block text-sm font-semibold">Petunjuk 1 — arahkan ke data<input name="petunjuk1" required placeholder="Petunjuk 1 arahkan ke data" class="w-full border rounded p-2" aria-label="Petunjuk 1"></label>
  <label class="block text-sm font-semibold">Petunjuk 2 — ingatkan konsep<input name="petunjuk2" required placeholder="Petunjuk 2 ingatkan konsep" class="w-full border rounded p-2" aria-label="Petunjuk 2"></label>
  <label class="block text-sm font-semibold">Petunjuk 3 — bentuk umum, contoh berbeda<input name="petunjuk3" required placeholder="Petunjuk 3 bentuk umum contoh berbeda" class="w-full border rounded p-2" aria-label="Petunjuk 3"></label>
  <div class="flex gap-2 flex-wrap"><button class="bg-emerald-700 text-white rounded-xl px-5 py-3 font-bold">Simpan Soal</button>
  <button formnovalidate formaction="{{ route('guru.latihan-sheet.preview') }}" class="border rounded-xl px-5 py-3 font-bold">Coba Sebagai Siswa</button></div>
 </form>
</details>
 @elseif($tab==='hasil')
 <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5">
    <div class="flex items-center gap-2 mb-4">
        <div class="w-6 h-6 bg-slate-100 rounded-lg flex items-center justify-center"><svg class="w-3.5 h-3.5 text-slate-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"></path></svg></div>
        <h3 class="font-bold text-slate-700 text-sm">Filter Tampilan</h3>
    </div>
    <form method="GET" class="grid grid-cols-1 sm:grid-cols-3 gap-3"><input type="hidden" name="tab" value="hasil"><input type="hidden" name="tampil_hasil" value="1">
        <div>
            <label for="ls-kelas-hasil" class="block text-xs font-semibold text-slate-500 mb-1.5 uppercase tracking-wide">Filter Kelas</label>
            <select name="kelas_id" id="ls-kelas-hasil" required class="w-full text-sm bg-slate-50 border border-slate-200 rounded-xl px-3 py-2.5 focus:outline-none focus:border-blue-400 focus:ring-2 focus:ring-blue-100 cursor-pointer min-h-[44px]" aria-label="Pilih kelas"><option value="" @selected(!$kelasId)>Pilih Kelas</option>@foreach($kelasList as $k)<option value="{{ $k->id }}" @selected($kelasId==$k->id)>{{ $k->nama_kelas }}</option>@endforeach</select>
        </div>
        <div>
            <label for="ls-fungsi-hasil" class="block text-xs font-semibold text-slate-500 mb-1.5 uppercase tracking-wide">Fungsi</label>
            <select name="fungsi" id="ls-fungsi-hasil" class="w-full text-sm bg-slate-50 border border-slate-200 rounded-xl px-3 py-2.5 focus:outline-none focus:border-blue-400 focus:ring-2 focus:ring-blue-100 cursor-pointer min-h-[44px]" aria-label="Saring fungsi"><option value="">Semua fungsi</option>@foreach(['SUM','AVERAGE','MAX','MIN','COUNT','IF'] as $f)<option @selected(request('fungsi')==$f)>{{ $f }}</option>@endforeach</select>
        </div>
        <div class="flex items-end">
            <button type="submit" class="w-full flex items-center justify-center gap-2 px-5 py-2.5 bg-blue-600 hover:bg-blue-700 active:scale-95 text-white font-bold text-sm rounded-xl shadow-md shadow-blue-500/25 min-h-[44px]"><svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path></svg>
                Tampilkan
            </button>
        </div>
    </form>
 </div>
 @if(!$tampilHasil)<div class="p-8 bg-blue-50 border border-blue-200 rounded-2xl shadow-sm text-center flex flex-col items-center justify-center"><div class="w-12 h-12 bg-blue-100 rounded-2xl flex items-center justify-center mb-3"><svg class="w-6 h-6 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg></div><h3 class="text-base font-bold text-blue-800 mb-1">Silakan Pilih Kelas Terlebih Dahulu</h3><p class="text-xs text-blue-700 max-w-md leading-relaxed">Untuk melihat hasil latihan siswa, pilih salah satu kelas pada filter di atas lalu klik tombol <strong>Tampilkan</strong>. Data siswa belum ditampilkan.</p></div>
 @else
 <div class="ls-hasil-wrap"><table class="bg-white border ls-tabel-hasil">
  <colgroup><col class="ls-kolom-nama"><col class="ls-kolom-ringkas"><col class="ls-kolom-tanda"></colgroup>
  <thead><tr class="bg-emerald-800 text-white"><th scope="col" class="p-2 text-left">Nama</th><th scope="col" class="p-2 text-left">Ringkasan</th><th scope="col" class="p-2"><span class="sr-only">Sudah atau belum mengerjakan</span></th></tr></thead>
  <tbody>
  @forelse($siswaKelas as $i=>$sw)@php $benar=$sw->hasil_latihan->where('benar',true)->count(); @endphp<tr class="border-t">
   <td class="p-2"><button type="button" data-detail-siswa="detail-siswa-{{ $sw->id }}" class="text-left font-medium ls-nama-siswa">{{ $i+1 }}. {{ $sw->user?->name }}</button></td>
   <td class="p-2 ls-ringkas-siswa">Selesai {{ $benar }} dari {{ $totalAktif }}, benar {{ $benar }}</td>
   <td class="p-2 text-center"><button type="button" data-detail-siswa="detail-siswa-{{ $sw->id }}" aria-label="Detail {{ $sw->user?->name }}" class="w-8 h-8 border rounded-full font-bold {{ $sw->hasil_latihan->isNotEmpty()?'text-emerald-700':'text-gray-400' }}">{{ $sw->hasil_latihan->isNotEmpty()?'✓':'○' }}</button></td></tr>
  @empty<tr><td colspan="3" class="p-4">Tidak ada siswa di kelas ini.</td></tr>@endforelse
  </tbody></table></div>
 @foreach($siswaKelas as $i=>$sw)
 <dialog id="detail-siswa-{{ $sw->id }}" class="ls-dialog-detail" aria-label="Detail latihan {{ $sw->user?->name }}">
  <div class="flex items-start justify-between gap-3"><h2 class="font-bold">{{ $i+1 }}. {{ $sw->user?->name }}</h2>
  <button type="button" data-tutup-detail class="border rounded-full w-9 h-9 font-bold shrink-0" aria-label="Tutup detail">×</button></div>
  @if($sw->hasil_latihan->isEmpty())<p class="text-sm mt-3">Belum mengerjakan latihan.</p>@else
  <div class="overflow-x-auto mt-3"><table class="border w-full text-sm"><thead><tr class="bg-emerald-800 text-white"><th scope="col" class="p-2 text-left">Latihan</th><th scope="col" class="p-2">Tingkat</th><th scope="col" class="p-2">Benar</th><th scope="col" class="p-2">Percobaan</th><th scope="col" class="p-2">Petunjuk</th><th scope="col" class="p-2 text-left">Rumus Siswa</th></tr></thead><tbody>
  @foreach($sw->hasil_latihan as $h)<tr class="border-t"><td class="p-2">{{ $h->soal?->judul }}</td>
   <td class="p-2 text-center">{{ $h->soal?->tingkat }} · {{ $h->soal?->fungsi }}</td>
   <td class="p-2 text-center">{{ $h->benar?'✓':'✗' }}</td><td class="p-2 text-center">{{ $h->percobaan }}</td>
   <td class="p-2 text-center {{ $h->petunjuk_dipakai===0?'text-emerald-700':($h->petunjuk_dipakai>=3?'text-orange-600':'text-amber-600') }}">{{ $h->petunjuk_dipakai }}</td>
   <td class="p-2">{{ $h->rumus_siswa }}</td></tr>@endforeach
  </tbody></table></div>@endif
 </dialog>
 @endforeach
 @endif
 @endif
</div>
@endsection
