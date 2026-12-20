@extends('layouts.app')
@section('title','Latihan Sheet')
@section('page_title','Latihan Sheet')
@section('content')
<div class="max-w-5xl mx-auto p-4 space-y-5">
 <h1 class="text-2xl font-bold">Latihan Sheet</h1>
 @if(session('success'))<p role="status" class="bg-emerald-100 p-3 rounded">{{ session('success') }}</p>@endif
 @if($errors->any())<p role="alert" class="bg-red-100 p-3 rounded">{{ $errors->first() }}</p>@endif
 <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
  <div class="bg-white border rounded-xl p-4"><b class="text-2xl">{{ $ringkasan['total_soal'] }}</b><span class="block">Total soal</span></div>
  <div class="bg-white border rounded-xl p-4"><b class="text-2xl">{{ $ringkasan['hari_ini'] }}</b><span class="block">Siswa mengerjakan hari ini</span></div>
  <div class="bg-white border rounded-xl p-4"><b class="text-2xl">{{ $soals->sum('hasils_count') }}</b><span class="block">Total hasil</span></div>
  <div class="bg-white border rounded-xl p-4"><b>{{ $ringkasan['paling_salah']?->judul ?? '—' }}</b><span class="block">Soal paling banyak salah</span></div>
 </div>
 <div class="flex gap-2">
  <a class="border rounded px-4 py-2 {{ $tab==='ringkasan'?'bg-emerald-700 text-white':'' }}" href="{{ route('guru.latihan-sheet') }}">Ringkasan</a>
  <a class="border rounded px-4 py-2 {{ $tab==='kelola'?'bg-emerald-700 text-white':'' }}" href="{{ route('guru.latihan-sheet',['tab'=>'kelola']) }}">Kelola Soal</a>
  <a class="border rounded px-4 py-2 {{ $tab==='hasil'?'bg-emerald-700 text-white':'' }}" href="{{ route('guru.latihan-sheet',['tab'=>'hasil']) }}">Hasil Siswa</a>
 </div>
 @if($tab==='kelola')
 <form method="GET" class="flex gap-2 flex-wrap"><input type="hidden" name="tab" value="kelola">
  <label class="block text-sm font-semibold">Kelas<select name="kelas" class="block border rounded p-2 font-normal" aria-label="Saring kelas"><option value="">Semua kelas</option>@foreach([7,8,9] as $k)<option @selected(request('kelas')==$k)>{{ $k }}</option>@endforeach</select></label>
  <label class="block text-sm font-semibold">Tingkat<select name="tingkat" class="block border rounded p-2 font-normal" aria-label="Saring tingkat"><option value="">Semua tingkat</option>@foreach(['mudah','sedang','sulit'] as $t)<option @selected(request('tingkat')==$t)>{{ $t }}</option>@endforeach</select></label>
  <label class="block text-sm font-semibold">Fungsi<select name="fungsi" class="block border rounded p-2 font-normal" aria-label="Saring fungsi"><option value="">Semua fungsi</option>@foreach(['SUM','AVERAGE','MAX','MIN','COUNT','IF'] as $f)<option @selected(request('fungsi')==$f)>{{ $f }}</option>@endforeach</select></label>
  <button class="border rounded px-4">Saring</button></form>
 <div class="space-y-2">@foreach($soals as $s)
  <div class="bg-white border rounded-xl p-4 flex justify-between gap-3">
   <div><b>{{ $s->judul }}</b><span class="block text-sm">Kelas {{ $s->kelas }} · {{ $s->tingkat }} · {{ $s->fungsi }} · {{ $s->hasils_count }} siswa · {{ $s->hasils_count?round($s->benar_count/$s->hasils_count*100):0 }}% benar
   @if($s->tingkat==='sedang'&&$s->hasils_count>=5&&$s->benar_count/$s->hasils_count>=0.9)<span class="text-amber-700">Pertimbangkan turun ke Mudah</span>@endif</span></div>
   <form method="POST" action="{{ route('guru.latihan-sheet.toggle',$s->id) }}">@csrf<button class="border rounded px-3 py-1">{{ $s->aktif?'Nonaktifkan':'Aktifkan' }}</button></form>
  </div>@endforeach</div>
 <form method="POST" action="{{ route('guru.latihan-sheet.store') }}" class="bg-white border rounded-xl p-4 space-y-3">
  @csrf <h2 class="font-bold text-lg">Tambah Soal</h2>
  <label class="block text-sm font-semibold">Judul soal<input name="judul" required placeholder="Judul soal" class="w-full border rounded p-2" aria-label="Judul soal"></label>
  <div class="grid grid-cols-3 gap-2">
   <label class="block text-sm font-semibold">Kelas<select name="kelas" class="block border rounded p-2 font-normal" aria-label="Saring kelas">@foreach([7,8,9] as $k)<option>{{ $k }}</option>@endforeach</select></label>
   <label class="block text-sm font-semibold">Tingkat<select name="tingkat" class="block border rounded p-2 font-normal" aria-label="Saring tingkat">@foreach(['mudah','sedang','sulit'] as $t)<option>{{ $t }}</option>@endforeach</select></label>
   <label class="block text-sm font-semibold">Fungsi<select name="fungsi" class="block border rounded p-2 font-normal" aria-label="Saring fungsi">@foreach(['SUM','AVERAGE','MAX','MIN','COUNT','IF'] as $f)<option>{{ $f }}</option>@endforeach</select></label></label>
  </div>
  <label class="block text-sm font-semibold">Cerita soal<textarea name="cerita" required placeholder="Cerita soal" class="w-full border rounded p-2" aria-label="Cerita soal"></textarea></label>
  <fieldset class="border rounded-xl p-3" data-editor-tabel>
   <legend class="text-sm font-semibold px-1">Tabel data soal</legend>
   <p class="text-sm mb-2">Baris pertama judul kolom. Sel target dikosongkan. Angka diketik tanpa titik ribuan, contoh 8000.</p>
   <div class="overflow-x-auto"><table class="border-collapse" data-editor-grid>
    @foreach([['Barang','Harga'],['Buku tulis','8000'],['Pensil','4000'],['Total bayar','']] as $baris)
    <tr>@foreach($baris as $sel)<td class="border p-1"><input name="tabel_sel[][]" value="{{ $sel }}" class="w-32 border rounded p-2" aria-label="Sel tabel data"></td>@endforeach
     <td class="p-1"><button type="button" class="border rounded px-2 py-1" data-hapus-baris aria-label="Hapus baris ini">Hapus baris</button></td></tr>
    @endforeach
   </table></div>
   <div class="flex gap-2 mt-2 flex-wrap">
    <button type="button" class="border rounded px-3 py-2" data-tambah-baris>+ Baris</button>
    <button type="button" class="border rounded px-3 py-2" data-tambah-kolom>+ Kolom</button>
    <button type="button" class="border rounded px-3 py-2" data-hapus-kolom>Hapus kolom terakhir</button>
   </div>
  </fieldset>
  <div class="grid grid-cols-3 gap-2">
   <label class="block text-sm font-semibold">Sel target<input name="sel_target" required placeholder="Sel target B4" class="border rounded p-2" aria-label="Sel target"></label>
   <label class="block text-sm font-semibold">Rumus yang diharapkan<input name="rumus_diharapkan" required placeholder="Rumus diharapkan" class="border rounded p-2" aria-label="Rumus yang diharapkan"></label>
   <label class="block text-sm font-semibold">Cara pemeriksaan<select name="pemeriksaan" class="border rounded p-2" aria-label="Cara pemeriksaan"><option value="wajib_fungsi">Wajib fungsi tertentu</option><option value="bebas">Bebas asal hasil benar</option></select></label>
  </div>
  <p class="text-sm">Petunjuk tidak boleh bisa disalin persis jadi jawaban.</p>
  <label class="block text-sm font-semibold">Petunjuk 1 — arahkan ke data<input name="petunjuk1" required placeholder="Petunjuk 1 arahkan ke data" class="w-full border rounded p-2" aria-label="Petunjuk 1"></label>
  <label class="block text-sm font-semibold">Petunjuk 2 — ingatkan konsep<input name="petunjuk2" required placeholder="Petunjuk 2 ingatkan konsep" class="w-full border rounded p-2" aria-label="Petunjuk 2"></label>
  <label class="block text-sm font-semibold">Petunjuk 3 — bentuk umum, contoh berbeda<input name="petunjuk3" required placeholder="Petunjuk 3 bentuk umum contoh berbeda" class="w-full border rounded p-2" aria-label="Petunjuk 3"></label>
  <button class="bg-emerald-700 text-white rounded-xl px-5 py-3 font-bold">Simpan Soal</button>
 </form>
 @elseif($tab==='hasil')
 <form method="GET" class="flex gap-2 flex-wrap"><input type="hidden" name="tab" value="hasil">
  <label class="block text-sm font-semibold">Kelas<select name="kelas_id" class="block border rounded p-2 font-normal" aria-label="Saring kelas"><option value="">Semua kelas</option>@foreach($kelasList as $k)<option value="{{ $k->id }}" @selected(request('kelas_id')==$k->id)>{{ $k->nama_kelas }}</option>@endforeach</select>
  <label class="block text-sm font-semibold">Tingkat<select name="tingkat" class="block border rounded p-2 font-normal" aria-label="Saring tingkat"><option value="">Semua tingkat</option>@foreach(['mudah','sedang','sulit'] as $t)<option @selected(request('tingkat')==$t)>{{ $t }}</option>@endforeach</select>
  <label class="block text-sm font-semibold">Fungsi<select name="fungsi" class="block border rounded p-2 font-normal" aria-label="Saring fungsi"><option value="">Semua fungsi</option>@foreach(['SUM','AVERAGE','MAX','MIN','COUNT','IF'] as $f)<option @selected(request('fungsi')==$f)>{{ $f }}</option>@endforeach</select>
  <label class="block text-sm font-semibold">Tanggal<input type="date" name="tanggal" value="{{ request('tanggal') }}" class="block border rounded p-2 font-normal" aria-label="Saring tanggal"></label>
  <button class="border rounded px-4">Saring</button>
  <a class="border rounded px-4 py-2" href="{{ route('guru.latihan-sheet.export') }}">Unduh Excel (CSV)</a></form>
 <div class="overflow-x-auto"><table class="w-full bg-white border">
  <thead><tr class="bg-emerald-800 text-white"><th scope="col" class="p-2 text-left">Nama</th><th scope="col" class="p-2 text-left">Latihan</th><th scope="col" class="p-2">Benar</th><th scope="col" class="p-2">Percobaan</th><th scope="col" class="p-2">Petunjuk</th><th scope="col" class="p-2 text-left">Rumus Siswa</th><th scope="col" class="p-2">Selesai</th></tr></thead>
  <tbody>
  @foreach($hasils as $h)<tr class="border-t">
   <td class="p-2">{{ $h->siswa?->user?->name }}<span class="block text-sm">{{ $h->siswa?->kelas?->nama_kelas }}</span></td>
   <td class="p-2">{{ $h->soal?->judul }}<span class="block text-sm">{{ $h->soal?->tingkat }} · {{ $h->soal?->fungsi }}</span></td>
   <td class="p-2 text-center">{{ $h->benar?'✓':'✗' }}</td><td class="p-2 text-center">{{ $h->percobaan }}</td>
   <td class="p-2 text-center {{ $h->petunjuk_dipakai===0?'text-emerald-700':($h->petunjuk_dipakai>=3?'text-orange-600':'text-amber-600') }}">{{ $h->petunjuk_dipakai }}</td>
   <td class="p-2">{{ $h->rumus_siswa }}</td><td class="p-2">{{ $h->selesai_at?->format('d-m-Y H:i') }}</td></tr>@endforeach
  </tbody>
 </table></div>
 @if(method_exists($hasils,'links')){{ $hasils->links() }}@endif
 @else
 <p>Pilih Kelola Soal untuk menambah/menonaktifkan soal, atau Hasil Siswa untuk melihat hasil, percobaan, petunjuk, dan rumus siswa.</p>
 @endif
</div>
@endsection
