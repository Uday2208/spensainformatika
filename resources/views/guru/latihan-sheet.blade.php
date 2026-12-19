@extends('layouts.app')
@section('title', 'Latihan Sheet')
@section('page_title', 'Latihan Sheet')
@section('content')

@if(session('success'))
<div class="mb-4 border border-emerald-300 bg-emerald-50 text-emerald-900 px-4 py-3 rounded-md text-sm font-semibold">{{ session('success') }}</div>
@endif
@if(session('peringatan_tabrakan_latihan'))
<div class="mb-4 border border-amber-300 bg-amber-50 text-amber-950 px-4 py-3 rounded-md text-sm">
    <p class="font-bold">Peringatan pengaturan bersama — belum ada yang diubah.</p>
    <p class="mt-1">{{ session('peringatan_tabrakan_latihan') }}</p>
    @php $pendingTabrakan = session('latihan_tabrakan_pending'); @endphp
    @if($pendingTabrakan)
    <form method="POST" action="{{ $pendingTabrakan['url'] }}" class="mt-3">
        @csrf
        <input type="hidden" name="konfirmasi_tabrakan" value="1">
        @foreach(($pendingTabrakan['data'] ?? []) as $kunci => $nilai)
            @if(is_array($nilai))
                @foreach($nilai as $item)<input type="hidden" name="{{ $kunci }}[]" value="{{ $item }}">@endforeach
            @else
                <input type="hidden" name="{{ $kunci }}" value="{{ $nilai }}">
            @endif
        @endforeach
        <button type="submit" class="btn-compact bg-amber-600 hover:bg-amber-700 text-white font-bold px-4 min-h-[44px] rounded-md">Ya, Terapkan Perubahan Saya</button>
    </form>
    @endif
    <p class="text-xs mt-2">Bila tidak jadi, abaikan peringatan ini.</p>
</div>
@endif
@if($errors->any())
<div class="mb-4 border border-red-300 bg-red-50 text-red-900 px-4 py-3 rounded-md text-sm">
    <strong class="block">Terjadi kesalahan:</strong>
    <ul class="list-disc ml-5 mt-1">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
</div>
@endif

