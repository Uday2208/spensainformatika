@extends('layouts.app')
@section('title', 'Latihan Sheet')
@section('page_title', 'Latihan Sheet')
@section('content')

@if(session('success'))
<div class="mb-4 border border-emerald-300 bg-emerald-50 text-emerald-900 px-4 py-3 rounded-md text-sm font-semibold">{{ session('success') }}</div>
@endif
@if($errors->any())
<div class="mb-4 border border-red-300 bg-red-50 text-red-900 px-4 py-3 rounded-md text-sm">
    <strong class="block">Terjadi kesalahan:</strong>
    <ul class="list-disc ml-5 mt-1">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
</div>
@endif

<div class="max-w-5xl mx-auto bg-[#faf8f3] border border-[#e3ddd0] rounded-md overflow-hidden">
    <div class="bg-[#173a63] text-white px-5 py-5 sm:px-7 border-b-4 border-[#d9a441]">
        <p class="text-[11px] font-bold uppercase tracking-[0.14em] text-blue-200">SMPN 1 Sumedang · Informatika</p>
        <h1 class="sp-serif text-2xl sm:text-3xl font-semibold mt-2">Latihan Sheet Kelas 7</h1>
        <p class="text-blue-100 text-sm mt-1">Aktifkan menu dan soal untuk kelas ampuan, lalu pantau progres siswa dari HP mereka.</p>
    </div>

    @if(!empty($perluPembaruan))
    <div class="px-5 sm:px-7 py-6">
        <p class="text-sm text-[#5d6b7a]">Database belum diperbarui. Admin perlu menekan <strong>Jalankan Pembaruan Database</strong> di Pengaturan terlebih dahulu.</p>
    </div>
    @elseif(!$kelas)
    <div class="px-5 sm:px-7 py-6">
        <p class="text-sm text-[#5d6b7a]">Anda belum mengampu kelas. Hubungi admin untuk pengaturan kelas ampuan.</p>
    </div>
    @else
    <div class="px-5 sm:px-7 py-5">
        <form method="GET" action="{{ url('/app/latihan-sheet-guru') }}" class="flex flex-wrap items-end gap-3">
            <label class="block">
                <span class="block text-[11px] font-bold uppercase tracking-[0.12em] text-[#8a5708]">Kelas</span>
                <select name="kelas_id" onchange="this.form.submit()"
                    class="mt-1 min-h-[48px] rounded-md border border-[#d8d2c4] bg-white px-3 font-semibold text-[#173a63]">
                    @foreach($kelasGuru as $k)
                    <option value="{{ $k->id }}" @selected($k->id == $kelasId)>{{ $k->nama_kelas }}</option>
                    @endforeach
                </select>
            </label>
        </form>

        {{-- Sakelar menu per kelas --}}
        <section class="mt-6 border border-[#e3ddd0] bg-white rounded-md px-4 py-4" aria-labelledby="sakelar-menu">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div>
                    <h2 id="sakelar-menu" class="sp-serif text-lg font-semibold text-[#173a63]">Menu Latihan untuk {{ $kelas->nama_kelas }}</h2>
                    <p class="text-sm text-[#5d6b7a] mt-1">
                        Status: <strong>{{ $menuAktif ? 'Aktif — menu Latihan tampil di HP siswa' : 'Nonaktif — menu Latihan hilang dari HP siswa' }}</strong>
                    </p>
                </div>
                <form method="POST" action="{{ url('/app/latihan-sheet-guru/menu') }}">
                    @csrf
                    <input type="hidden" name="kelas_id" value="{{ $kelasId }}">
                    <input type="hidden" name="aktif" value="{{ $menuAktif ? 0 : 1 }}">
                    <button type="submit"
                        class="min-h-[52px] rounded-md px-5 font-bold text-white {{ $menuAktif ? 'bg-red-700 hover:bg-red-800' : 'bg-[#173a63] hover:bg-[#10294a]' }}">
                        {{ $menuAktif ? 'Nonaktifkan Menu' : 'Aktifkan Menu' }}
                    </button>
                </form>
            </div>
        </section>



        {{-- Soal input manual guru --}}
        <section class="mt-6 border border-[#e3ddd0] bg-white rounded-md px-4 py-4" aria-labelledby="soal-guru">
            <h2 id="soal-guru" class="sp-serif text-lg font-semibold text-[#173a63]">Buat Soal Latihan Baru</h2>
            <p class="text-sm text-[#5d6b7a] mt-1">Untuk {{ $kelas->nama_kelas }}. Pilih kelompok sesuai pertemuan, tulis narasi dan data tabel, tentukan jawaban benar dan fungsi wajib. Tekan <strong>Uji Soal</strong> dulu: rumus contoh Anda harus menghasilkan jawaban benar. Sel target otomatis di kolom B setelah baris data terakhir.</p>
            <div class="mt-4">
                <h3 class="font-bold text-[#173a63]">Soal Buatan Saya untuk {{ $kelas->nama_kelas }} ({{ $soalGurus->count() }})</h3>
                @if($soalGurus->isEmpty())
                <p class="text-sm text-[#5d6b7a] mt-1">Belum ada soal buatan Anda untuk kelas ini. Buat soal baru dengan formulir di bawah.</p>
                @else
                <p class="text-sm text-[#5d6b7a] mt-1">Soal yang salah bisa dihapus dengan tombol <strong>Hapus Soal</strong>. Progres siswa untuk soal itu ikut terhapus. Soal bawaan sistem tidak bisa dihapus.</p>
                <div class="mt-3 divide-y divide-[#e3ddd0] border border-[#e3ddd0] rounded-md">
                    @foreach($soalGurus as $sg)
                    <div class="flex flex-wrap items-center justify-between gap-3 px-4 py-3">
                        <div><p class="font-semibold text-[#173a63]">{{ $sg->judul }}</p>
                        <p class="text-xs text-[#5d6b7a]">{{ $sg->kelompok }} · {{ $sg->terbit ? 'Terbit' : 'Draft' }}@if($sg->fungsi) · wajib {{ $sg->fungsi }}@endif</p></div>
                        <form method="POST" action="{{ url('/app/latihan-sheet-guru/soal-baru/' . $sg->id) }}" onsubmit="return confirm('Hapus soal &quot;{{ addslashes($sg->judul) }}&quot;? Progres siswa untuk soal ini ikut terhapus dan tidak bisa dikembalikan.')">
                            @csrf @method('DELETE')
                            <button class="min-h-[48px] rounded-md bg-red-700 px-5 font-bold text-white">Hapus Soal</button>
                        </form>
                    </div>
                    @endforeach
                </div>
                @endif
            </div>
            @if(session('uji_gagal'))
            <div class="mt-3 border border-amber-300 bg-amber-50 text-amber-900 px-4 py-3 rounded-md text-sm font-semibold">{{ session('uji_gagal') }}</div>
            @endif
            <form method="POST" action="{{ url('/app/latihan-sheet-guru/soal-baru') }}" class="mt-4 grid gap-3 sm:grid-cols-2">
                @csrf
                <input type="hidden" name="kelas_id" value="{{ $kelasId }}">
                <label class="block"><span class="text-xs font-bold uppercase tracking-wide text-[#8a5708]">Kelompok</span>
                    <select name="kelompok" class="mt-1 w-full min-h-[48px] rounded-md border border-[#d8d2c4] px-3">
                        @foreach(\App\Support\LatihanSheetSoal::kelompok() as $judulKelompok)
                        <option value="{{ $judulKelompok }}" @selected(old('kelompok') === $judulKelompok)>{{ $judulKelompok }}</option>
                        @endforeach
                    </select></label>
                <label class="block"><span class="text-xs font-bold uppercase tracking-wide text-[#8a5708]">Judul Soal</span>
                    <input name="judul" value="{{ old('judul') }}" required maxlength="160" class="mt-1 w-full min-h-[48px] rounded-md border border-[#d8d2c4] px-3" placeholder="Total Penjualan Koperasi"></label>
                <label class="block sm:col-span-2"><span class="text-xs font-bold uppercase tracking-wide text-[#8a5708]">Narasi Soal</span>
                    <textarea name="cerita" required rows="2" class="mt-1 w-full rounded-md border border-[#d8d2c4] px-3 py-2" placeholder="Koperasi sekolah mencatat penjualan tiga hari ini.">{{ old('cerita') }}</textarea></label>
                <label class="block sm:col-span-2"><span class="text-xs font-bold uppercase tracking-wide text-[#8a5708]">Tugas Siswa</span>
                    <textarea name="tugas" required rows="2" class="mt-1 w-full rounded-md border border-[#d8d2c4] px-3 py-2" placeholder="Gunakan fungsi SUM untuk menghitung total penjualan.">{{ old('tugas') }}</textarea></label>
                <label class="block"><span class="text-xs font-bold uppercase tracking-wide text-[#8a5708]">Judul Kolom A</span>
                    <select name="header_a" class="mt-1 w-full min-h-[48px] rounded-md border border-[#d8d2c4] px-3">
                        @foreach(['Keterangan','Hari','Barang','Nama Siswa','Mata Pelajaran','Bulan','Kelas'] as $ha)
                        <option value="{{ $ha }}" @selected(old('header_a', 'Keterangan') === $ha)>{{ $ha }}</option>
                        @endforeach
                    </select></label>
                <label class="block"><span class="text-xs font-bold uppercase tracking-wide text-[#8a5708]">Judul Kolom B</span>
                    <select name="header_b" class="mt-1 w-full min-h-[48px] rounded-md border border-[#d8d2c4] px-3">
                        @foreach(['Nilai','Harga (Rp)','Jumlah','Penjualan (Rp)','Skor','Banyaknya'] as $hb)
                        <option value="{{ $hb }}" @selected(old('header_b', 'Nilai') === $hb)>{{ $hb }}</option>
                        @endforeach
                    </select></label>
                <div class="sm:col-span-2">
                    <span class="text-xs font-bold uppercase tracking-wide text-[#8a5708]">Data Tabel</span>
                    <p class="text-xs text-[#5d6b7a] mt-1">Isi keterangan dan nilainya per baris. Baris kosong diabaikan.</p>
                    <div id="baris-data" class="mt-2 grid gap-2">
                        @php $oldKet = old('data_keterangan', ['','','']); $oldNil = old('data_nilai', ['','','']); @endphp
                        @foreach($oldKet as $i => $ket)
                        <div class="baris-data-item grid grid-cols-[1fr_1fr_auto] gap-2">
                            <input name="data_keterangan[]" value="{{ $ket }}" maxlength="80" class="min-h-[48px] rounded-md border border-[#d8d2c4] px-3" placeholder="Keterangan, mis. Senin" aria-label="Keterangan baris {{ $i + 1 }}">
                            <input name="data_nilai[]" value="{{ $oldNil[$i] ?? '' }}" maxlength="40" class="min-h-[48px] rounded-md border border-[#d8d2c4] px-3" placeholder="Nilai, mis. 50000" aria-label="Nilai baris {{ $i + 1 }}">
                            <button type="button" class="hapus-baris min-h-[48px] rounded-md border-2 border-red-700 px-3 font-bold text-red-700 bg-white">Hapus</button>
                        </div>
                        @endforeach
                    </div>
                    <button type="button" id="tambah-baris" class="mt-2 min-h-[48px] rounded-md border-2 border-[#173a63] px-4 font-bold text-[#173a63] bg-white">+ Tambah Baris Data</button>
                </div>
                <label class="block"><span class="text-xs font-bold uppercase tracking-wide text-[#8a5708]">Label Sel Target</span>
                    <select name="label_target" class="mt-1 w-full min-h-[48px] rounded-md border border-[#d8d2c4] px-3">
                        @foreach(['Total','Rata-rata','Nilai Tertinggi','Nilai Terendah','Jumlah Data','Hasil','Keterangan'] as $lt)
                        <option value="{{ $lt }}" @selected(old('label_target', 'Total') === $lt)>{{ $lt }}</option>
                        @endforeach
                    </select></label>
                <label class="block"><span class="text-xs font-bold uppercase tracking-wide text-[#8a5708]">Jenis Jawaban</span>
                    <select name="jenis_jawaban" class="mt-1 w-full min-h-[48px] rounded-md border border-[#d8d2c4] px-3">
                        <option value="angka" @selected(old('jenis_jawaban', 'angka') === 'angka')>Angka</option>
                        <option value="teks" @selected(old('jenis_jawaban') === 'teks')>Teks (mis. Lulus / Remedial)</option>
                    </select></label>
                <label class="block"><span class="text-xs font-bold uppercase tracking-wide text-[#8a5708]">Jawaban Benar</span>
                    <input name="hasil" value="{{ old('hasil') }}" required maxlength="120" class="mt-1 w-full min-h-[48px] rounded-md border border-[#d8d2c4] px-3" placeholder="185000"></label>
                <label class="block"><span class="text-xs font-bold uppercase tracking-wide text-[#8a5708]">Fungsi Wajib</span>
                    <select name="fungsi" class="mt-1 w-full min-h-[48px] rounded-md border border-[#d8d2c4] px-3">
                        <option value="">Tanpa fungsi wajib (alamat sel)</option>
                        @foreach(['SUM','AVERAGE','MAX','MIN','COUNT','COUNTIF','IF'] as $f)
                        <option value="{{ $f }}" @selected(old('fungsi') === $f)>{{ $f }}</option>
                        @endforeach
                    </select></label>
                <label class="block"><span class="text-xs font-bold uppercase tracking-wide text-[#8a5708]">Rumus Contoh untuk Uji</span>
                    <input name="rumus_uji" value="{{ old('rumus_uji') }}" maxlength="200" class="mt-1 w-full min-h-[48px] rounded-md border border-[#d8d2c4] px-3 font-mono" placeholder="=SUM(B2:B4)"></label>
                <label class="block sm:col-span-2"><span class="text-xs font-bold uppercase tracking-wide text-[#8a5708]">Petunjuk (opsional, satu baris satu petunjuk)</span>
                    <textarea name="petunjuk" rows="2" class="mt-1 w-full rounded-md border border-[#d8d2c4] px-3 py-2">{{ old('petunjuk') }}</textarea></label>
                <label class="block sm:col-span-2"><span class="text-xs font-bold uppercase tracking-wide text-[#8a5708]">Pembahasan (opsional, tampil setelah siswa benar)</span>
                    <textarea name="pembahasan" rows="2" class="mt-1 w-full rounded-md border border-[#d8d2c4] px-3 py-2">{{ old('pembahasan') }}</textarea></label>
                <div class="sm:col-span-2 flex flex-wrap gap-3">
                    <button name="aksi" value="uji" class="min-h-[52px] rounded-md border-2 border-[#173a63] px-5 font-bold text-[#173a63] bg-white">Uji Soal</button>
                    <button name="aksi" value="draft" class="min-h-[52px] rounded-md border-2 border-[#8a5708] px-5 font-bold text-[#8a5708] bg-white">Simpan Draft</button>
                    <button name="aksi" value="terbit" class="min-h-[52px] rounded-md px-5 font-bold text-white bg-[#173a63]">Terbitkan Soal</button>
                </div>
            </form>
        </section>

        {{-- Sakelar per kelompok --}}
        <section class="mt-6" aria-labelledby="daftar-kelompok-guru">
            <h2 id="daftar-kelompok-guru" class="sp-serif text-lg font-semibold text-[#173a63]">Kelompok Latihan</h2>
            <p class="text-sm text-[#5d6b7a] mt-1">Kelompok nonaktif tidak tampil untuk siswa kelas ini, walau menu aktif.</p>
            <div class="mt-3 border border-[#e3ddd0] bg-white rounded-md divide-y divide-[#e3ddd0]">
                @foreach(\App\Support\LatihanSheetSoal::kelompok() as $slug => $judulKelompok)
                @php $aktifKelompok = !in_array($slug, $kelompokNonaktif, true); @endphp
                <div class="flex flex-wrap items-center justify-between gap-3 px-4 py-3">
                    <div>
                        <p class="font-semibold text-[#173a63]">{{ $judulKelompok }}</p>
                        <p class="text-xs text-[#5d6b7a]">{{ collect($soals)->where('kelompok', $judulKelompok)->count() }} soal · {{ $aktifKelompok ? 'Aktif' : 'Nonaktif' }}</p>
                    </div>
                    <form method="POST" action="{{ url('/app/latihan-sheet-guru/kelompok') }}">
                        @csrf
                        <input type="hidden" name="kelas_id" value="{{ $kelasId }}">
                        <input type="hidden" name="kelompok" value="{{ $slug }}">
                        <input type="hidden" name="aktif" value="{{ $aktifKelompok ? 0 : 1 }}">
                        <button type="submit"
                            class="min-h-[44px] rounded-md border-2 px-4 font-bold {{ $aktifKelompok ? 'border-red-700 text-red-700 bg-white' : 'border-[#173a63] text-[#173a63] bg-white' }}">
                            {{ $aktifKelompok ? 'Nonaktifkan' : 'Aktifkan' }}
                        </button>
                    </form>
                </div>
                @endforeach
            </div>
        </section>

        {{-- Sakelar per soal --}}
        <section class="mt-6" aria-labelledby="daftar-soal-guru">
            <h2 id="daftar-soal-guru" class="sp-serif text-lg font-semibold text-[#173a63]">Soal untuk {{ $kelas->nama_kelas }}</h2>
            <p class="text-sm text-[#5d6b7a] mt-1">Soal nonaktif tidak tampil untuk siswa kelas ini, walau menu aktif.</p>
            <div class="mt-3 border border-[#e3ddd0] bg-white rounded-md divide-y divide-[#e3ddd0]">
                @foreach($soals as $i => $soal)
                @php $aktifSoal = in_array($soal['kode'], $soalAktif, true); @endphp
                <div class="flex flex-wrap items-center justify-between gap-3 px-4 py-3">
                    <div>
                        <p class="font-semibold text-[#173a63]">{{ $i + 1 }}. {{ $soal['judul'] }}</p>
                        <p class="text-xs text-[#5d6b7a]">{{ $soal['kelompok'] }} · {{ $soal['tingkat'] }}@if($soal['fungsi']) · {{ $soal['fungsi'] }}@endif · {{ $aktifSoal ? 'Aktif' : 'Nonaktif' }}</p>
                    </div>
                    <form method="POST" action="{{ url('/app/latihan-sheet-guru/soal') }}">
                        @csrf
                        <input type="hidden" name="kelas_id" value="{{ $kelasId }}">
                        <input type="hidden" name="soal_kode" value="{{ $soal['kode'] }}">
                        <input type="hidden" name="aktif" value="{{ $aktifSoal ? 0 : 1 }}">
                        <button type="submit"
                            class="min-h-[44px] rounded-md border-2 px-4 font-bold {{ $aktifSoal ? 'border-red-700 text-red-700 bg-white' : 'border-[#173a63] text-[#173a63] bg-white' }}">
                            {{ $aktifSoal ? 'Nonaktifkan' : 'Aktifkan' }}
                        </button>
                    </form>
                </div>
                @endforeach
            </div>
        </section>

        {{-- Progres siswa --}}
        <section class="mt-8" aria-labelledby="progres-siswa">
            <h2 id="progres-siswa" class="sp-serif text-lg font-semibold text-[#173a63]">Progres Siswa {{ $kelas->nama_kelas }}</h2>
            <p class="text-sm text-[#5d6b7a] mt-1">Tanda ✓ berarti soal selesai dijawab benar. Progres latihan bukan nilai rapor.</p>
            <div class="mt-3 overflow-x-auto border border-[#e3ddd0] bg-white rounded-md">
                <table class="w-full border-collapse text-sm">
                    <thead>
                        <tr class="bg-[#173a63] text-white">
                            <th class="border border-[#d8d2c4] px-3 py-2 text-left">Nama Siswa</th>
                            <th class="border border-[#d8d2c4] px-3 py-2 text-center">Selesai</th>
                            @foreach($soals as $i => $soal)
                            <th class="border border-[#d8d2c4] px-2 py-2 text-center" title="{{ $soal['judul'] }}">{{ $i + 1 }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($siswas as $siswa)
                        @php $selesaiSiswa = collect($progres[$siswa->id] ?? [])->where('selesai', true)->count(); @endphp
                        <tr>
                            <td class="border border-[#e3ddd0] px-3 py-2 font-semibold text-[#173a63]">{{ $siswa->user->name ?? '-' }}</td>
                            <td class="border border-[#e3ddd0] px-3 py-2 text-center font-bold">{{ $selesaiSiswa }}/{{ count($soals) }}</td>
                            @foreach($soals as $soal)
                            <td class="border border-[#e3ddd0] px-2 py-2 text-center">
                                @if(!empty($progres[$siswa->id][$soal['kode']]) && $progres[$siswa->id][$soal['kode']]->selesai)
                                <span class="font-bold text-emerald-700" aria-label="Selesai">✓</span>
                                @else
                                <span class="text-[#b6ad99]" aria-label="Belum selesai">·</span>
                                @endif
                            </td>
                            @endforeach
                        </tr>
                        @empty
                        <tr><td colspan="{{ count($soals) + 2 }}" class="px-3 py-4 text-[#5d6b7a]">Belum ada siswa di kelas ini.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
    @endif
</div>
<script>
(function(){
  var wadah=document.getElementById('baris-data'); if(!wadah) return;
  function ikat(btn){btn.addEventListener('click',function(){var item=btn.closest('.baris-data-item'); if(wadah.children.length>1) item.remove();});}
  wadah.querySelectorAll('.hapus-baris').forEach(ikat);
  document.getElementById('tambah-baris').addEventListener('click',function(){
    if(wadah.children.length>=12) return;
    var div=document.createElement('div'); div.className='baris-data-item grid grid-cols-[1fr_1fr_auto] gap-2';
    div.innerHTML='<input name="data_keterangan[]" maxlength="80" class="min-h-[48px] rounded-md border border-[#d8d2c4] px-3" placeholder="Keterangan"><input name="data_nilai[]" maxlength="40" class="min-h-[48px] rounded-md border border-[#d8d2c4] px-3" placeholder="Nilai"><button type="button" class="hapus-baris min-h-[48px] rounded-md border-2 border-red-700 px-3 font-bold text-red-700 bg-white">Hapus</button>';
    wadah.appendChild(div); ikat(div.querySelector('.hapus-baris'));
  });
})();
</script>
@endsection
