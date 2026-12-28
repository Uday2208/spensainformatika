@extends('layouts.app')
@section('title', 'Daftar Nilai')
@section('page_title', 'Daftar Nilai')
@section('content')

@if(session('success'))
<div class="mb-4 flex items-center gap-3 bg-emerald-50 border border-emerald-200 text-emerald-800 p-4 rounded-2xl shadow-sm">
    <p class="font-semibold text-sm">{{ session('success') }}</p>
</div>
@endif
@if($errors->any())
<div class="mb-4 bg-red-100 text-red-800 p-3 rounded text-sm border border-red-200">
    <ul class="list-disc ml-5">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
</div>
@endif

@if(session('peringatan_hapus_tp'))
@php $pt = session('peringatan_hapus_tp'); @endphp
<div class="mb-4 bg-amber-50 border border-amber-300 text-amber-900 p-4 rounded-2xl shadow-sm">
    <p class="font-black text-sm">Peringatan hapus TP — belum ada yang dihapus.</p>
    <p class="text-xs leading-relaxed mt-1">Menghapus TP &ldquo;{{ $pt['nama'] }}&rdquo; akan ikut menghapus {{ $pt['jumlah_nilai'] }} nilai formatif milik {{ $pt['jumlah_siswa'] }} siswa di {{ $pt['jumlah_kelas'] }} kelas (TP berlaku untuk semua kelas pada periode ini). Tindakan ini tidak dapat dibatalkan.</p>
    <form method="POST" action="{{ route('guru.daftar-nilai.tp.destroy', $pt['tp_id']) }}" class="mt-3">
        @csrf @method('DELETE')
        <input type="hidden" name="kelas_id" value="{{ $pt['kelas_id'] }}">
        <input type="hidden" name="konfirmasi_hapus_tp" value="1">
        <button type="submit" class="bg-red-600 hover:bg-red-700 text-white font-bold px-4 py-2.5 rounded-xl text-sm min-h-[44px]">Ya, Hapus TP dan {{ $pt['jumlah_nilai'] }} Nilai Tersebut</button>
    </form>
</div>
@endif
@if(session('peringatan_timpa_nilai'))
@php $pn = session('peringatan_timpa_nilai'); @endphp
<div class="mb-4 bg-amber-50 border border-amber-300 text-amber-900 p-4 rounded-2xl shadow-sm">
    <p class="font-black text-sm">Peringatan simpan nilai — belum ada nilai yang diubah.</p>
    <p class="text-xs leading-relaxed mt-1">
        @if($pn['historis'] ?? false)Anda mengedit periode bukan aktif ({{ $pn['periode_label'] }}). @endif
        {{ $pn['ubah'] ?? 0 }} nilai lama akan diubah, {{ $pn['hapus'] ?? 0 }} nilai akan dihapus (sel dikosongkan), dan {{ $pn['baru'] ?? 0 }} nilai baru akan ditambahkan.
        @if(($pn['milik_guru_lain'] ?? 0) > 0)<strong>{{ $pn['milik_guru_lain'] }} sel berada pada TP buatan guru lain</strong> dan akan ikut berubah. @endif
    </p>
    <form method="POST" action="{{ route('guru.daftar-nilai.store') }}" class="mt-3">
        @csrf
        <input type="hidden" name="konfirmasi_timpa_nilai" value="1">
        <button type="submit" class="bg-amber-600 hover:bg-amber-700 text-white font-bold px-4 py-2.5 rounded-xl text-sm min-h-[44px]">Ya, Simpan Perubahan Tersebut</button>
    </form>
    <p class="text-[12px] mt-2">Bila tidak jadi, abaikan peringatan ini dan periksa kembali tabel nilai di bawah.</p>
</div>
@endif

