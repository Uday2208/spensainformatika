@extends('layouts.app')
@section('title', 'Wali Kelas')
@section('page_title', 'Wali Kelas ' . ($wali->kelas->nama_kelas ?? ''))
@section('content')
{{-- Kehadiran Kelas Saya: satu tugas utama (presensi hari ini) di depan,
     rekap dilipat di bawah agar halaman pendek dan cepat dipakai di HP. --}}

@if(session('success'))
<div class="bg-green-50 border border-green-200 text-green-800 rounded p-3 mb-3 text-sm font-semibold">{{ session('success') }}</div>
@endif
@if($errors->any())
<div class="bg-red-50 border border-red-200 text-red-800 rounded p-3 mb-3 text-sm">{{ $errors->first() }}</div>
@endif

<div class="bg-white rounded border border-slate-200 shadow-sm p-4 mb-3">
    <div class="flex flex-wrap items-end justify-between gap-2">
        <div>
            <h2 class="font-bold text-slate-800">Presensi Kelas {{ $wali->kelas->nama_kelas ?? '-' }}</h2>
            <p class="text-xs text-slate-500">{{ $tanggalLabel }} · {{ $siswas->count() }} siswa
                @if(count($statusTersimpan)) · <span class="text-green-700 font-semibold">sudah terisi, bisa diubah</span>@endif
            </p>
        </div>
        <form method="GET" action="{{ url('/app/wali-kelas') }}">
            <label class="text-xs font-semibold text-slate-600">Tanggal
                <input type="date" name="tanggal" value="{{ $tanggalPresensi }}" data-autosubmit class="block border border-slate-300 rounded px-2 min-h-[44px] text-sm">
            </label>
        </form>
    </div>

    <input type="search" id="wkCari" placeholder="Cari nama siswa…" autocomplete="off"
        class="w-full border border-slate-300 rounded px-3 min-h-[44px] text-sm mt-3">

    <form method="POST" action="{{ route('guru.wali-kelas.presensi') }}" id="wkForm">
        @csrf
        <input type="hidden" name="tanggal" value="{{ $tanggalPresensi }}">
        <table class="w-full text-left border-collapse table-fixed presensi-rapi mt-3">
            <thead>
                <tr class="text-white">
                    <th scope="col" class="w-11 text-center px-1 py-2.5 text-xs font-bold uppercase tracking-wide">No</th>
                    <th scope="col" class="px-2 py-2.5 text-xs font-bold uppercase tracking-wide">Nama</th>
                    <th scope="col" class="px-2 py-2.5 text-xs font-bold uppercase tracking-wide w-[7rem]">Status</th>
                </tr>
            </thead>
            <tbody id="wkDaftar" class="divide-y divide-slate-100">
            @foreach($siswas as $index => $siswa)
            @php $st = $statusTersimpan[$siswa->id] ?? 'hadir'; @endphp
            <tr class="wk-row" data-nama="{{ \Illuminate\Support\Str::lower($siswa->user->name ?? '') }}">
                <td class="text-center text-slate-500 text-[13px] px-1 py-2">{{ $index + 1 }}</td>
                <td class="wk-nama px-2 py-2">{{ $siswa->user->name ?? '-' }}</td>
                <td class="px-2 py-2">
                    <select name="absensi[{{ $siswa->id }}]" aria-label="Status presensi {{ $siswa->user->name ?? 'siswa' }}"
                        class="wk-select w-full text-sm font-semibold bg-white border-2 border-slate-200 rounded-lg px-2 py-2 min-h-[44px] cursor-pointer">
                        @foreach(['hadir' => 'Hadir', 'sakit' => 'Sakit', 'izin' => 'Ijin', 'alpha' => 'Alpa', 'dispen' => 'Dispen'] as $nilai => $label)
                        <option value="{{ $nilai }}" {{ $st === $nilai ? 'selected' : '' }}>{{ $label }}</option>
                        @endforeach
                    </select>
                </td>
            </tr>
            @endforeach
            </tbody>
        </table>
        <p id="wkKosong" class="hidden text-sm text-slate-500 py-4 text-center">Nama tidak ditemukan.</p>
        <div class="wk-bar">
            <span id="wkRingkasan" class="text-xs font-semibold text-slate-600 flex-1"></span>
            <button type="button" data-aksi="semuaHadirWali" class="btn-compact bg-emerald-100 hover:bg-emerald-200 text-emerald-800 font-bold min-h-[44px] px-3">Semua Hadir</button>
            <button type="submit" class="btn-compact bg-blue-600 hover:bg-blue-700 text-white font-bold min-h-[44px] px-5">Simpan</button>
        </div>
    </form>
    @if(count($statusTersimpan))
    <form method="POST" action="{{ route('guru.wali-kelas.presensi.hapus') }}" class="mt-3"
          data-confirm="Hapus presensi wali tanggal {{ $tanggalLabel }}? Tanggal itu tidak lagi dihitung hari aktif.">
        @csrf
        @method('DELETE')
        <input type="hidden" name="tanggal" value="{{ $tanggalPresensi }}">
        <button type="submit" class="btn-compact bg-white border border-red-300 text-red-700 font-bold min-h-[44px] px-4 w-full">Hapus Presensi Tanggal Ini (salah tanggal)</button>
    </form>
    @endif
</div>

