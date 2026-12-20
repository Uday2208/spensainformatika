@extends('layouts.app')
@section('title', 'Laporan Presensi Wali Kelas')
@section('page_title', 'Laporan Presensi Wali Kelas')
@section('content')

@include('partials.kop-cetak', [
    'judulLaporan' => 'Rekap Presensi Siswa',
    'barisKop' => ['Kelas: ' . ($wali->kelas->nama_kelas ?? '-'), 'Wali Kelas: ' . auth()->user()->name],
    'periodeLabel' => $periodeLabel ?? null,
])

<div class="space-y-4 mb-6 no-print">
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-4">
        <div class="lg:col-span-5 bg-white rounded-xl border border-slate-200 shadow-sm p-4">
            <h3 class="font-bold text-slate-800 text-xs uppercase tracking-wider mb-2">Filter Periode</h3>
            <form action="{{ url('/app/wali-kelas/laporan') }}" method="GET">
                @if($nama_siswa) <input type="hidden" name="nama_siswa" value="{{ $nama_siswa }}"> @endif
                <select name="periode_id" class="input-compact bg-slate-50 w-full cursor-pointer font-semibold text-slate-700" data-autosubmit aria-label="Periode">
                    <option value="semua" {{ request('periode_id') === 'semua' ? 'selected' : '' }}>Semua Periode</option>
                    @foreach($daftar_periode ?? [] as $per)
                        <option value="{{ $per->id }}" {{ (string)($periode_id ?? '') === (string)$per->id ? 'selected' : '' }}>{{ $per->tahun_ajaran }} - Semester {{ ucfirst($per->semester) }}{{ $per->is_aktif ? ' (aktif)' : '' }}</option>
                    @endforeach
                </select>
                <button type="submit" class="btn-compact bg-blue-600 hover:bg-blue-700 text-white px-4 mt-2 min-h-[44px]">Tampilkan</button>
            </form>
        </div>
        <div class="lg:col-span-4 bg-white rounded-xl border border-slate-200 shadow-sm p-4">
            <h3 class="font-bold text-slate-800 text-xs uppercase tracking-wider mb-2">Pencarian Siswa</h3>
            <form action="{{ url('/app/wali-kelas/laporan') }}" method="GET" class="flex gap-2">
                <input type="hidden" name="periode_id" value="{{ $periode_id ?? 'semua' }}">
                <input type="text" name="nama_siswa" value="{{ $nama_siswa }}" placeholder="Ketik nama siswa..." class="input-compact bg-slate-50 flex-1" aria-label="Nama siswa">
                <button type="submit" class="btn-compact bg-blue-600 hover:bg-blue-700 text-white shadow-sm px-3 min-h-[44px]">Cari</button>
            </form>
        </div>
        <div class="lg:col-span-3 bg-white rounded-xl border border-slate-200 shadow-sm p-4">
            <h3 class="font-bold text-slate-800 text-xs uppercase tracking-wider mb-2">Ekspor Laporan</h3>
            <div class="flex items-center gap-2">
                <form action="{{ url('/app/wali-kelas/laporan/export') }}" method="GET" class="flex-1">
                    <input type="hidden" name="periode_id" value="{{ $periode_id ?? 'semua' }}">
                    <button type="submit" class="btn-compact w-full bg-emerald-600 hover:bg-emerald-700 text-white shadow-sm text-xs min-h-[44px]">Unduh PDF</button>
                </form>
                <a href="{{ url('/app/wali-kelas/laporan/export') }}?{{ http_build_query(['periode_id' => $periode_id ?? 'semua', 'cetak' => 1]) }}" target="_blank" rel="noopener noreferrer" class="btn-compact flex-1 bg-slate-800 hover:bg-slate-900 text-white shadow-sm text-xs min-h-[44px] inline-flex items-center justify-center">Cetak Resmi</a>
                <form action="{{ url('/app/wali-kelas/laporan/export-csv') }}" method="GET" class="flex-1">
                    <input type="hidden" name="periode_id" value="{{ $periode_id ?? 'semua' }}">
                    <button type="submit" class="btn-compact w-full bg-slate-800 hover:bg-slate-900 text-white shadow-sm text-xs min-h-[44px]">Unduh CSV</button>
                </form>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3">
        <div class="bg-white rounded-xl border border-slate-200 p-3 shadow-sm">
            <span class="text-[12px] font-bold uppercase tracking-wider text-green-600">Total Hari Aktif</span>
            <div class="mt-1"><span class="text-xl font-extrabold text-green-700">{{ $stats['total_hari_aktif'] }} <span class="text-xs font-bold">hari</span></span></div>
        </div>
        <div class="bg-white rounded-xl border border-slate-200 p-3 shadow-sm">
            <span class="text-[12px] font-bold uppercase tracking-wider text-green-600">Hadir (H)</span>
            <div class="mt-1"><span class="text-xl font-extrabold text-green-700">{{ $stats['total_hadir'] }}</span></div>
        </div>
        <div class="bg-white rounded-xl border border-slate-200 p-3 shadow-sm">
            <span class="text-[12px] font-bold uppercase tracking-wider text-blue-600">Sakit (S)</span>
            <div class="mt-1"><span class="text-xl font-extrabold text-blue-700">{{ $stats['total_sakit'] }}</span></div>
        </div>
        <div class="bg-white rounded-xl border border-slate-200 p-3 shadow-sm">
            <span class="text-[12px] font-bold uppercase tracking-wider text-amber-600">Izin (I)</span>
            <div class="mt-1"><span class="text-xl font-extrabold text-amber-700">{{ $stats['total_izin'] }}</span></div>
        </div>
        <div class="bg-white rounded-xl border border-slate-200 p-3 shadow-sm">
            <span class="text-[12px] font-bold uppercase tracking-wider text-purple-600">Dispen (D)</span>
            <div class="mt-1"><span class="text-xl font-extrabold text-purple-700">{{ $stats['total_dispen'] }}</span></div>
        </div>
        <div class="bg-white rounded-xl border border-slate-200 p-3 shadow-sm">
            <span class="text-[12px] font-bold uppercase tracking-wider text-red-600">Alpa (A)</span>
            <div class="mt-1"><span class="text-xl font-extrabold text-red-700">{{ $stats['total_alpha'] }}</span></div>
        </div>
    </div>