<div class="max-w-5xl mx-auto bg-[#FFFBE8] border border-[#DDE4D6] rounded-md overflow-hidden">
    <div class="bg-[#17663B] text-white px-5 py-5 sm:px-7 border-b-4 border-[#E8C547]">
        <p class="text-[11px] font-bold uppercase tracking-[0.14em] text-blue-200">SMPN 1 Sumedang · Informatika</p>
        <h1 class="sp-serif text-2xl sm:text-3xl font-semibold mt-2">Latihan Sheet Kelas 7</h1>
        <p class="text-blue-100 text-sm mt-1">Pilih paket latihan untuk kelas ampuan sesuai pertemuan. Menu Latihan tampil otomatis di HP siswa bila ada paket yang aktif, dan hilang bila semua paket nonaktif.</p>
    </div>

    @if(!empty($perluPembaruan))
    <div class="px-5 sm:px-7 py-6">
        <p class="text-sm text-[#52665A]">Database belum diperbarui. Admin perlu menekan <strong>Jalankan Pembaruan Database</strong> di Pengaturan terlebih dahulu.</p>
    </div>
    @elseif($kelasGuru->isEmpty())
    <div class="px-5 sm:px-7 py-6">
        <p class="text-sm text-[#52665A]">Anda belum mengampu kelas. Hubungi admin untuk pengaturan kelas ampuan.</p>
    </div>
    @else
    <div class="px-5 sm:px-7 py-5">

        {{-- Kelompok latihan: satu dropdown pilihan (select), soal kelompok terpilih langsung tampil di bawah (Wahyu 18 Des 2026) --}}
        @php
            $judulTerpilih = \App\Support\LatihanSheetSoal::kelompok()[$kelompokTerpilih];
            $bawaanPaket = collect($soalsBawaan)->where('kelompok', $judulTerpilih)->values();
            $guruPaket = $soalGurus->where('kelompok', $judulTerpilih)->values();
        @endphp
        <section aria-labelledby="daftar-kelompok-guru">
            <h2 id="daftar-kelompok-guru" class="sp-serif text-lg font-semibold text-[#17663B]">Filter Kelompok Soal</h2>
            <p class="text-sm text-[#52665A] mt-1">Pilih kelompok sesuai pertemuan, semua soal kelompok itu langsung tampil di bawah. Kelas dipilih lewat popup saat paket diaktifkan; menu siswa aktif otomatis.</p>
            <form method="GET" action="{{ url('/app/latihan-sheet-guru') }}" class="mt-3">
                <label for="filter-kelompok-soal" class="text-xs font-bold uppercase tracking-wide text-[#A84B0B]">Kelompok Soal</label>
                <select id="filter-kelompok-soal" name="kelompok" aria-label="Pilih kelompok latihan"
                    class="mt-1 w-full min-h-[52px] rounded-sm border-2 border-[#17663B] bg-white px-3 text-base font-bold text-[#17663B]"
                    onchange="this.form.submit()">
                    @foreach(\App\Support\LatihanSheetSoal::kelompok() as $slug => $judulKelompok)
                    @php $aktifDi = $kelasGuru->filter(fn ($k) => in_array($slug, $paketAktif[$k->id] ?? [], true)); @endphp
                    <option value="{{ $slug }}" @selected($slug === $kelompokTerpilih)>{{ $judulKelompok }}@if($aktifDi->isNotEmpty()) — aktif di {{ $aktifDi->pluck('nama_kelas')->implode(', ') }}@endif</option>
                    @endforeach
                </select>
            </form>

            {{-- Kelas tidak ditampilkan di halaman: hanya popup centang saat paket diaktifkan (Wahyu 18 Des 2026), anti-slop identitas sekolah --}}
            @php $paketAktifDi = $kelasGuru->filter(fn ($k) => in_array($kelompokTerpilih, $paketAktif[$k->id] ?? [], true)); @endphp
            <div class="mt-5 flex flex-wrap items-center gap-3 border-y-2 border-[#E8C547] bg-white px-4 py-3">
                <p class="text-sm text-[#17365B]">Paket <strong class="text-[#17663B]">{{ $judulTerpilih }}</strong>
                    {{ $paketAktifDi->isEmpty() ? 'belum aktif di kelas mana pun.' : 'aktif di ' . $paketAktifDi->pluck('nama_kelas')->implode(', ') . '.' }}</p>
                <button type="button" onclick="document.getElementById('popup-kelas-paket').showModal()"
                    class="ml-auto min-h-[48px] rounded-sm bg-[#17663B] px-5 font-bold text-white">Aktifkan Paket untuk Kelas</button>
            </div>
            <dialog id="popup-kelas-paket" aria-labelledby="popup-kelas-paket-judul"
                class="w-[calc(100%-2rem)] max-w-md rounded-sm border border-[#CBD8C4] bg-[#FFFBE8] p-0 text-[#17365B] backdrop:bg-black/50">
                <form method="POST" action="{{ url('/app/latihan-sheet-guru/kelompok-kelas') }}">
                    @csrf
                    <input type="hidden" name="kelompok" value="{{ $kelompokTerpilih }}">
                    <div class="bg-[#17663B] px-5 py-4 border-b-4 border-[#E8C547]">
                        <h3 id="popup-kelas-paket-judul" class="sp-serif text-lg font-semibold text-white">Aktifkan Paket {{ $judulTerpilih }}</h3>
                        <p class="text-sm text-blue-100 mt-1">Centang kelas yang sedang belajar materi ini. Menu Latihan tampil otomatis di HP siswa kelas tercentang.</p>
                    </div>
                    <div class="max-h-[50vh] overflow-y-auto divide-y divide-[#DDE4D6] px-5">
                        @foreach($kelasGuru as $k)
                        <label class="flex min-h-[52px] cursor-pointer items-center gap-3 py-2 font-semibold text-[#17663B]">
                            <input type="checkbox" name="kelas_ids[]" value="{{ $k->id }}"
                                class="h-6 w-6 shrink-0 accent-[#17663B]"
                                @checked(in_array($kelompokTerpilih, $paketAktif[$k->id] ?? [], true))>
                            {{ $k->nama_kelas }}
                        </label>
                        @endforeach
                    </div>
                    <div class="flex gap-2 border-t border-[#DDE4D6] px-5 py-4">
                        <button type="button" onclick="document.getElementById('popup-kelas-paket').close()"
                            class="min-h-[48px] flex-1 rounded-sm border-2 border-[#17663B] bg-white px-4 font-bold text-[#17663B]">Batal</button>
                        <button type="submit" class="min-h-[48px] flex-1 rounded-sm bg-[#17663B] px-4 font-bold text-white">Simpan</button>
                    </div>
                </form>
            </dialog>

            <p class="mt-5 text-xs font-bold uppercase tracking-wide text-[#A84B0B]">Soal {{ $judulTerpilih }} ({{ $bawaanPaket->count() + $guruPaket->count() }})</p>
            <div class="mt-2 divide-y divide-[#DDE4D6] border border-[#DDE4D6] rounded-md bg-white">
                @foreach($bawaanPaket as $soal)
                <div class="px-4 py-3">
                    <details>
                        <summary class="cursor-pointer min-h-[44px]">
                            <span class="font-semibold text-[#17663B]">{{ $soal['judul'] }}</span>
                            <span class="block text-xs text-[#52665A]">{{ $soal['tingkat'] }}@if($soal['fungsi']) · wajib {{ $soal['fungsi'] }}@endif · ketuk untuk melihat isi soal</span>
                        </summary>
                        <div class="mt-2 text-sm text-[#17365B] grid gap-2">
                            <p>{{ $soal['cerita'] }}</p>
                            <p><strong>Tugas:</strong> {{ $soal['tugas'] }}</p>
                            <p><strong>Data:</strong> @foreach($soal['data'] as $b){{ $b[0] }} = {{ $b[1] }}@if(!$loop->last); @endif @endforeach</p>
                            <p><strong>{{ $soal['label_target'] }} (jawaban benar):</strong> {{ $soal['hasil'] }}</p>
                            @if($soal['pembahasan'])<p><strong>Pembahasan:</strong> {{ $soal['pembahasan'] }}</p>@endif
                        </div>
                    </details>
                    <div class="mt-2 flex flex-wrap gap-2">
                        <a href="{{ url('/app/latihan-sheet-guru?kelompok=' . $kelompokTerpilih . '&edit_bawaan=' . $soal['kode']) }}#buat-soal"
                           class="inline-flex items-center min-h-[48px] rounded-md border-2 border-[#17663B] px-5 font-bold text-[#17663B] bg-white">Edit</a>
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
                            <span class="font-semibold text-[#17663B]">{{ $sg->judul }}</span>
                            @php $kelasAktifSoal = $kelasGuru->filter(fn ($k) => in_array($k->id, $kelasSoalGuru[$sg->kode()] ?? [], true)); @endphp
                            <span class="block text-xs text-[#52665A]">Buatan saya · {{ $sg->terbit ? ($kelasAktifSoal->isEmpty() ? 'Terbit, belum dipilih untuk kelas mana pun' : 'Terbit, aktif di ' . $kelasAktifSoal->pluck('nama_kelas')->implode(', ')) : 'Draft' }}@if($sg->fungsi) · wajib {{ $sg->fungsi }}@endif · ketuk untuk melihat isi soal</span>
                        </summary>
                        <div class="mt-2 text-sm text-[#17365B] grid gap-2">
                            <p>{{ $sg->cerita }}</p>
                            <p><strong>Tugas:</strong> {{ $sg->tugas }}</p>
                            @if($sg->tabel())
                            <p><strong>Tabel {{ count($sg->tabel()['kolom']) }} kolom × {{ count($sg->tabel()['baris']) }} baris.</strong>
                                Perhitungan: {{ collect($sg->tabel()['kolom'])->filter(fn ($k) => \App\Support\LatihanSheetSoal::jenisKolom($k) === 'hitung')->pluck('judul')->implode(', ') }}.
                                Jawaban semua sel target dihitung sistem dari rumus contoh.</p>
                            @else
                            <p><strong>Data:</strong> @foreach(json_decode($sg->data_json, true) ?: [] as $b){{ $b[0] }} = {{ $b[1] }}@if(!$loop->last); @endif @endforeach</p>
                            <p><strong>{{ $sg->label_target }} (jawaban benar):</strong> {{ $sg->hasil }}</p>
                            @endif
                            @if($sg->pembahasan)<p><strong>Pembahasan:</strong> {{ $sg->pembahasan }}</p>@endif
                        </div>
                    </details>
                    @if($sg->terbit)
                    <div class="mt-3">
                        <button type="button" onclick="document.getElementById('popup-kelas-soal-{{ $sg->id }}').showModal()"
                            class="min-h-[48px] rounded-sm border-2 border-[#17663B] bg-white px-5 font-bold text-[#17663B]">Pilih Kelas untuk Soal Ini</button>
                    </div>
                    <dialog id="popup-kelas-soal-{{ $sg->id }}" aria-labelledby="popup-kelas-soal-{{ $sg->id }}-judul"
                        class="w-[calc(100%-2rem)] max-w-md rounded-sm border border-[#CBD8C4] bg-[#FFFBE8] p-0 text-[#17365B] backdrop:bg-black/50">
                        <form method="POST" action="{{ url('/app/latihan-sheet-guru/soal-kelas') }}">
                            @csrf
                            <input type="hidden" name="soal_kode" value="{{ $sg->kode() }}">
                            <div class="bg-[#17663B] px-5 py-4 border-b-4 border-[#E8C547]">
                                <h3 id="popup-kelas-soal-{{ $sg->id }}-judul" class="sp-serif text-lg font-semibold text-white">Pilih Kelas</h3>
                                <p class="text-sm text-blue-100 mt-1">Centang kelas untuk soal &quot;{{ $sg->judul }}&quot;. Paketnya juga harus aktif agar tampil di HP siswa.</p>
                            </div>
                            <div class="max-h-[50vh] overflow-y-auto divide-y divide-[#DDE4D6] px-5">
                                @foreach($kelasGuru as $k)
                                <label class="flex min-h-[52px] cursor-pointer items-center gap-3 py-2 font-semibold text-[#17663B]">
                                    <input type="checkbox" name="kelas_ids[]" value="{{ $k->id }}"
                                        class="h-6 w-6 shrink-0 accent-[#17663B]"
                                        @checked(in_array($k->id, $kelasSoalGuru[$sg->kode()] ?? [], true))>
                                    {{ $k->nama_kelas }}
                                </label>
                                @endforeach
                            </div>
                            <div class="flex gap-2 border-t border-[#DDE4D6] px-5 py-4">
                                <button type="button" onclick="document.getElementById('popup-kelas-soal-{{ $sg->id }}').close()"
                                    class="min-h-[48px] flex-1 rounded-sm border-2 border-[#17663B] bg-white px-4 font-bold text-[#17663B]">Batal</button>
                                <button type="submit" class="min-h-[48px] flex-1 rounded-sm bg-[#17663B] px-4 font-bold text-white">Simpan</button>
                            </div>
                        </form>
                    </dialog>
                    @endif
                    <div class="mt-2 flex flex-wrap gap-2">
                        <a href="{{ url('/app/latihan-sheet-guru?kelompok=' . $kelompokTerpilih . '&edit=' . $sg->id) }}#buat-soal"
                           class="inline-flex items-center min-h-[48px] rounded-md border-2 border-[#17663B] px-5 font-bold text-[#17663B] bg-white">Edit</a>
                        <form method="POST" action="{{ url('/app/latihan-sheet-guru/soal-baru/' . $sg->id) }}" onsubmit="return confirm('Hapus soal &quot;{{ addslashes($sg->judul) }}&quot;? Progres siswa untuk soal ini ikut terhapus dan tidak bisa dikembalikan.')">
                            @csrf @method('DELETE')
                            <button class="min-h-[48px] rounded-md bg-red-700 px-5 font-bold text-white">Hapus</button>
                        </form>
                    </div>
                </div>
                @endforeach
                @if($bawaanPaket->isEmpty() && $guruPaket->isEmpty())
                <p class="px-4 py-3 text-sm text-[#52665A]">Belum ada soal di kelompok ini. Buat soal baru dengan formulir di bawah.</p>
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
        <details id="buat-soal" class="mt-6 border border-[#DDE4D6] bg-white rounded-md overflow-hidden" @if($bukaForm) open @endif>
            <summary class="cursor-pointer px-4 py-4 min-h-[56px] list-none">
                <span class="flex flex-wrap items-center justify-between gap-2">
                    <span class="sp-serif text-lg font-semibold text-[#17663B]">{{ $e ? 'Edit Soal: ' . $e->judul : 'Buat Soal Latihan Baru' }}</span>
                    <span class="text-sm font-bold text-[#A84B0B]">{{ $e ? 'Formulir edit terbuka ▴' : 'Ketuk untuk input soal baru ▾' }}</span>
                </span>
            </summary>
            <div class="border-t border-[#DDE4D6] px-4 py-4">
            <p class="text-sm text-[#52665A]">Pilih kelompok sesuai pertemuan, tulis narasi dan data tabel, tentukan jawaban benar dan fungsi wajib. Soal dibuat tanpa kelas tujuan; setelah terbit, pilih kelasnya pada soal itu di dalam paketnya. Tekan <strong>Uji Soal</strong> dulu: rumus contoh Anda harus menghasilkan jawaban benar. Sel target otomatis di kolom B setelah baris data terakhir.</p>
            @if(session('uji_gagal'))
            <div class="mt-3 border border-amber-300 bg-amber-50 text-amber-900 px-4 py-3 rounded-md text-sm font-semibold">{{ session('uji_gagal') }}</div>
            @endif
            <form method="POST" action="{{ ($e && $e->id) ? url('/app/latihan-sheet-guru/soal-baru/' . $e->id) : url('/app/latihan-sheet-guru/soal-baru') }}" class="mt-4 grid gap-3 sm:grid-cols-2">
                @csrf
                @if($e && $e->bawaan_kode)<input type="hidden" name="bawaan_kode" value="{{ $e->bawaan_kode }}">@endif
                <label class="block sm:col-span-2"><span class="text-xs font-bold uppercase tracking-wide text-[#A84B0B]">Kelompok</span>
                    <select name="kelompok" class="mt-1 w-full min-h-[48px] rounded-md border border-[#CBD8C4] px-3">
                        @foreach(\App\Support\LatihanSheetSoal::kelompok() as $judulKelompok)
                        <option value="{{ $judulKelompok }}" @selected(old('kelompok', $e->kelompok ?? $judulTerpilih) === $judulKelompok)>{{ $judulKelompok }}</option>
                        @endforeach
                    </select></label>
                <label class="block sm:col-span-2"><span class="text-xs font-bold uppercase tracking-wide text-[#A84B0B]">Judul Soal</span>
                    <input name="judul" value="{{ old('judul', $e->judul ?? '') }}" required maxlength="160" class="mt-1 w-full min-h-[48px] rounded-md border border-[#CBD8C4] px-3" placeholder="Total Penjualan Koperasi"></label>
                <label class="block sm:col-span-2"><span class="text-xs font-bold uppercase tracking-wide text-[#A84B0B]">Narasi Soal</span>
                    <textarea name="cerita" required rows="2" class="mt-1 w-full rounded-md border border-[#CBD8C4] px-3 py-2" placeholder="Koperasi sekolah mencatat penjualan tiga hari ini.">{{ old('cerita', $e->cerita ?? '') }}</textarea></label>
                <label class="block sm:col-span-2"><span class="text-xs font-bold uppercase tracking-wide text-[#A84B0B]">Tugas Siswa</span>
                    <textarea name="tugas" required rows="2" class="mt-1 w-full rounded-md border border-[#CBD8C4] px-3 py-2" placeholder="Gunakan fungsi SUM untuk menghitung total penjualan.">{{ old('tugas', $e->tugas ?? '') }}</textarea></label>
                @php
                    $tabelEdit = $e ? $e->tabel() : null;
                    $modeTabelAwal = old('mode_tabel', $tabelEdit ? 1 : 0);
                    if (old('mode_tabel') && old('kolom_judul')) {
                        $kolomAwal = [];
                        foreach (old('kolom_judul') as $i => $j) {
                            $kolomAwal[] = ['judul' => $j, 'jenis' => old('kolom_jenis')[$i] ?? (!empty(old('kolom_target')[$i]) ? 'hitung' : 'data'),
                                'fungsi' => old('kolom_fungsi')[$i] ?? '', 'rumus' => old('kolom_rumus')[$i] ?? ''];
                        }
                        $barisAwal = old('sel_data', []);
                    } elseif ($tabelEdit) {
                        $kolomAwal = $tabelEdit['kolom'];
                        $barisAwal = $tabelEdit['baris'];
                    } else {
                        $kolomAwal = [
                            ['judul' => 'Nama', 'jenis' => 'data', 'fungsi' => '', 'rumus' => ''],
                            ['judul' => 'MTK', 'jenis' => 'isian', 'fungsi' => '', 'rumus' => ''],
                            ['judul' => 'B Inggris', 'jenis' => 'isian', 'fungsi' => '', 'rumus' => ''],
                            ['judul' => 'B Indonesia', 'jenis' => 'isian', 'fungsi' => '', 'rumus' => ''],
                            ['judul' => 'Jumlah Nilai', 'jenis' => 'hitung', 'fungsi' => 'SUM', 'rumus' => '=SUM(B2:D2)'],
                            ['judul' => 'Nilai Rata-rata', 'jenis' => 'hitung', 'fungsi' => 'AVERAGE', 'rumus' => '=AVERAGE(B2:D2)'],
                        ];
                        $barisAwal = [
                            ['Rini', 75, 65, 80, null, null],
                            ['Hasan', 90, 75, 85, null, null],
                            ['Endah', 95, 60, 88, null, null],
                            ['Richi', 50, 55, 67, null, null],
                            ['Sindy', 70, 60, 65, null, null],
                        ];
                    }
                @endphp
                <div class="sm:col-span-2 border-y-2 border-[#E8C547] bg-[#FFFBE8] px-4 py-3">
                    <label class="flex min-h-[52px] cursor-pointer items-center gap-3 font-bold text-[#17663B]">
                        <input type="checkbox" id="mode-tabel" name="mode_tabel" value="1"
                            class="h-6 w-6 shrink-0 accent-[#17663B]" @checked($modeTabelAwal)>
                        Soal tabel banyak kolom (kolom &amp; baris bisa disesuaikan)
                    </label>
                    <p class="text-sm text-[#52665A]">Untuk soal tabel. Tiap kolom pilih jenisnya: <strong>Data</strong> terisi guru, <strong>Isian Siswa</strong> diketik siswa (isi kuncinya), <strong>Perhitungan</strong> rumus siswa. Tabel bisa digeser ke samping.</p>
                </div>
                <div id="editor-tabel" class="sm:col-span-2 {{ $modeTabelAwal ? '' : 'hidden' }}">
                    <div class="overflow-x-auto border border-[#CBD8C4] bg-white">
                        <table class="border-collapse text-sm" aria-label="Editor tabel soal">
                            <thead><tr id="kepala-tabel" class="bg-[#17663B]"></tr></thead>
                            <tbody id="badan-tabel"></tbody>
                        </table>
                    </div>
                    <div class="mt-2 flex flex-wrap gap-2">
                        <button type="button" id="tambah-kolom" class="min-h-[48px] rounded-md border-2 border-[#17663B] px-4 font-bold text-[#17663B] bg-white">+ Tambah Kolom</button>
                        <button type="button" id="tambah-baris-tabel" class="min-h-[48px] rounded-md border-2 border-[#17663B] px-4 font-bold text-[#17663B] bg-white">+ Tambah Baris</button>
                    </div>
                    <p class="mt-2 text-xs text-[#52665A]">Rumus contoh kolom Perhitungan ditulis untuk baris pertama, mis. =SUM(B2:D2). Tekan Uji Soal untuk memeriksa.</p>
                </div>
                <div id="bidang-lama" class="sm:col-span-2 grid gap-3 sm:grid-cols-2 {{ $modeTabelAwal ? 'hidden' : '' }}">
                <label class="block"><span class="text-xs font-bold uppercase tracking-wide text-[#A84B0B]">Judul Kolom A</span>
                    <select name="header_a" class="mt-1 w-full min-h-[48px] rounded-md border border-[#CBD8C4] px-3">
                        @foreach(array_unique(array_merge(['Keterangan','Hari','Barang','Nama Siswa','Mata Pelajaran','Bulan','Kelas'], [$e->header_a ?? 'Keterangan'])) as $ha)
                        <option value="{{ $ha }}" @selected(old('header_a', $e->header_a ?? 'Keterangan') === $ha)>{{ $ha }}</option>
                        @endforeach
                    </select></label>
                <label class="block"><span class="text-xs font-bold uppercase tracking-wide text-[#A84B0B]">Judul Kolom B</span>
                    <select name="header_b" class="mt-1 w-full min-h-[48px] rounded-md border border-[#CBD8C4] px-3">
                        @foreach(array_unique(array_merge(['Nilai','Harga (Rp)','Jumlah','Penjualan (Rp)','Skor','Banyaknya'], [$e->header_b ?? 'Nilai'])) as $hb)
                        <option value="{{ $hb }}" @selected(old('header_b', $e->header_b ?? 'Nilai') === $hb)>{{ $hb }}</option>
                        @endforeach
                    </select></label>
                <div class="sm:col-span-2">
                    <span class="text-xs font-bold uppercase tracking-wide text-[#A84B0B]">Data Tabel</span>
                    <p class="text-xs text-[#52665A] mt-1">Isi keterangan dan nilainya per baris. Baris kosong diabaikan.</p>
                    <div id="baris-data" class="mt-2 grid gap-2">
                        @php
                            $oldKet = old('data_keterangan', $dataEdit ? array_column($dataEdit, 0) : ['','','']);
                            $oldNil = old('data_nilai', $dataEdit ? array_column($dataEdit, 1) : ['','','']);
                        @endphp
                        @foreach($oldKet as $i => $ket)
                        <div class="baris-data-item grid grid-cols-[1fr_1fr_auto] gap-2">
                            <input name="data_keterangan[]" value="{{ $ket }}" maxlength="80" class="min-h-[48px] rounded-md border border-[#CBD8C4] px-3" placeholder="Keterangan, mis. Senin" aria-label="Keterangan baris {{ $i + 1 }}">
                            <input name="data_nilai[]" value="{{ $oldNil[$i] ?? '' }}" maxlength="40" class="min-h-[48px] rounded-md border border-[#CBD8C4] px-3" placeholder="Nilai, mis. 50000" aria-label="Nilai baris {{ $i + 1 }}">
                            <button type="button" class="hapus-baris min-h-[48px] rounded-md border-2 border-red-700 px-3 font-bold text-red-700 bg-white">Hapus</button>
                        </div>
                        @endforeach
                    </div>
                    <button type="button" id="tambah-baris" class="mt-2 min-h-[48px] rounded-md border-2 border-[#17663B] px-4 font-bold text-[#17663B] bg-white">+ Tambah Baris Data</button>
                </div>
                <label class="block"><span class="text-xs font-bold uppercase tracking-wide text-[#A84B0B]">Label Sel Target</span>
                    <select name="label_target" class="mt-1 w-full min-h-[48px] rounded-md border border-[#CBD8C4] px-3">
                        @foreach(array_unique(array_merge(['Total','Rata-rata','Nilai Tertinggi','Nilai Terendah','Jumlah Data','Hasil','Keterangan'], [$e->label_target ?? 'Total'])) as $lt)
                        <option value="{{ $lt }}" @selected(old('label_target', $e->label_target ?? 'Total') === $lt)>{{ $lt }}</option>
                        @endforeach
                    </select></label>
                <label class="block"><span class="text-xs font-bold uppercase tracking-wide text-[#A84B0B]">Jenis Jawaban</span>
                    <select name="jenis_jawaban" class="mt-1 w-full min-h-[48px] rounded-md border border-[#CBD8C4] px-3">
                        <option value="angka" @selected(old('jenis_jawaban', ($e && !is_numeric($e->hasil)) ? 'teks' : 'angka') === 'angka')>Angka</option>
                        <option value="teks" @selected(old('jenis_jawaban', ($e && !is_numeric($e->hasil)) ? 'teks' : 'angka') === 'teks')>Teks (mis. Lulus / Remedial)</option>
                    </select></label>
                <label class="block"><span class="text-xs font-bold uppercase tracking-wide text-[#A84B0B]">Jawaban Benar</span>
                    <input name="hasil" value="{{ old('hasil', $e->hasil ?? '') }}" required maxlength="120" class="mt-1 w-full min-h-[48px] rounded-md border border-[#CBD8C4] px-3" placeholder="185000"></label>
                <label class="block"><span class="text-xs font-bold uppercase tracking-wide text-[#A84B0B]">Fungsi Wajib</span>
                    <select name="fungsi" class="mt-1 w-full min-h-[48px] rounded-md border border-[#CBD8C4] px-3">
                        <option value="">Tanpa fungsi wajib (alamat sel)</option>
                        @foreach(['SUM','AVERAGE','MAX','MIN','COUNT','COUNTIF','IF'] as $f)
                        <option value="{{ $f }}" @selected(old('fungsi', $e->fungsi ?? '') === $f)>{{ $f }}</option>
                        @endforeach
                    </select></label>
                <label class="block"><span class="text-xs font-bold uppercase tracking-wide text-[#A84B0B]">Rumus Contoh untuk Uji</span>
                    <input name="rumus_uji" value="{{ old('rumus_uji') }}" maxlength="200" class="mt-1 w-full min-h-[48px] rounded-md border border-[#CBD8C4] px-3 font-mono" placeholder="=SUM(B2:B4)"></label>
                </div>
                <label class="block sm:col-span-2"><span class="text-xs font-bold uppercase tracking-wide text-[#A84B0B]">Petunjuk (opsional, satu baris satu petunjuk)</span>
                    <textarea name="petunjuk" rows="2" class="mt-1 w-full rounded-md border border-[#CBD8C4] px-3 py-2">{{ old('petunjuk', $petunjukEdit) }}</textarea></label>
                <label class="block sm:col-span-2"><span class="text-xs font-bold uppercase tracking-wide text-[#A84B0B]">Pembahasan (opsional, tampil setelah siswa benar)</span>
                    <textarea name="pembahasan" rows="2" class="mt-1 w-full rounded-md border border-[#CBD8C4] px-3 py-2">{{ old('pembahasan', $e->pembahasan ?? '') }}</textarea></label>
                <div class="sm:col-span-2 flex flex-wrap gap-3">
                    <button name="aksi" value="uji" class="min-h-[52px] rounded-md border-2 border-[#17663B] px-5 font-bold text-[#17663B] bg-white">Uji Soal</button>
                    <button name="aksi" value="draft" class="min-h-[52px] rounded-md border-2 border-[#A84B0B] px-5 font-bold text-[#A84B0B] bg-white">Simpan Draft</button>
                    <button name="aksi" value="terbit" class="min-h-[52px] rounded-md px-5 font-bold text-white bg-[#17663B]">{{ $e ? 'Simpan & Terbitkan' : 'Terbitkan Soal' }}</button>
                    @if($e)
                    <a href="{{ url('/app/latihan-sheet-guru') }}" class="inline-flex items-center min-h-[52px] rounded-md border-2 border-[#CBD8C4] px-5 font-bold text-[#52665A] bg-white">Batal Edit</a>
                    @endif
                </div>
            </form>
            </div>
        </details>

        {{-- Progres siswa per kelas --}}
        <section class="mt-8" aria-labelledby="progres-siswa">
            <h2 id="progres-siswa" class="sp-serif text-lg font-semibold text-[#17663B]">Progres Siswa</h2>
            <p class="text-sm text-[#52665A] mt-1">Ketuk kelas untuk melihat progresnya. Tanda ✓ berarti soal selesai dijawab benar. Progres latihan bukan nilai rapor.</p>
            <div class="mt-3 grid gap-3">
            @foreach($kelasGuru as $k)
            @php
                $soalsKelas = $soalsPerKelas[$k->id] ?? collect($soalsBawaan);
                $siswasKelas = $siswasPerKelas[$k->id] ?? [];
            @endphp
            <details class="border border-[#DDE4D6] bg-white rounded-md overflow-hidden">
                <summary class="cursor-pointer px-4 py-3 min-h-[52px] list-none">
                    <span class="flex flex-wrap items-center justify-between gap-2">
                        <span class="font-bold text-[#17663B]">Progres Siswa {{ $k->nama_kelas }}</span>
                        <span class="text-xs text-[#52665A]">{{ count($siswasKelas) }} siswa · {{ count($paketAktif[$k->id] ?? []) }} paket aktif ▾</span>
                    </span>
                </summary>
                <div class="border-t border-[#DDE4D6] overflow-x-auto">
                    <table class="w-full border-collapse text-sm">
                        <thead>
                            <tr class="bg-[#17663B] text-white">
                                <th class="border border-[#CBD8C4] px-3 py-2 text-left">Nama Siswa</th>
                                <th class="border border-[#CBD8C4] px-3 py-2 text-center">Selesai</th>
                                @foreach($soalsKelas as $i => $soal)
                                <th class="border border-[#CBD8C4] px-2 py-2 text-center" title="{{ $soal['judul'] }}">{{ $i + 1 }}</th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($siswasKelas as $siswa)
                            @php $selesaiSiswa = collect($progres[$siswa->id] ?? [])->where('selesai', true)->count(); @endphp
                            <tr>
                                <td class="border border-[#DDE4D6] px-3 py-2 font-semibold text-[#17663B]">{{ $siswa->user->name ?? '-' }}</td>
                                <td class="border border-[#DDE4D6] px-3 py-2 text-center font-bold">{{ $selesaiSiswa }}/{{ $soalsKelas->count() }}</td>
                                @foreach($soalsKelas as $soal)
                                <td class="border border-[#DDE4D6] px-2 py-2 text-center">
                                    @if(!empty($progres[$siswa->id][$soal['kode']]) && $progres[$siswa->id][$soal['kode']]->selesai)
                                    <span class="font-bold text-emerald-700" aria-label="Selesai">✓</span>
                                    @else
                                    <span class="text-[#b6ad99]" aria-label="Belum selesai">·</span>
                                    @endif
                                </td>
                                @endforeach
                            </tr>
                            @empty
                            <tr><td colspan="{{ $soalsKelas->count() + 2 }}" class="px-3 py-4 text-[#52665A]">Belum ada siswa di kelas ini.</td></tr>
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
    div.innerHTML='<input name="data_keterangan[]" maxlength="80" class="min-h-[48px] rounded-md border border-[#CBD8C4] px-3" placeholder="Keterangan"><input name="data_nilai[]" maxlength="40" class="min-h-[48px] rounded-md border border-[#CBD8C4] px-3" placeholder="Nilai"><button type="button" class="hapus-baris min-h-[48px] rounded-md border-2 border-red-700 px-3 font-bold text-red-700 bg-white">Hapus</button>';
    wadah.appendChild(div); ikat(div.querySelector('.hapus-baris'));
  });
})();
</script>

