@extends('layouts.app')
@section('title','Latihan Sheet')
@section('page_title','Latihan Sheet')
@section('content')
<div class="max-w-5xl mx-auto p-3 sm:p-4 space-y-5 min-w-0">
 <h1 class="text-2xl font-bold">Latihan Sheet</h1>
 @if(session('success'))<p role="status" class="bg-emerald-100 p-3 rounded">{{ session('success') }}</p>@endif
 @if($errors->any())<p role="alert" class="bg-red-100 p-3 rounded">{{ $errors->first() }}</p>@endif
 <div class="flex gap-2 flex-wrap">
  <a class="border rounded px-4 py-2 {{ $tab==='ringkasan'?'bg-emerald-700 text-white':'' }}" href="{{ route('guru.latihan-sheet') }}">Ringkasan</a>
  <a class="border rounded px-4 py-2 {{ $tab==='kelola'?'bg-emerald-700 text-white':'' }}" href="{{ route('guru.latihan-sheet',['tab'=>'kelola']) }}">Kelola Soal</a>
  <a class="border rounded px-4 py-2 {{ $tab==='hasil'?'bg-emerald-700 text-white':'' }}" href="{{ route('guru.latihan-sheet',['tab'=>'hasil']) }}">Hasil Siswa</a>
 </div>
 @if($tab==='ringkasan')
 <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
  <div class="bg-white border rounded-xl p-4"><b class="text-2xl">{{ $ringkasan['total_soal'] }}</b><span class="block">Total soal</span><p class="text-sm mt-1">Semua soal di database, semua kelas dan tingkat.</p><a class="underline font-semibold" href="{{ route('guru.latihan-sheet',['tab'=>'kelola']) }}">Kelola Soal</a></div>
  <div class="bg-white border rounded-xl p-4"><b class="text-2xl">{{ $ringkasan['hari_ini'] }}</b><span class="block">Siswa mengerjakan hari ini</span><p class="text-sm mt-1">Anak yang tercatat mengerjakan latihan hari ini.</p><a class="underline font-semibold" href="{{ route('guru.latihan-sheet',['tab'=>'hasil']) }}">Hasil Siswa</a></div>
  <div class="bg-white border rounded-xl p-4"><b class="text-2xl">{{ $ringkasan['rata_selesai'] }}</b><span class="block">Rata-rata selesai per kelas</span><p class="text-sm mt-1">Total latihan benar dibagi jumlah kelas. Total hasil: {{ $ringkasan['total_hasil'] }}.</p></div>
  <div class="bg-white border rounded-xl p-4"><b>{{ $ringkasan['paling_salah']?->judul ?? 'Belum ada percobaan' }}</b><span class="block">Soal paling banyak salah</span>@if($ringkasan['paling_salah'])<p class="text-sm mt-1">{{ $ringkasan['paling_salah']->hasils_count-$ringkasan['paling_salah']->benar_count }} dari {{ $ringkasan['paling_salah']->hasils_count }} percobaan belum benar ({{ round(($ringkasan['paling_salah']->hasils_count-$ringkasan['paling_salah']->benar_count)/$ringkasan['paling_salah']->hasils_count*100) }}%).</p>@endif</div>
 </div>
 <p>Angka di atas dari database soal dan hasil siswa. Buka Kelola Soal untuk menyaring dan mengedit soal, atau Hasil Siswa untuk melihat anak per kelas.</p>
 @elseif($tab==='kelola')
 <div class="bg-white border rounded-xl p-4"><h2 class="font-bold">Jumlah soal tiap kelompok</h2>
 <ul class="mt-2 space-y-1">@forelse($kelompok as $nama=>$n)<li>{{ $nama }}: {{ $n }} soal</li>@empty<li>Belum ada soal.</li>@endforelse</ul></div>
 <form method="GET" class="flex gap-2 flex-wrap items-end"><input type="hidden" name="tab" value="kelola"><input type="hidden" name="tampil" value="1">
  <label class="block text-sm font-semibold">Kelas<select name="kelas" class="block border rounded p-2 font-normal" aria-label="Saring kelas"><option value="">Semua kelas</option>@foreach([7,8,9] as $k)<option @selected(request('kelas')==$k)>{{ $k }}</option>@endforeach</select></label>
  <label class="block text-sm font-semibold">Fungsi<select name="fungsi" class="block border rounded p-2 font-normal" aria-label="Saring fungsi"><option value="">Semua fungsi</option>@foreach(['SUM','AVERAGE','MAX','MIN','COUNT','IF'] as $f)<option @selected(request('fungsi')==$f)>{{ $f }}</option>@endforeach</select></label>
  <button class="bg-emerald-700 text-white rounded px-4 py-2 font-bold">Tampilkan Soal</button></form>
 @if(!$tampil)<p class="bg-white border rounded-xl p-4">Pilih saringan lalu tekan Tampilkan Soal. Daftar soal belum ditampilkan agar halaman tetap ringkas.</p>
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
     <fieldset class="border rounded p-2 min-w-0 max-w-full"><legend class="text-sm font-semibold">Tabel data soal</legend><p class="text-sm mb-2">Geser tabel ke samping bila kolomnya banyak.</p><div class="overflow-x-auto ls-tabel-geser"><table class="ls-tabel-soal">
      @foreach($s->tabel as $ri=>$baris)<tr>@foreach($baris as $sel)<td class="p-1"><input name="tabel_sel[{{ $ri }}][]" value="{{ $sel }}" class="w-full border rounded p-2" aria-label="Sel tabel data"></td>@endforeach</tr>@endforeach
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
   <div class="overflow-x-auto ls-tabel-geser"><table class="border-collapse ls-tabel-soal" data-editor-grid>
    @foreach([['Barang','Harga'],['Buku tulis','8000'],['Pensil','4000'],['Total bayar','']] as $ri=>$baris)
    <tr>@foreach($baris as $sel)<td class="border p-1"><input name="tabel_sel[{{ $ri }}][]" value="{{ $sel }}" class="w-full border rounded p-2" aria-label="Sel tabel data"></td>@endforeach
     <td class="p-1"><button type="button" class="border rounded px-2 py-1" data-hapus-baris aria-label="Hapus baris ini">Hapus baris</button></td></tr>
    @endforeach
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
 <form method="GET" class="flex gap-2 flex-wrap items-end"><input type="hidden" name="tab" value="hasil">
  <label class="block text-sm font-semibold">Kelas<select name="kelas_id" class="block border rounded p-2 font-normal" aria-label="Pilih kelas">@foreach($kelasList as $k)<option value="{{ $k->id }}" @selected($kelasId==$k->id)>{{ $k->nama_kelas }}</option>@endforeach</select></label>
  <label class="block text-sm font-semibold">Fungsi<select name="fungsi" class="block border rounded p-2 font-normal" aria-label="Saring fungsi"><option value="">Semua fungsi</option>@foreach(['SUM','AVERAGE','MAX','MIN','COUNT','IF'] as $f)<option @selected(request('fungsi')==$f)>{{ $f }}</option>@endforeach</select></label>
  <label class="block text-sm font-semibold">Tanggal<input type="date" name="tanggal" value="{{ request('tanggal') }}" class="block border rounded p-2 font-normal" aria-label="Saring tanggal"></label>
  <button class="bg-emerald-700 text-white rounded px-4 py-2 font-bold">Tampilkan</button>
  <a class="border rounded px-4 py-2" href="{{ route('guru.latihan-sheet.export') }}">Unduh Excel (CSV)</a></form>
 @if($ringkasKelas)<div class="bg-white border rounded-xl p-4"><h2 class="font-bold">Ringkasan kelas</h2>
 <p class="text-sm mt-1">{{ $ringkasKelas['belum'] }} anak belum mengerjakan · {{ $ringkasKelas['selesai_semua'] }} anak selesai semua {{ $ringkasKelas['total_aktif'] }} latihan aktif
 @if($ringkasKelas['fungsi_salah'])· fungsi paling banyak salah: {{ $ringkasKelas['fungsi_salah'] }} ({{ $ringkasKelas['fungsi_salah_n'] }} kali)@endif</p></div>@endif
 <div class="overflow-x-auto"><table class="w-full bg-white border ls-tabel-hasil">
  <colgroup><col class="ls-kolom-nama"><col class="ls-kolom-ringkas"><col class="ls-kolom-tanda"></colgroup>
  <thead><tr class="bg-emerald-800 text-white"><th scope="col" class="p-2 text-left">Nama</th><th scope="col" class="p-2 text-left">Ringkasan</th><th scope="col" class="p-2"><span class="sr-only">Sudah atau belum mengerjakan</span></th></tr></thead>
  <tbody>
  @forelse($siswaKelas as $i=>$sw)@php $benar=$sw->hasil_latihan->where('benar',true)->count(); @endphp<tr class="border-t">
   <td class="p-2"><button type="button" data-detail-siswa="detail-siswa-{{ $sw->id }}" class="text-left font-medium ls-nama-siswa">{{ $i+1 }}. {{ $sw->user?->name }}</button></td>
   <td class="p-2 text-sm whitespace-nowrap">Selesai {{ $benar }} dari {{ $ringkasKelas['total_aktif'] ?? 0 }}, benar {{ $benar }}</td>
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
</div>
@endsection
