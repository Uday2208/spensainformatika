@extends('layouts.app')
@section('title', 'Laporan Admin')
@section('page_title', 'Laporan Admin')
@section('content')

@include('partials.kop-cetak', [
    'judulLaporan' => 'Laporan Kehadiran per Kelas',
    'barisKop' => ['Administrator: ' . auth()->user()->name],
    'periodeLabel' => $periodeLabel ?? null,
    'rentangLabel' => $rentangLabel ?? null,
])

<div class="no-print bg-white rounded-xl border border-slate-200 shadow-sm p-4 mb-4">
    <form action="{{ url('/app/admin/laporan') }}" method="GET" class="space-y-3">
        <div>
            <label class="block text-[11px] font-semibold text-slate-500 mb-1">Periode</label>
            <select name="periode_id" class="input-compact bg-slate-50 w-full sm:w-72 cursor-pointer font-semibold text-slate-700">
                <option value="semua" {{ request('periode_id') === 'semua' ? 'selected' : '' }}>Semua Periode</option>
                @foreach($daftar_periode ?? [] as $per)
                    <option value="{{ $per->id }}" {{ (string)($periode_id ?? '') === (string)$per->id ? 'selected' : '' }}>{{ $per->tahun_ajaran }} - Semester {{ ucfirst($per->semester) }}{{ $per->is_aktif ? ' (aktif)' : '' }}</option>
                @endforeach
            </select>
        </div>
        @include('partials.filter-bulan-rentang')
        <div class="flex flex-wrap gap-2">
            <button type="submit" class="btn-compact bg-blue-600 hover:bg-blue-700 text-white px-4">Tampilkan</button>
            <a href="{{ url('/app/admin/laporan') }}" class="btn-compact bg-slate-100 hover:bg-slate-200 text-slate-600 px-3 flex items-center">Reset</a>
            <a href="{{ url('/app/admin/laporan') }}?{{ http_build_query(array_filter(['periode_id' => $periode_id ?? 'semua', 'bulan' => request('bulan'), 'tanggal_mulai' => request('tanggal_mulai'), 'tanggal_selesai' => request('tanggal_selesai'), 'cetak' => 1])) }}"
               target="_blank" class="btn-compact bg-slate-800 hover:bg-slate-900 text-white px-3 flex items-center">Cetak Resmi</a>
        </div>
    </form>
</div>

<div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden mb-4">
    <h3 class="font-bold text-slate-800 text-sm px-4 pt-4">Kehadiran per Kelas</h3>
    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse table-compact">
            <thead>
                <tr class="bg-slate-50 border-b border-slate-200 text-[11px] uppercase tracking-wider text-slate-500">
                    <th class="w-12 text-center py-3">No</th>
                    <th class="py-3">Kelas</th>
                    <th class="text-center py-3">Siswa</th>
                    <th class="text-center py-3 text-green-700">Hadir</th>
                    <th class="text-center py-3 text-blue-700">Sakit</th>
                    <th class="text-center py-3 text-amber-700">Izin</th>
                    <th class="text-center py-3 text-purple-700">Dispen</th>
                    <th class="text-center py-3 text-red-700">Alpha</th>
                    <th class="text-center py-3">Total</th>
                    <th class="text-center py-3 bg-slate-100">% Kehadiran</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 text-xs">
                @forelse($kelasList as $index => $kelas)
                    @php
                        $total = $kelas->hadir_count + $kelas->sakit_count + $kelas->izin_count + $kelas->dispen_count + $kelas->alpha_count;
                        $persen = $total > 0 ? ($kelas->hadir_count / $total) * 100 : null;
                    @endphp
                    <tr class="hover:bg-slate-50">
                        <td class="text-center text-slate-500">{{ $index + 1 }}</td>
                        <td class="font-semibold text-slate-900">{{ $kelas->nama_kelas }}</td>
                        <td class="text-center">{{ $kelas->siswas_count }}</td>
                        <td class="text-center font-bold text-green-700">{{ $kelas->hadir_count }}</td>
                        <td class="text-center font-bold text-blue-700">{{ $kelas->sakit_count }}</td>
                        <td class="text-center font-bold text-amber-700">{{ $kelas->izin_count }}</td>
                        <td class="text-center font-bold text-purple-700">{{ $kelas->dispen_count }}</td>
                        <td class="text-center font-bold text-red-700">{{ $kelas->alpha_count }}</td>
                        <td class="text-center">{{ $total }}</td>
                        <td class="text-center font-extrabold">{{ $persen !== null ? \App\Support\Laporan::desimal($persen, 1) . '%' : '-' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="10" class="p-8 text-center text-slate-400 italic">Belum ada kelas.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
    <h3 class="font-bold text-slate-800 text-sm px-4 pt-4">Guru Belum Presensi / Jurnal Hari Ini ({{ now()->translatedFormat('d F Y') }})</h3>
    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse table-compact">
            <thead>
                <tr class="bg-slate-50 border-b border-slate-200 text-[11px] uppercase tracking-wider text-slate-500">
                    <th class="w-12 text-center py-3">No</th>
                    <th class="py-3">Guru</th>
                    <th class="py-3">Kelas Belum Presensi</th>
                    <th class="py-3">Kelas Belum Jurnal</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 text-xs">
                @forelse($guruBelum as $index => $guru)
                    <tr class="hover:bg-slate-50">
                        <td class="text-center text-slate-500">{{ $index + 1 }}</td>
                        <td class="font-semibold text-slate-900">{{ $guru->name }}</td>
                        <td>{{ $guru->kelas_belum_presensi->pluck('nama_kelas')->implode(', ') ?: '-' }}</td>
                        <td>{{ $guru->kelas_belum_jurnal->pluck('nama_kelas')->implode(', ') ?: '-' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="p-8 text-center text-emerald-700 font-semibold">Semua guru sudah presensi dan jurnal hari ini.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

@include('partials.tanda-tangan-cetak')

@if(!empty($cetak))
<script>window.addEventListener('load', () => setTimeout(() => window.print(), 300));</script>
@endif
@endsection