<script>
(function(){
  var mode=document.getElementById('mode-tabel'); if(!mode) return;
  var editor=document.getElementById('editor-tabel');
  var lama=document.getElementById('bidang-lama');
  var kepala=document.getElementById('kepala-tabel');
  var badan=document.getElementById('badan-tabel');
  var kolom=@json($kolomAwal);
  var baris=@json($barisAwal);
  var fungsiPilihan=['','SUM','AVERAGE','MAX','MIN','COUNT','COUNTIF','IF'];
  function huruf(i){return String.fromCharCode(65+i);}
  function esc(v){return String(v===null||v===undefined?'':v).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/"/g,'&quot;');}
  function baca(){
    kolom=Array.prototype.map.call(kepala.children,function(th,i){
      return {judul:th.querySelector('.k-judul').value,
        jenis:th.querySelector('.k-jenis').value,
        fungsi:th.querySelector('.k-fungsi').value,
        rumus:th.querySelector('.k-rumus').value};
    });
    baris=Array.prototype.map.call(badan.children,function(tr){
      return Array.prototype.map.call(tr.querySelectorAll('.sel-data'),function(inp){return inp.value;});
    });
  }
  function render(){
    kepala.innerHTML='<th class="border border-[#CBD8C4] px-2 py-2 w-10"></th>'+kolom.map(function(k,i){
      var opsi=fungsiPilihan.map(function(f){
        return '<option value="'+f+'"'+(k.fungsi===f?' selected':'')+'>'+(f||'Tanpa fungsi wajib')+'</option>';
      }).join('');
      return '<th class="border border-[#CBD8C4] p-2 align-top min-w-[150px] text-left">'
        +'<span class="block text-[11px] font-bold uppercase tracking-wide text-blue-200">Kolom '+huruf(i)+'</span>'
        +'<input name="kolom_judul[]" value="'+esc(k.judul)+'" maxlength="80" aria-label="Judul kolom '+huruf(i)+'" class="k-judul mt-1 min-h-[44px] w-full rounded-sm border border-[#CBD8C4] bg-white px-2 font-bold text-[#17663B]">'
        +'<select name="kolom_jenis[]" aria-label="Jenis kolom '+huruf(i)+'" class="k-jenis mt-2 min-h-[48px] w-full rounded-sm border-2 border-[#E8C547] bg-white px-2 font-bold text-[#17663B]">'
        +'<option value="data"'+((k.jenis||(k.target?'hitung':'data'))==='data'?' selected':'')+'>Data (terisi guru)</option>'
        +'<option value="isian"'+(k.jenis==='isian'?' selected':'')+'>Isian Siswa</option>'
        +'<option value="hitung"'+((k.jenis||(k.target?'hitung':'data'))==='hitung'?' selected':'')+'>Perhitungan (rumus)</option></select>'
        +'<select name="kolom_fungsi[]" aria-label="Fungsi wajib kolom '+huruf(i)+'" class="k-fungsi mt-1 min-h-[44px] w-full rounded-sm border border-[#CBD8C4] bg-white px-2 text-[#17663B] '+((k.jenis||(k.target?'hitung':'data'))==='hitung'?'':'hidden')+'">'+opsi+'</select>'
        +'<input name="kolom_rumus[]" value="'+esc(k.rumus)+'" maxlength="200" placeholder="Rumus contoh, mis. =SUM(B2:D2)" aria-label="Rumus contoh kolom '+huruf(i)+'" class="k-rumus mt-1 min-h-[44px] w-full rounded-sm border border-[#CBD8C4] bg-white px-2 font-mono text-[#17663B] '+((k.jenis||(k.target?'hitung':'data'))==='hitung'?'':'hidden')+'">'
        +'<button type="button" class="hapus-kolom mt-2 min-h-[40px] rounded-sm border border-white px-3 text-sm font-bold text-white" data-i="'+i+'">Hapus Kolom</button>'
        +'</th>';
    }).join('')+'<th class="border border-[#CBD8C4] px-2 py-2"></th>';
    badan.innerHTML=baris.map(function(r,bi){
      return '<tr><td class="border border-[#DDE4D6] bg-[#FFFBE8] px-2 py-1 text-center text-xs font-bold text-[#52665A]">'+(bi+2)+'</td>'
        +kolom.map(function(k,ki){
          var jenis=k.jenis||(k.target?'hitung':'data');
          if(jenis==='hitung') return '<td class="border-2 border-[#E8C547] bg-[#FFF8D6] px-2 py-2 text-center text-xs font-bold text-[#A84B0B]">rumus siswa'
            +'<input type="hidden" class="sel-data" name="sel_data['+bi+']['+ki+']" value=""></td>';
          return '<td class="border border-[#DDE4D6] p-1 '+(jenis==='isian'?'bg-blue-50':'')+'"><input name="sel_data['+bi+']['+ki+']" value="'+esc(r[ki])+'" maxlength="80" placeholder="'+(jenis==='isian'?'Kunci isian':'Data')+'" aria-label="'+(jenis==='isian'?'Kunci isian':'Data')+' baris '+(bi+2)+' kolom '+huruf(ki)+'" class="sel-data min-h-[48px] w-full min-w-[90px] rounded-sm border border-[#CBD8C4] px-2"></td>';
        }).join('')
        +'<td class="border border-[#DDE4D6] p-1"><button type="button" class="hapus-baris-tabel min-h-[40px] rounded-sm border-2 border-red-700 px-3 text-sm font-bold text-red-700 bg-white" data-i="'+bi+'">Hapus</button></td></tr>';
    }).join('');
    kepala.querySelectorAll('.k-jenis').forEach(function(sel){
      sel.addEventListener('change',function(){ baca(); render(); });
    });
    kepala.querySelectorAll('.hapus-kolom').forEach(function(btn){
      btn.addEventListener('click',function(){
        if(kolom.length<=2) return; baca();
        var i=+btn.dataset.i; kolom.splice(i,1);
        baris=baris.map(function(r){ r.splice(i,1); return r; }); render();
      });
    });
    badan.querySelectorAll('.hapus-baris-tabel').forEach(function(btn){
      btn.addEventListener('click',function(){
        if(baris.length<=1) return; baca(); baris.splice(+btn.dataset.i,1); render();
      });
    });
  }
  function terapkanMode(){
    editor.classList.toggle('hidden',!mode.checked);
    lama.classList.toggle('hidden',mode.checked);
    lama.querySelectorAll('input,select,textarea').forEach(function(el){ el.disabled=mode.checked; });
  }
  mode.addEventListener('change',terapkanMode);
  document.getElementById('tambah-kolom').addEventListener('click',function(){
    if(kolom.length>=8) return; baca();
    kolom.push({judul:'Kolom Baru',jenis:'data',fungsi:'',rumus:''});
    baris=baris.map(function(r){ r.push(''); return r; }); render();
  });
  document.getElementById('tambah-baris-tabel').addEventListener('click',function(){
    if(baris.length>=15) return; baca();
    baris.push(kolom.map(function(){return '';})); render();
  });
  render(); terapkanMode();
})();
</script>

@endsection