</div>

<div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
    @if($siswas->isEmpty())
        <div class="p-12 text-center text-slate-400 italic">Tidak ada data siswa yang sesuai.
            @if($nama_siswa)<br><a href="{{ url('/app/wali-kelas/laporan') }}" class="inline-flex items-center justify-center min-h-[44px] px-4 py-2 mt-4 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold not-italic transition-colors">Reset Pencarian</a>@endif
        </div>
    @else
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse table-compact">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-200 text-[12px] uppercase tracking-wider text-slate-500">
                        <th scope="col" class="w-12 text-center py-3">No</th>
                        <th scope="col" class="py-3">NISN</th>
                        <th scope="col" class="py-3">Nama Siswa</th>
                        <th scope="col" class="text-center w-16 py-3 text-green-700 bg-green-50/50 font-bold">H</th>
                        <th scope="col" class="text-center w-16 py-3 text-blue-700 bg-blue-50/50 font-bold">S</th>
                        <th scope="col" class="text-center w-16 py-3 text-amber-700 bg-amber-50/50 font-bold">I</th>
                        <th scope="col" class="text-center w-16 py-3 text-purple-700 bg-purple-50/50 font-bold">D</th>
                        <th scope="col" class="text-center w-16 py-3 text-red-700 bg-red-50/50 font-bold">A</th>
                        <th scope="col" class="text-center w-24 py-3 no-print">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-xs">
                    @foreach($siswas as $index => $siswa)
                        <tr class="hover:bg-slate-50 transition-colors">
                            <td class="text-center text-slate-500 font-medium">{{ $index + 1 }}</td>
                            <td class="font-mono font-bold text-slate-700">{{ $siswa->nisn }}</td>
                            <td class="font-semibold text-slate-900">{{ $siswa->user->name ?? '-' }}</td>
                            <td class="text-center font-bold text-green-700 bg-green-50/30">{{ $siswa->hadir_count ?? 0 }}</td>
                            <td class="text-center font-bold text-blue-700 bg-blue-50/30">{{ $siswa->sakit_count ?? 0 }}</td>
                            <td class="text-center font-bold text-amber-700 bg-amber-50/30">{{ $siswa->izin_count ?? 0 }}</td>
                            <td class="text-center font-bold text-purple-700 bg-purple-50/30">{{ $siswa->dispen_count ?? 0 }}</td>
                            <td class="text-center font-bold text-red-700 bg-red-50/30">{{ $siswa->alpha_count ?? 0 }}</td>
                            <td class="text-center no-print">
                                <button type="button" data-aksi="bukaDetailPresensi" data-aksi-arg="{{ $siswa->id }}" class="btn-compact bg-blue-50 text-blue-700 hover:bg-blue-600 hover:text-white transition-colors text-[12px] font-bold px-2.5 py-1 rounded-lg min-h-[44px]">Detail</button>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>

<div id="popupDetailPresensi" role="dialog" aria-modal="true" aria-label="Detail presensi" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/50 p-4 no-print" data-aksi="tutupDetailPresensi" data-aksi-latar>
    <div class="bg-white rounded-xl shadow-xl w-full max-w-md max-h-[85vh] overflow-y-auto p-5" role="dialog" aria-modal="true" aria-labelledby="popupNamaSiswa">
        <div class="flex items-start justify-between gap-3">
            <h3 id="popupNamaSiswa" class="font-bold text-slate-900 text-base"></h3>
            <button type="button" data-aksi="tutupDetailPresensi" class="text-slate-400 hover:text-slate-700 text-xl leading-none px-2 min-h-[44px]" aria-label="Tutup">&times;</button>
        </div>
        <div id="popupIsiPresensi" class="mt-3 text-sm text-slate-700 space-y-3"></div>
        <button type="button" data-aksi="tutupDetailPresensi" class="btn-compact bg-blue-600 hover:bg-blue-700 text-white px-4 mt-4 w-full min-h-[44px]">Tutup</button>
    </div>
</div>
<script type="application/json" id="detail-presensi-config">@json($detailPresensi ?? [])</script>

<div class="print-only sp-ttd">
    <table>
        <tr>
            <td class="sp-ttd-kosong"></td>
            <td class="sp-ttd-isi">
                {{ now()->translatedFormat('d F Y') }}<br>
                Wali Kelas,
                <div class="sp-ttd-ruang"></div>
                <div class="sp-ttd-nama">{{ auth()->user()->name ?? 'Wali Kelas' }}</div>
            </td>
        </tr>
    </table>
</div>

@endsection
