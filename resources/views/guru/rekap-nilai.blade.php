@extends('layouts.app')
@section('title', 'Rekap Nilai')
@section('page_title', 'Rekap Nilai')
@section('content')

@include('partials.kop-cetak', [
    'judulLaporan' => 'Rekap Nilai Akhir',
    'barisKop' => [
        'Kelas: ' . ($kelasObj->nama_kelas ?? '-'),
        'Guru: ' . auth()->user()->name . ' · KKM: ' . \App\Support\Laporan::desimal($kkm, 0),
    ],
    'periodeLabel' => $periodeLabel ?? null,
    'rentangLabel' => $rentangLabel ?? null,
])

<div class="no-print bg-white rounded-xl border border-slate-200 shadow-sm p-4 mb-4">
    <form action="{{ url('/app/rekap-nilai') }}" method="GET" class="space-y-3">
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
            <div>
                <label for="f-periode-id" class="block text-[12px] font-semibold text-slate-500 mb-1">Periode</label>
                <select id="f-periode-id" name="periode_id" class="input-compact bg-slate-50 w-full cursor-pointer font-semibold text-slate-700">
                    <option value="semua" {{ request('periode_id') === 'semua' ? 'selected' : '' }}>Semua Periode</option>
                    @foreach($daftar_periode ?? [] as $per)
                        <option value="{{ $per->id }}" {{ (string)($periode_id ?? '') === (string)$per->id ? 'selected' : '' }}>{{ $per->tahun_ajaran }} - Semester {{ ucfirst($per->semester) }}{{ $per->is_aktif ? ' (aktif)' : '' }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="f-kelas-id" class="block text-[12px] font-semibold text-slate-500 mb-1">Kelas</label>
                <select id="f-kelas-id" name="kelas_id" class="input-compact bg-slate-50 w-full cursor-pointer font-semibold text-slate-700">
                    <option value="">-- Pilih Kelas --</option>
                    @foreach($kelas as $k)
                        <option value="{{ $k->id }}" {{ $kelas_id == $k->id ? 'selected' : '' }}>{{ $k->nama_kelas }}</option>
                    @endforeach
                </select>
            </div>
        </div>
        @include('partials.filter-bulan-rentang')
        <p class="text-[12px] text-slate-400">Filter bulan/rentang pada nilai berdasarkan tanggal nilai diinput.</p>
        <div class="flex flex-wrap gap-2">
            <button type="submit" class="btn-compact bg-blue-600 hover:bg-blue-700 text-white px-4">Tampilkan</button>
            <a href="{{ url('/app/rekap-nilai') }}" class="btn-compact bg-slate-100 hover:bg-slate-200 text-slate-600 px-3 flex items-center">Reset</a>
            @if($kelas_id)
                <a href="{{ url('/app/nilai/export') }}?{{ http_build_query(array_filter(['kelas_id' => $kelas_id, 'periode_id' => $periode_id ?? 'semua', 'bulan' => request('bulan'), 'tanggal_mulai' => request('tanggal_mulai'), 'tanggal_selesai' => request('tanggal_selesai')])) }}"
                   class="btn-compact bg-emerald-600 hover:bg-emerald-700 text-white px-3 flex items-center">Unduh CSV</a>
                <a href="{{ url('/app/rekap-nilai') }}?{{ http_build_query(array_filter(['kelas_id' => $kelas_id, 'periode_id' => $periode_id ?? 'semua', 'bulan' => request('bulan'), 'tanggal_mulai' => request('tanggal_mulai'), 'tanggal_selesai' => request('tanggal_selesai'), 'cetak' => 1])) }}"
                   target="_blank" rel="noopener noreferrer" class="btn-compact bg-slate-800 hover:bg-slate-900 text-white px-3 flex items-center">Cetak Resmi</a>
            @endif
        </div>
    </form>
</div>

<div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
    @if(!$kelas_id)
        <div class="p-16 text-center text-slate-400 bg-slate-50/50">
            <p class="font-bold text-slate-700 text-base">Silakan Pilih Kelas Terlebih Dahulu</p>
            <p class="text-xs text-slate-400 mt-1">Pilih kelas pada filter di atas untuk menampilkan Rekap Nilai.</p>
        </div>
    @elseif($siswas->isEmpty())
        <div class="p-12 text-center text-slate-400 italic">Tidak ada siswa pada kelas ini.<br><a href="{{ url('/app/daftar-nilai') }}" class="inline-flex items-center justify-center min-h-[44px] px-4 py-2 mt-4 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold not-italic transition-colors">Buka Daftar Nilai</a></div>
    @else
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse table-compact">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-200 text-[12px] uppercase tracking-wider text-slate-500">
                        <th scope="col" class="w-12 text-center py-3">No</th>
                        <th scope="col" class="py-3">NISN</th>
                        <th scope="col" class="py-3">Nama Siswa</th>
                        @foreach($daftarBab as $bab)
                            <th scope="col" class="text-center py-3">{{ $bab }}</th>
                        @endforeach
                        <th scope="col" class="text-center py-3 bg-blue-50">Rata-rata Rapor</th>
                        <th scope="col" class="text-center py-3">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-xs">
                    @foreach($siswas as $index => $siswa)
                        @php
                            $nilaiMap = $siswa->nilais->keyBy('bab');
                            $totalBab = $siswa->nilais->count();
                            $rata = $totalBab > 0 ? $siswa->nilais->avg('nilai_akhir') : null;
                        @endphp
                        <tr class="hover:bg-slate-50">
                            <td class="text-center text-slate-500">{{ $index + 1 }}</td>
                            <td class="font-mono font-bold text-slate-700">{{ $siswa->nisn }}</td>
                            <td class="font-semibold text-slate-900">{{ $siswa->user->name ?? '-' }}</td>
                            @foreach($daftarBab as $bab)
                                <td class="text-center">{{ $nilaiMap->has($bab) ? \App\Support\Laporan::desimal($nilaiMap->get($bab)->nilai_akhir, 1) : '-' }}</td>
                            @endforeach
                            <td class="text-center font-extrabold {{ $rata !== null && $rata < $kkm ? 'text-red-700' : 'text-blue-800' }}">
                                {{ $rata !== null ? \App\Support\Laporan::desimal($rata, 1) : '-' }}
                            </td>
                            <td class="text-center">
                                @if($totalBab === 0)
                                    <span class="text-slate-400 italic">Belum dinilai</span>
                                @elseif($rata >= $kkm)
                                    <span class="inline-block px-2 py-1 bg-green-100 text-green-800 text-[12px] font-bold rounded">TUNTAS</span>
                                @else
                                    <span class="inline-block px-2 py-1 bg-red-100 text-red-800 text-[12px] font-bold rounded">BELUM TUNTAS</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>

@include('partials.tanda-tangan-cetak')

@if(!empty($cetak))
<span data-auto-print hidden></span>
@endif
@endsection