<details class="wk-lipat">
    <summary>Kehadiran per Hari — {{ $bulanLabel }}</summary>
    <div class="wk-isi">
        <div class="flex flex-wrap items-center gap-2 mb-3">
            <a href="{{ url('/app/wali-kelas') }}?bulan={{ $bulanPrev }}" class="btn-compact bg-white border border-slate-200 min-h-[44px] px-3 inline-flex items-center">← Bulan lalu</a>
            <a href="{{ url('/app/wali-kelas') }}?bulan={{ $bulanNext }}" class="btn-compact bg-white border border-slate-200 min-h-[44px] px-3 inline-flex items-center">Bulan depan →</a>
            <a href="{{ url('/app/wali-kelas/export') }}?cetak=1" target="_blank" rel="noopener noreferrer" class="btn-compact bg-slate-800 hover:bg-slate-900 text-white min-h-[44px] px-3 inline-flex items-center ml-auto">Cetak Resmi</a>
            <a href="{{ url('/app/wali-kelas/export') }}" class="btn-compact bg-blue-600 hover:bg-blue-700 text-white min-h-[44px] px-3 inline-flex items-center">Unduh PDF</a>
        </div>
        <div class="overflow-x-auto"><table class="w-full text-left border-collapse table-compact">
            <thead><tr><th scope="col">Hari, Tanggal</th><th scope="col" class="text-center">H</th><th scope="col" class="text-center">S</th><th scope="col" class="text-center">I</th><th scope="col" class="text-center">D</th><th scope="col" class="text-center">A</th><th scope="col">Tidak Hadir</th></tr></thead>
            <tbody>
            @forelse($perHari as $hari)
            <tr class="{{ $hari['hari_ini'] ? 'bg-amber-50 font-semibold' : 'hover:bg-slate-50' }}">
                <td>{{ $hari['label'] }}</td>
                <td class="text-center">{{ $hari['hitung']['hadir'] }}</td><td class="text-center">{{ $hari['hitung']['sakit'] }}</td>
                <td class="text-center">{{ $hari['hitung']['izin'] }}</td><td class="text-center">{{ $hari['hitung']['dispen'] }}</td>
                <td class="text-center">{{ $hari['hitung']['alpha'] }}</td>
                <td class="text-xs">{{ collect($hari['tidak_hadir'])->map(fn($t) => $t['nama'] . ' (' . ucfirst($t['status']) . ')')->join(', ') ?: '—' }}</td>
            </tr>
            @empty
            <tr><td colspan="7" class="text-center text-slate-500 py-6">Belum ada hari aktif belajar pada bulan ini.<br><a href="#wkForm" class="inline-flex items-center justify-center min-h-[44px] px-4 py-2 mt-4 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold not-italic transition-colors">Ke Form Presensi</a></td></tr>
            @endforelse
            </tbody></table></div>
    </div>
</details>

<details class="wk-lipat">
    <summary>Total per Siswa (periode aktif)</summary>
    <div class="wk-isi">
        <div class="overflow-x-auto"><table class="w-full text-left border-collapse table-compact">
            <thead><tr><th scope="col">Nama Siswa</th><th scope="col" class="text-center">H</th><th scope="col" class="text-center">S</th><th scope="col" class="text-center">I</th><th scope="col" class="text-center">D</th><th scope="col" class="text-center">A</th><th scope="col" class="text-center">Detail</th></tr></thead>
            <tbody>
            @foreach($siswas as $siswa)
            <tr class="hover:bg-slate-50">
                <td class="font-semibold">{{ $siswa->user->name ?? '-' }}</td>
                <td class="text-center">{{ $siswa->hadir_count }}</td><td class="text-center">{{ $siswa->sakit_count }}</td>
                <td class="text-center">{{ $siswa->izin_count }}</td><td class="text-center">{{ $siswa->dispen_count }}</td>
                <td class="text-center">{{ $siswa->alpha_count }}</td>
                <td class="text-center"><button type="button" data-aksi="bukaDetailPresensi" data-aksi-arg="{{ $siswa->id }}" class="btn-compact bg-blue-50 text-blue-700 min-h-[44px] px-3">Detail</button></td>
            </tr>
            @endforeach
            </tbody></table></div>
    </div>
</details>

<div id="popupDetailPresensi" role="dialog" aria-modal="true" aria-label="Detail presensi" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/50 p-4" data-aksi="tutupDetailPresensi" data-aksi-latar>
    <div class="bg-white rounded-xl max-w-md w-full p-5 max-h-[85vh] overflow-y-auto">
        <div class="flex items-start justify-between gap-3">
            <h3 id="popupNamaSiswa" class="font-bold text-slate-900 text-base"></h3>
            <button type="button" data-aksi="tutupDetailPresensi" class="text-slate-400 hover:text-slate-700 text-xl leading-none px-2" aria-label="Tutup">&times;</button>
        </div>
        <div id="popupIsiPresensi" class="mt-3 text-sm text-slate-700 space-y-3"></div>
        <button type="button" data-aksi="tutupDetailPresensi" class="btn-compact bg-blue-600 hover:bg-blue-700 text-white px-4 mt-4 w-full min-h-[44px]">Tutup</button>
    </div>
</div>
<script type="application/json" id="detail-presensi-config">@json($detailPresensi ?? [])</script>
@endsection