<div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5 mb-5">
    <h2 class="font-bold text-slate-800 text-base">Daftar Nilai Informatika</h2>
    <p class="text-xs text-slate-500 mt-1 leading-relaxed">
        Formatif per TP dalam Lingkup Materi, Sumatif Lingkup Materi, dan
        Sumatif Akhir Semester. Nilai sumatif lingkup materi juga terisi
        otomatis saat ujian online lingkup itu difinalisasi.
    </p>
    <form method="GET" action="{{ route('guru.daftar-nilai') }}" class="grid grid-cols-1 sm:grid-cols-3 gap-3 mt-4">
        <div>
            <label class="block text-xs font-semibold text-slate-500 mb-1.5 tracking-wide" for="kelas_id">Kelas</label>
            <select name="kelas_id" id="kelas_id" class="w-full text-sm bg-slate-50 border border-slate-200 rounded-xl px-3 py-2.5 min-h-[44px]">
                @foreach($kelasGuru as $k)
                <option value="{{ $k->id }}" {{ (int) $kelasId === (int) $k->id ? 'selected' : '' }}>{{ $k->nama_kelas }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="block text-xs font-semibold text-slate-500 mb-1.5 tracking-wide" for="periode_id">Periode</label>
            <select name="periode_id" id="periode_id" class="w-full text-sm bg-slate-50 border border-slate-200 rounded-xl px-3 py-2.5 min-h-[44px]">
                @foreach($daftarPeriode as $p)
                <option value="{{ $p->id }}" {{ (int) $periodeId === (int) $p->id ? 'selected' : '' }}>{{ $p->label() }}{{ $p->is_aktif ? ' (aktif)' : '' }}</option>
                @endforeach
            </select>
        </div>
        <div class="flex items-end gap-2">
            <button type="submit" class="px-4 py-2.5 rounded-xl bg-[#17663B] text-white text-sm font-semibold min-h-[44px]">Tampilkan</button>
            @if(!$perluPembaruan && $kelasId)
            <a href="{{ route('guru.daftar-nilai.export', ['kelas_id' => $kelasId, 'periode_id' => $periodeId]) }}"
               class="px-4 py-2.5 rounded-xl border border-slate-300 text-slate-700 text-sm font-semibold min-h-[44px] inline-flex items-center">Unduh PDF</a>
            @endif
        </div>
    </form>
</div>

@if($perluPembaruan)
<div class="bg-amber-50 border border-amber-200 text-amber-800 p-4 rounded-2xl shadow-sm mb-5">
    <p class="font-semibold text-sm">Database belum diperbarui. Admin perlu menekan Jalankan Pembaruan Database di Pengaturan terlebih dahulu agar Daftar Nilai bisa dipakai.</p>
</div>
@elseif(!$kelasId)
<div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5">
    <p class="text-sm text-slate-600">Belum ada kelas ampuan untuk akun Anda.</p>
</div>
@else

{{-- Kelola TP per Lingkup Materi --}}
<div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5 mb-5">
    <h3 class="font-bold text-slate-800 text-sm mb-3">Lingkup Materi dan Tujuan Pembelajaran (TP) Periode Ini</h3>
    <form method="POST" action="{{ route('guru.daftar-nilai.lingkup.store') }}" class="flex flex-wrap gap-2 mb-2">
        @csrf
        <input type="hidden" name="periode_id" value="{{ $periodeId }}">
        <input type="hidden" name="kelas_id" value="{{ $kelasId }}">
        <input id="f-lingkup-baru" type="text" name="nama" required maxlength="255" placeholder="Nama lingkup materi baru"
               class="flex-1 min-w-[180px] text-sm bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 min-h-[44px]">
        <input type="number" name="urutan" min="1" max="99" placeholder="No" aria-label="Nomor urutan"
               class="w-20 text-sm bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 min-h-[44px]">
        <button type="submit" class="px-4 py-2 rounded-xl bg-[#17663B] text-white text-sm font-semibold min-h-[44px]">Tambah Lingkup Materi</button>
    </form>
    @foreach($babs as $bab)
    <div class="border-t border-slate-100 py-3">
        <div class="flex flex-wrap items-center gap-3">
            <p class="text-sm font-semibold text-slate-700">{{ $bab->nama }}</p>
            @if((int) ($bab->guru_id ?? 0) === (int) auth()->id())
            <details>
                <summary class="text-xs font-semibold text-[#17663B] cursor-pointer min-h-[44px] inline-flex items-center">Edit Lingkup</summary>
                <form method="POST" action="{{ route('guru.daftar-nilai.lingkup.update', $bab->id) }}" class="flex flex-wrap gap-2 mt-2">
                    @csrf @method('PUT')
                    <input type="hidden" name="kelas_id" value="{{ $kelasId }}">
                    <input type="text" name="nama" required maxlength="255" value="{{ $bab->nama }}"
                           class="flex-1 min-w-[180px] text-sm bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 min-h-[44px]">
                    <input type="number" name="urutan" min="1" max="99" value="{{ $bab->urutan ?: '' }}" placeholder="No" aria-label="Nomor urutan"
                           class="w-20 text-sm bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 min-h-[44px]">
                    <button type="submit" class="px-4 py-2 rounded-xl bg-[#17663B] text-white text-sm font-semibold min-h-[44px]">Simpan Lingkup</button>
                </form>
            </details>
            <form method="POST" action="{{ route('guru.daftar-nilai.lingkup.destroy', $bab->id) }}"
                  data-confirm="Hapus lingkup materi ini?">
                @csrf @method('DELETE')
                <input type="hidden" name="kelas_id" value="{{ $kelasId }}">
                <button type="submit" class="text-red-600 text-xs font-semibold min-h-[44px]">Hapus Lingkup</button>
            </form>
            @endif
        </div>
        <div class="flex flex-wrap gap-2 mt-2">
            @foreach(($tps[$bab->id] ?? collect()) as $tp)
            <span class="inline-flex items-center gap-2 bg-slate-50 border border-slate-200 rounded-xl px-3 py-1.5 text-xs">
                <strong>TP{{ $tp->urutan }}</strong> {{ $tp->nama }}
                @if((int) $tp->guru_id === (int) auth()->id())
                <details>
                    <summary class="text-[#17663B] font-semibold cursor-pointer">Edit</summary>
                    <form method="POST" action="{{ route('guru.daftar-nilai.tp.update', $tp->id) }}" class="flex flex-wrap gap-2 mt-2">
                        @csrf @method('PUT')
                        <input type="hidden" name="kelas_id" value="{{ $kelasId }}">
                        <input type="text" name="nama" required maxlength="255" value="{{ $tp->nama }}"
                               class="flex-1 min-w-[160px] text-sm bg-white border border-slate-200 rounded-xl px-3 py-2 min-h-[44px]">
                        <input type="number" name="urutan" min="1" max="99" value="{{ $tp->urutan }}"
                               class="w-20 text-sm bg-white border border-slate-200 rounded-xl px-3 py-2 min-h-[44px]">
                        <button type="submit" class="px-3 py-2 rounded-xl bg-[#17663B] text-white text-xs font-semibold min-h-[44px]">Simpan TP</button>
                    </form>
                </details>
                <form method="POST" action="{{ route('guru.daftar-nilai.tp.destroy', $tp->id) }}"
                      data-confirm="Hapus TP ini beserta nilai formatifnya?">
                    @csrf @method('DELETE')
                    <input type="hidden" name="kelas_id" value="{{ $kelasId }}">
                    <button type="submit" class="text-red-600 font-semibold" aria-label="Hapus TP{{ $tp->urutan }}">Hapus</button>
                </form>
                @endif
            </span>
            @endforeach
            @if(empty($tps[$bab->id]) || count($tps[$bab->id]) === 0)
            <span class="text-xs text-slate-400">Belum ada TP.</span>
            @endif
        </div>
        <form method="POST" action="{{ route('guru.daftar-nilai.tp.store') }}" class="flex flex-wrap gap-2 mt-2">
            @csrf
            <input type="hidden" name="bab_id" value="{{ $bab->id }}">
            <input type="hidden" name="periode_id" value="{{ $periodeId }}">
            <input type="hidden" name="kelas_id" value="{{ $kelasId }}">
            <input type="text" name="nama" required maxlength="255" placeholder="Nama TP baru" aria-label="Nama TP baru"
                   class="flex-1 min-w-[180px] text-sm bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 min-h-[44px]">
            <input type="number" name="urutan" min="1" max="99" placeholder="No" aria-label="Nomor urutan"
                   class="w-20 text-sm bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 min-h-[44px]">
            <button type="submit" class="px-4 py-2 rounded-xl bg-[#17663B] text-white text-sm font-semibold min-h-[44px]">Tambah TP</button>
        </form>
    </div>
    @endforeach
    @if($babs->isEmpty())
    <p class="text-sm text-slate-500">Belum ada Lingkup Materi pada periode ini. Tambahkan lingkup materi baru di atas, lalu tambahkan TP-nya.</p>
    <a href="#f-lingkup-baru" class="inline-flex items-center justify-center min-h-[44px] px-4 py-2 mt-4 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold not-italic transition-colors">Tambah Lingkup Materi</a>
    @endif
</div>

{{-- Tabel nilai --}}
<div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5">
    <h3 class="font-bold text-slate-800 text-sm mb-1">Nilai Kelas {{ $kelas->nama_kelas }}</h3>
    <p class="text-xs text-slate-500 mb-3">Isi 0–100, kosongkan untuk menghapus nilai. Lalu tekan Simpan Nilai.</p>
    <form method="POST" action="{{ route('guru.daftar-nilai.store') }}">
        @csrf
        <input type="hidden" name="kelas_id" value="{{ $kelasId }}">
        <input type="hidden" name="periode_id" value="{{ $periodeId }}">
        <div class="overflow-x-auto">
        <table class="sp-nilai-ringkas text-xs border-collapse min-w-full">
            <thead>
                <tr class="bg-[#17663B] text-white">
                    <th scope="col" rowspan="3" class="border border-slate-300 px-2 py-2 sticky left-0 bg-[#17663B]">No</th>
                    <th scope="col" rowspan="3" class="border border-slate-300 px-2 py-2 text-left sticky left-10 bg-[#17663B] min-w-[160px]">Nama Siswa</th>
                    @php $totalTp = $babs->sum(fn ($b) => max(1, count($tps[$b->id] ?? []))); @endphp
                    @if($babs->isNotEmpty())
                    <th scope="col" colspan="{{ $totalTp }}" class="border border-slate-300 px-2 py-2">FORMATIF</th>
                    <th scope="col" colspan="{{ $babs->count() }}" class="border border-slate-300 px-2 py-2">SUMATIF LINGKUP MATERI</th>
                    @endif
                    <th scope="col" rowspan="3" class="border border-slate-300 px-2 py-2">SUMATIF AKHIR SEMESTER</th>
                </tr>
                <tr class="bg-[#17663B] text-white">
                    @foreach($babs as $bab)
                    <th scope="col" colspan="{{ max(1, count($tps[$bab->id] ?? [])) }}" class="border border-slate-300 px-2 py-2">{{ $bab->nama }}</th>
                    @endforeach
                    @foreach($babs as $bab)
                    <th scope="col" rowspan="2" class="border border-slate-300 px-2 py-2">{{ $bab->nama }}</th>
                    @endforeach
                </tr>
                <tr class="bg-[#17663B] text-white">
                    @foreach($babs as $bab)
                        @forelse(($tps[$bab->id] ?? collect()) as $tp)
                        <th scope="col" class="border border-slate-300 px-2 py-2" title="{{ $tp->nama }}">TP{{ $tp->urutan }}</th>
                        @empty
                        <th scope="col" class="border border-slate-300 px-2 py-2">-</th>
                        @endforelse
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @foreach($siswas as $i => $siswa)
                <tr class="hover:bg-slate-50">
                    <td class="border border-slate-200 px-2 py-1 text-center sticky left-0 bg-white">{{ $i + 1 }}</td>
                    <td data-label="Nama Siswa" class="sp-nilai-nama border border-slate-200 px-2 py-1 sticky left-10 bg-white">{{ $siswa->user->name ?? '-' }}</td>
                    @foreach($babs as $bab)
                        @forelse(($tps[$bab->id] ?? collect()) as $tp)
                        <td data-label="TP{{ $tp->urutan }}" class="border border-slate-200 p-0.5">
                            <input type="number" step="0.01" min="0" max="100"
                                   name="formatif[{{ $siswa->id }}][{{ $tp->id }}]"
                                   value="{{ $formatif[$siswa->id][$tp->id] ?? '' }}"
                                   class="w-16 text-center text-xs bg-transparent rounded px-1 py-2 min-h-[44px]"
                                   aria-label="Formatif TP{{ $tp->urutan }} {{ $siswa->user->name ?? '' }}">
                        </td>
                        @empty
                        <td class="border border-slate-200 px-2 py-1 text-center text-slate-300">-</td>
                        @endforelse
                    @endforeach
                    @foreach($babs as $bab)
                    <td data-label="{{ $bab->nama }}" class="border border-slate-200 p-0.5">
                        <input type="number" step="0.01" min="0" max="100"
                               name="sumatif[{{ $siswa->id }}][{{ $bab->id }}]"
                               value="{{ $sumatif[$siswa->id][$bab->id] ?? '' }}"
                               class="w-16 text-center text-xs bg-amber-50 rounded px-1 py-2 min-h-[44px]"
                               aria-label="Sumatif {{ $bab->nama }} {{ $siswa->user->name ?? '' }}">
                    </td>
                    @endforeach
                    <td data-label="Akhir Semester" class="border border-slate-200 p-0.5">
                        <input type="number" step="0.01" min="0" max="100"
                               name="sas[{{ $siswa->id }}]"
                               value="{{ $sas[$siswa->id] ?? '' }}"
                               class="w-16 text-center text-xs bg-emerald-50 font-semibold rounded px-1 py-2 min-h-[44px]"
                               aria-label="Sumatif akhir semester {{ $siswa->user->name ?? '' }}">
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
        </div>
        <button type="submit" class="mt-4 px-5 py-2.5 rounded-xl bg-[#17663B] text-white text-sm font-semibold min-h-[44px]">Simpan Nilai</button>
    </form>
</div>
@endif
@endsection
