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
        <p class="text-blue-100 text-sm mt-1">Pilih paket latihan untuk kelas ampuan sesuai pertemuan. Menu Latihan tampil otomatis di HP siswa bila ada paket yang aktif, dan hilang bila semua paket nonaktif.</p>
    </div>

    @if(!empty($perluPembaruan))
    <div class="px-5 sm:px-7 py-6">
        <p class="text-sm text-[#5d6b7a]">Database belum diperbarui. Admin perlu menekan <strong>Jalankan Pembaruan Database</strong> di Pengaturan terlebih dahulu.</p>
    </div>
    @elseif($kelasGuru->isEmpty())
    <div class="px-5 sm:px-7 py-6">
        <p class="text-sm text-[#5d6b7a]">Anda belum mengampu kelas. Hubungi admin untuk pengaturan kelas ampuan.</p>
    </div>
    @else
    <div class="px-5 sm:px-7 py-5">

        {{-- Kelompok latihan: radio button, soal kelompok terpilih langsung tampil --}}
        @php
            $judulTerpilih = \App\Support\LatihanSheetSoal::kelompok()[$kelompokTerpilih];
            $bawaanPaket = collect($soalsBawaan)->where('kelompok', $judulTerpilih)->values();
            $guruPaket = $soalGurus->where('kelompok', $judulTerpilih)->values();
        @endphp
        <section aria-labelledby="daftar-kelompok-guru">
            <h2 id="daftar-kelompok-guru" class="sp-serif text-lg font-semibold text-[#173a63]">Filter Kelompok Soal</h2>
            <p class="text-sm text-[#5d6b7a] mt-1">Pilih kelompok sesuai pertemuan, semua soal kelompok itu langsung tampil di bawah. Kelas dipilih lewat popup saat paket diaktifkan; menu siswa aktif otomatis.</p>
            <form method="GET" action="{{ url('/app/latihan-sheet-guru') }}" class="mt-3 flex flex-wrap gap-2" role="radiogroup" aria-label="Pilih kelompok latihan">
                @foreach(\App\Support\LatihanSheetSoal::kelompok() as $slug => $judulKelompok)
                @php $aktifDi = $kelasGuru->filter(fn ($k) => in_array($slug, $paketAktif[$k->id] ?? [], true)); @endphp
                <label class="cursor-pointer">
                    <input type="radio" name="kelompok" value="{{ $slug }}" class="peer sr-only" @checked($slug === $kelompokTerpilih) onchange="this.form.submit()">
                    <span class="inline-flex min-h-[48px] items-center rounded-sm border-2 px-4 font-bold peer-checked:border-[#173a63] peer-checked:bg-[#173a63] peer-checked:text-white border-[#d8d2c4] bg-white text-[#5d6b7a]">
                        {{ $judulKelompok }}@if($aktifDi->isNotEmpty())<span class="ml-2 inline-block h-2.5 w-2.5 rounded-full bg-emerald-500" title="Aktif di {{ $aktifDi->pluck('nama_kelas')->implode(', ') }}"></span>@endif
                    </span>
                </label>
                @endforeach
            </form>

            {{-- Kelas tidak ditampilkan di halaman: hanya popup centang saat paket diaktifkan (Wahyu 18 Des 2026), anti-slop identitas sekolah --}}
            @php $paketAktifDi = $kelasGuru->filter(fn ($k) => in_array($kelompokTerpilih, $paketAktif[$k->id] ?? [], true)); @endphp
            <div class="mt-5 flex flex-wrap items-center gap-3 border-y-2 border-[#d9a441] bg-white px-4 py-3">
                <p class="text-sm text-[#33475c]">Paket <strong class="text-[#173a63]">{{ $judulTerpilih }}</strong>
                    {{ $paketAktifDi->isEmpty() ? 'belum aktif di kelas mana pun.' : 'aktif di ' . $paketAktifDi->pluck('nama_kelas')->implode(', ') . '.' }}</p>
                <button type="button" onclick="document.getElementById('popup-kelas-paket').showModal()"
                    class="ml-auto min-h-[48px] rounded-sm bg-[#173a63] px-5 font-bold text-white">Aktifkan Paket untuk Kelas</button>
            </div>
            <dialog id="popup-kelas-paket" aria-labelledby="popup-kelas-paket-judul"
                class="w-[calc(100%-2rem)] max-w-md rounded-sm border border-[#d8d2c4] bg-[#faf8f3] p-0 text-[#33475c] backdrop:bg-black/50">
                <form method="POST" action="{{ url('/app/latihan-sheet-guru/kelompok-kelas') }}">
                    @csrf
                    <input type="hidden" name="kelompok" value="{{ $kelompokTerpilih }}">
                    <div class="bg-[#173a63] px-5 py-4 border-b-4 border-[#d9a441]">
                        <h3 id="popup-kelas-paket-judul" class="sp-serif text-lg font-semibold text-white">Aktifkan Paket {{ $judulTerpilih }}</h3>
                        <p class="text-sm text-blue-100 mt-1">Centang kelas yang sedang belajar materi ini. Menu Latihan tampil otomatis di HP siswa kelas tercentang.</p>
                    </div>
                    <div class="max-h-[50vh] overflow-y-auto divide-y divide-[#e3ddd0] px-5">
                        @foreach($kelasGuru as $k)
                        <label class="flex min-h-[52px] cursor-pointer items-center gap-3 py-2 font-semibold text-[#173a63]">
                            <input type="checkbox" name="kelas_ids[]" value="{{ $k->id }}"
                                class="h-6 w-6 shrink-0 accent-[#173a63]"
                                @checked(in_array($kelompokTerpilih, $paketAktif[$k->id] ?? [], true))>
                            {{ $k->nama_kelas }}
                        </label>
                        @endforeach
                    </div>
                    <div class="flex gap-2 border-t border-[#e3ddd0] px-5 py-4">
                        <button type="button" onclick="document.getElementById('popup-kelas-paket').close()"
                            class="min-h-[48px] flex-1 rounded-sm border-2 border-[#173a63] bg-white px-4 font-bold text-[#173a63]">Batal</button>
                        <button type="submit" class="min-h-[48px] flex-1 rounded-sm bg-[#173a63] px-4 font-bold text-white">Simpan</button>
                    </div>
                </form>
            </dialog>

            <p class="mt-5 text-xs font-bold uppercase tracking-wide text-[#8a5708]">Soal {{ $judulTerpilih }} ({{ $bawaanPaket->count() + $guruPaket->count() }})</p>
            <div class="mt-2 divide-y divide-[#e3ddd0] border border-[#e3ddd0] rounded-md bg-white">
                @foreach($bawaanPaket as $soal)
                <div class="px-4 py-3">
                    <details>
                        <summary class="cursor-pointer min-h-[44px]">
                            <span class="font-semibold text-[#173a63]">{{ $soal['judul'] }}</span>
                            <span class="block text-xs text-[#5d6b7a]">{{ $soal['tingkat'] }}@if($soal['fungsi']) · wajib {{ $soal['fungsi'] }}@endif · ketuk untuk melihat isi soal</span>
                        </summary>
                        <div class="mt-2 text-sm text-[#33475c] grid gap-2">
                            <p>{{ $soal['cerita'] }}</p>
                            <p><strong>Tugas:</strong> {{ $soal['tugas'] }}</p>
                            <p><strong>Data:</strong> @foreach($soal['data'] as $b){{ $b[0] }} = {{ $b[1] }}@if(!$loop->last); @endif @endforeach</p>
                            <p><strong>{{ $soal['label_target'] }} (jawaban benar):</strong> {{ $soal['hasil'] }}</p>
                            @if($soal['pembahasan'])<p><strong>Pembahasan:</strong> {{ $soal['pembahasan'] }}</p>@endif
                        </div>
                    </details>
                    <div class="mt-2 flex flex-wrap gap-2">
                        <a href="{{ url('/app/latihan-sheet-guru?kelompok=' . $kelompokTerpilih . '&edit_bawaan=' . $soal['kode']) }}#buat-soal"
                           class="inline-flex items-center min-h-[48px] rounded-md border-2 border-[#173a63] px-5 font-bold text-[#173a63] bg-white">Edit</a>
                        <form method="POST" action="{{ url('/app/latihan-sheet-guru/soal-bawaan/' . $soal['kode']) }}" onsubmit="return confirm('Hapus soal bawaan &quot;{{ addslashes($soal['judul']) }}&quot; untuk Anda? Guru lain tidak berubah.')">
                            @csrf @method('DELETE')
                            <button class="min-h-[48px] rounded-md bg-red-700 px-5 font-bold text-white">Hapus</button>
                        </form>
                    </div>
                </div>
                @endforeach
                @foreach($guruPaket as $sg)
                <div class="px-4 py-3">
                    <details>
                        <summary class="cursor-pointer min-h-[44px]">
                            <span class="font-semibold text-[#173a63]">{{ $sg->judul }}</span>
                            @php $kelasAktifSoal = $kelasGuru->filter(fn ($k) => in_array($k->id, $kelasSoalGuru[$sg->kode()] ?? [], true)); @endphp
                            <span class="block text-xs text-[#5d6b7a]">Buatan saya · {{ $sg->terbit ? ($kelasAktifSoal->isEmpty() ? 'Terbit, belum dipilih untuk kelas mana pun' : 'Terbit, aktif di ' . $kelasAktifSoal->pluck('nama_kelas')->implode(', ')) : 'Draft' }}@if($sg->fungsi) · wajib {{ $sg->fungsi }}@endif · ketuk untuk melihat isi soal</span>
                        </summary>
                        <div class="mt-2 text-sm text-[#33475c] grid gap-2">
                            <p>{{ $sg->cerita }}</p>
                            <p><strong>Tugas:</strong> {{ $sg->tugas }}</p>
                            <p><strong>Data:</strong> @foreach(json_decode($sg->data_json, true) ?: [] as $b){{ $b[0] }} = {{ $b[1] }}@if(!$loop->last); @endif @endforeach</p>
                            <p><strong>{{ $sg->label_target }} (jawaban benar):</strong> {{ $sg->hasil }}</p>
                            @if($sg->pembahasan)<p><strong>Pembahasan:</strong> {{ $sg->pembahasan }}</p>@endif
                        </div>
                    </details>
                    @if($sg->terbit)
                    <div class="mt-3">
                        <button type="button" onclick="document.getElementById('popup-kelas-soal-{{ $sg->id }}').showModal()"
                            class="min-h-[48px] rounded-sm border-2 border-[#173a63] bg-white px-5 font-bold text-[#173a63]">Pilih Kelas untuk Soal Ini</button>
                    </div>
                    <dialog id="popup-kelas-soal-{{ $sg->id }}" aria-labelledby="popup-kelas-soal-{{ $sg->id }}-judul"
                        class="w-[calc(100%-2rem)] max-w-md rounded-sm border border-[#d8d2c4] bg-[#faf8f3] p-0 text-[#33475c] backdrop:bg-black/50">
                        <form method="POST" action="{{ url('/app/latihan-sheet-guru/soal-kelas') }}">
                            @csrf
                            <input type="hidden" name="soal_kode" value="{{ $sg->kode() }}">
                            <div class="bg-[#173a63] px-5 py-4 border-b-4 border-[#d9a441]">
                                <h3 id="popup-kelas-soal-{{ $sg->id }}-judul" class="sp-serif text-lg font-semibold text-white">Pilih Kelas</h3>
                                <p class="text-sm text-blue-100 mt-1">Centang kelas untuk soal &quot;{{ $sg->judul }}&quot;. Paketnya juga harus aktif agar tampil di HP siswa.</p>
                            </div>
                            <div class="max-h-[50vh] overflow-y-auto divide-y divide-[#e3ddd0] px-5">
                                @foreach($kelasGuru as $k)
                                <label class="flex min-h-[52px] cursor-pointer items-center gap-3 py-2 font-semibold text-[#173a63]">
                                    <input type="checkbox" name="kelas_ids[]" value="{{ $k->id }}"
                                        class="h-6 w-6 shrink-0 accent-[#173a63]"
                                        @checked(in_array($k->id, $kelasSoalGuru[$sg->kode()] ?? [], true))>
                                    {{ $k->nama_kelas }}
                                </label>
                                @endforeach
                            </div>
                            <div class="flex gap-2 border-t border-[#e3ddd0] px-5 py-4">
                                <button type="button" onclick="document.getElementById('popup-kelas-soal-{{ $sg->id }}').close()"
                                    class="min-h-[48px] flex-1 rounded-sm border-2 border-[#173a63] bg-white px-4 font-bold text-[#173a63]">Batal</button>
                                <button type="submit" class="min-h-[48px] flex-1 rounded-sm bg-[#173a63] px-4 font-bold text-white">Simpan</button>
                            </div>
                        </form>
                    </dialog>
                    @endif
                    <div class="mt-2 flex flex-wrap gap-2">
                        <a href="{{ url('/app/latihan-sheet-guru?kelompok=' . $kelompokTerpilih . '&edit=' . $sg->id) }}#buat-soal"
                           class="inline-flex items-center min-h-[48px] rounded-md border-2 border-[#173a63] px-5 font-bold text-[#173a63] bg-white">Edit</a>
                        <form method="POST" action="{{ url('/app/latihan-sheet-guru/soal-baru/' . $sg->id) }}" onsubmit="return confirm('Hapus soal &quot;{{ addslashes($sg->judul) }}&quot;? Progres siswa untuk soal ini ikut terhapus dan tidak bisa dikembalikan.')">
                            @csrf @method('DELETE')
                            <button class="min-h-[48px] rounded-md bg-red-700 px-5 font-bold text-white">Hapus</button>
                        </form>
                    </div>
                </div>
                @endforeach
                @if($bawaanPaket->isEmpty() && $guruPaket->isEmpty())
                <p class="px-4 py-3 text-sm text-[#5d6b7a]">Belum ada soal di kelompok ini. Buat soal baru dengan formulir di bawah.</p>
                @endif
            </div>
        </section>

        {{-- Buat / edit soal: dilipat, tampil hanya saat dibuka --}}
        @php
            $e = $soalEdit ?? null;
            $bukaForm = $e || $errors->any() || session('uji_gagal') || old('judul');
            $dataEdit = $e ? (json_decode($e->data_json, true) ?: []) : [];
            $petunjukEdit = $e ? implode("\n", json_decode($e->petunjuk_json ?? '[]', true) ?: []) : '';
        @endphp
        <details id="buat-soal" class="mt-6 border border-[#e3ddd0] bg-white rounded-md overflow-hidden" @if($bukaForm) open @endif>
            <summary class="cursor-pointer px-4 py-4 min-h-[56px] list-none">
                <span class="flex flex-wrap items-center justify-between gap-2">
                    <span class="sp-serif text-lg font-semibold text-[#173a63]">{{ $e ? 'Edit Soal: ' . $e->judul : 'Buat Soal Latihan Baru' }}</span>
                    <span class="text-sm font-bold text-[#8a5708]">{{ $e ? 'Formulir edit terbuka ▴' : 'Ketuk untuk input soal baru ▾' }}</span>
                </span>
            </summary>
            <div class="border-t border-[#e3ddd0] px-4 py-4">
            <p class="text-sm text-[#5d6b7a]">Pilih kelompok sesuai pertemuan, tulis narasi dan data tabel, tentukan jawaban benar dan fungsi wajib. Soal dibuat tanpa kelas tujuan; setelah terbit, pilih kelasnya pada soal itu di dalam paketnya. Tekan <strong>Uji Soal</strong> dulu: rumus contoh Anda harus menghasilkan jawaban benar. Sel target otomatis di kolom B setelah baris data terakhir.</p>
            @if(session('uji_gagal'))
            <div class="mt-3 border border-amber-300 bg-amber-50 text-amber-900 px-4 py-3 rounded-md text-sm font-semibold">{{ session('uji_gagal') }}</div>
            @endif
            <form method="POST" action="{{ ($e && $e->id) ? url('/app/latihan-sheet-guru/soal-baru/' . $e->id) : url('/app/latihan-sheet-guru/soal-baru') }}" class="mt-4 grid gap-3 sm:grid-cols-2">
                @csrf
                @if($e && $e->bawaan_kode)<input type="hidden" name="bawaan_kode" value="{{ $e->bawaan_kode }}">@endif
                <label class="block sm:col-span-2"><span class="text-xs font-bold uppercase tracking-wide text-[#8a5708]">Kelompok</span>
                    <select name="kelompok" class="mt-1 w-full min-h-[48px] rounded-md border border-[#d8d2c4] px-3">
                        @foreach(\App\Support\LatihanSheetSoal::kelompok() as $judulKelompok)
                        <option value="{{ $judulKelompok }}" @selected(old('kelompok', $e->kelompok ?? $judulTerpilih) === $judulKelompok)>{{ $judulKelompok }}</option>
                        @endforeach
                    </select></label>
                <label class="block sm:col-span-2"><span class="text-xs font-bold uppercase tracking-wide text-[#8a5708]">Judul Soal</span>
                    <input name="judul" value="{{ old('judul', $e->judul ?? '') }}" required maxlength="160" class="mt-1 w-full min-h-[48px] rounded-md border border-[#d8d2c4] px-3" placeholder="Total Penjualan Koperasi"></label>
                <label class="block sm:col-span-2"><span class="text-xs font-bold uppercase tracking-wide text-[#8a5708]">Narasi Soal</span>
                    <textarea name="cerita" required rows="2" class="mt-1 w-full rounded-md border border-[#d8d2c4] px-3 py-2" placeholder="Koperasi sekolah mencatat penjualan tiga hari ini.">{{ old('cerita', $e->cerita ?? '') }}</textarea></label>
                <label class="block sm:col-span-2"><span class="text-xs font-bold uppercase tracking-wide text-[#8a5708]">Tugas Siswa</span>
                    <textarea name="tugas" required rows="2" class="mt-1 w-full rounded-md border border-[#d8d2c4] px-3 py-2" placeholder="Gunakan fungsi SUM untuk menghitung total penjualan.">{{ old('tugas', $e->tugas ?? '') }}</textarea></label>
                <label class="block"><span class="text-xs font-bold uppercase tracking-wide text-[#8a5708]">Judul Kolom A</span>
                    <select name="header_a" class="mt-1 w-full min-h-[48px] rounded-md border border-[#d8d2c4] px-3">
                        @foreach(array_unique(array_merge(['Keterangan','Hari','Barang','Nama Siswa','Mata Pelajaran','Bulan','Kelas'], [$e->header_a ?? 'Keterangan'])) as $ha)
                        <option value="{{ $ha }}" @selected(old('header_a', $e->header_a ?? 'Keterangan') === $ha)>{{ $ha }}</option>
                        @endforeach
                    </select></label>
                <label class="block"><span class="text-xs font-bold uppercase tracking-wide text-[#8a5708]">Judul Kolom B</span>
                    <select name="header_b" class="mt-1 w-full min-h-[48px] rounded-md border border-[#d8d2c4] px-3">
                        @foreach(array_unique(array_merge(['Nilai','Harga (Rp)','Jumlah','Penjualan (Rp)','Skor','Banyaknya'], [$e->header_b ?? 'Nilai'])) as $hb)
                        <option value="{{ $hb }}" @selected(old('header_b', $e->header_b ?? 'Nilai') === $hb)>{{ $hb }}</option>
                        @endforeach
                    </select></label>
                <div class="sm:col-span-2">
                    <span class="text-xs font-bold uppercase tracking-wide text-[#8a5708]">Data Tabel</span>
                    <p class="text-xs text-[#5d6b7a] mt-1">Isi keterangan dan nilainya per baris. Baris kosong diabaikan.</p>
                    <div id="baris-data" class="mt-2 grid gap-2">
                        @php
                            $oldKet = old('data_keterangan', $dataEdit ? array_column($dataEdit, 0) : ['','','']);
                            $oldNil = old('data_nilai', $dataEdit ? array_column($dataEdit, 1) : ['','','']);
                        @endphp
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
                        @foreach(array_unique(array_merge(['Total','Rata-rata','Nilai Tertinggi','Nilai Terendah','Jumlah Data','Hasil','Keterangan'], [$e->label_target ?? 'Total'])) as $lt)
                        <option value="{{ $lt }}" @selected(old('label_target', $e->label_target ?? 'Total') === $lt)>{{ $lt }}</option>
                        @endforeach
                    </select></label>
                <label class="block"><span class="text-xs font-bold uppercase tracking-wide text-[#8a5708]">Jenis Jawaban</span>
                    <select name="jenis_jawaban" class="mt-1 w-full min-h-[48px] rounded-md border border-[#d8d2c4] px-3">
                        <option value="angka" @selected(old('jenis_jawaban', ($e && !is_numeric($e->hasil)) ? 'teks' : 'angka') === 'angka')>Angka</option>
                        <option value="teks" @selected(old('jenis_jawaban', ($e && !is_numeric($e->hasil)) ? 'teks' : 'angka') === 'teks')>Teks (mis. Lulus / Remedial)</option>
                    </select></label>
                <label class="block"><span class="text-xs font-bold uppercase tracking-wide text-[#8a5708]">Jawaban Benar</span>
                    <input name="hasil" value="{{ old('hasil', $e->hasil ?? '') }}" required maxlength="120" class="mt-1 w-full min-h-[48px] rounded-md border border-[#d8d2c4] px-3" placeholder="185000"></label>
                <label class="block"><span class="text-xs font-bold uppercase tracking-wide text-[#8a5708]">Fungsi Wajib</span>
                    <select name="fungsi" class="mt-1 w-full min-h-[48px] rounded-md border border-[#d8d2c4] px-3">
                        <option value="">Tanpa fungsi wajib (alamat sel)</option>
                        @foreach(['SUM','AVERAGE','MAX','MIN','COUNT','COUNTIF','IF'] as $f)
                        <option value="{{ $f }}" @selected(old('fungsi', $e->fungsi ?? '') === $f)>{{ $f }}</option>
                        @endforeach
                    </select></label>
                <label class="block"><span class="text-xs font-bold uppercase tracking-wide text-[#8a5708]">Rumus Contoh untuk Uji</span>
                    <input name="rumus_uji" value="{{ old('rumus_uji') }}" maxlength="200" class="mt-1 w-full min-h-[48px] rounded-md border border-[#d8d2c4] px-3 font-mono" placeholder="=SUM(B2:B4)"></label>
                <label class="block sm:col-span-2"><span class="text-xs font-bold uppercase tracking-wide text-[#8a5708]">Petunjuk (opsional, satu baris satu petunjuk)</span>
                    <textarea name="petunjuk" rows="2" class="mt-1 w-full rounded-md border border-[#d8d2c4] px-3 py-2">{{ old('petunjuk', $petunjukEdit) }}</textarea></label>
                <label class="block sm:col-span-2"><span class="text-xs font-bold uppercase tracking-wide text-[#8a5708]">Pembahasan (opsional, tampil setelah siswa benar)</span>
                    <textarea name="pembahasan" rows="2" class="mt-1 w-full rounded-md border border-[#d8d2c4] px-3 py-2">{{ old('pembahasan', $e->pembahasan ?? '') }}</textarea></label>
                <div class="sm:col-span-2 flex flex-wrap gap-3">
                    <button name="aksi" value="uji" class="min-h-[52px] rounded-md border-2 border-[#173a63] px-5 font-bold text-[#173a63] bg-white">Uji Soal</button>
                    <button name="aksi" value="draft" class="min-h-[52px] rounded-md border-2 border-[#8a5708] px-5 font-bold text-[#8a5708] bg-white">Simpan Draft</button>
                    <button name="aksi" value="terbit" class="min-h-[52px] rounded-md px-5 font-bold text-white bg-[#173a63]">{{ $e ? 'Simpan & Terbitkan' : 'Terbitkan Soal' }}</button>
                    @if($e)
                    <a href="{{ url('/app/latihan-sheet-guru') }}" class="inline-flex items-center min-h-[52px] rounded-md border-2 border-[#d8d2c4] px-5 font-bold text-[#5d6b7a] bg-white">Batal Edit</a>
                    @endif
                </div>
            </form>
            </div>
        </details>

        {{-- Progres siswa per kelas --}}
        <section class="mt-8" aria-labelledby="progres-siswa">
            <h2 id="progres-siswa" class="sp-serif text-lg font-semibold text-[#173a63]">Progres Siswa</h2>
            <p class="text-sm text-[#5d6b7a] mt-1">Ketuk kelas untuk melihat progresnya. Tanda ✓ berarti soal selesai dijawab benar. Progres latihan bukan nilai rapor.</p>
            <div class="mt-3 grid gap-3">
            @foreach($kelasGuru as $k)
            @php
                $soalsKelas = $soalsPerKelas[$k->id] ?? collect($soalsBawaan);
                $siswasKelas = $siswasPerKelas[$k->id] ?? [];
            @endphp
            <details class="border border-[#e3ddd0] bg-white rounded-md overflow-hidden">
                <summary class="cursor-pointer px-4 py-3 min-h-[52px] list-none">
                    <span class="flex flex-wrap items-center justify-between gap-2">
                        <span class="font-bold text-[#173a63]">Progres Siswa {{ $k->nama_kelas }}</span>
                        <span class="text-xs text-[#5d6b7a]">{{ count($siswasKelas) }} siswa · {{ count($paketAktif[$k->id] ?? []) }} paket aktif ▾</span>
                    </span>
                </summary>
                <div class="border-t border-[#e3ddd0] overflow-x-auto">
                    <table class="w-full border-collapse text-sm">
                        <thead>
                            <tr class="bg-[#173a63] text-white">
                                <th class="border border-[#d8d2c4] px-3 py-2 text-left">Nama Siswa</th>
                                <th class="border border-[#d8d2c4] px-3 py-2 text-center">Selesai</th>
                                @foreach($soalsKelas as $i => $soal)
                                <th class="border border-[#d8d2c4] px-2 py-2 text-center" title="{{ $soal['judul'] }}">{{ $i + 1 }}</th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($siswasKelas as $siswa)
                            @php $selesaiSiswa = collect($progres[$siswa->id] ?? [])->where('selesai', true)->count(); @endphp
                            <tr>
                                <td class="border border-[#e3ddd0] px-3 py-2 font-semibold text-[#173a63]">{{ $siswa->user->name ?? '-' }}</td>
                                <td class="border border-[#e3ddd0] px-3 py-2 text-center font-bold">{{ $selesaiSiswa }}/{{ $soalsKelas->count() }}</td>
                                @foreach($soalsKelas as $soal)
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
                            <tr><td colspan="{{ $soalsKelas->count() + 2 }}" class="px-3 py-4 text-[#5d6b7a]">Belum ada siswa di kelas ini.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </details>
            @endforeach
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
