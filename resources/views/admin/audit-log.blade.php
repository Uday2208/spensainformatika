@extends('layouts.app')
@section('title', 'Audit Log')
@section('page_title', 'Audit Log')
@section('content')
@php $namaAksi = fn($a) => ['login'=>'Masuk','logout'=>'Keluar','backup_database'=>'Salinan data','export'=>'Unduh data','ai_grading'=>'Koreksi AI'][$a] ?? ucwords(str_replace('_',' ',$a)); @endphp

<div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5 mb-5">
    <h2 class="font-bold text-slate-800 text-base">Catatan Aktivitas Penting</h2>
    <p class="text-xs text-slate-500 mt-1 leading-relaxed">
        Login, perubahan data, nilai, presensi, unduhan data, salinan data, dan pemakaian AI tercatat di sini:
        siapa, kapan, dan dari perangkat mana. Catatan hanya bisa dilihat admin dan tidak bisa diubah dari halaman ini.
    </p>
    <form method="GET" action="{{ route('admin.audit-log') }}" class="grid grid-cols-1 sm:grid-cols-3 gap-3 mt-4">
        <div>
            <label class="block text-xs font-semibold text-slate-500 mb-1.5" for="aksi">Jenis Aktivitas</label>
            <select id="aksi" name="aksi" class="input-compact w-full min-h-[44px]">
                <option value="">Semua aktivitas</option>
                @foreach($daftarAksi as $aksi)
                <option value="{{ $aksi }}" @selected($aksiTerpilih === $aksi)>{{ $namaAksi($aksi) }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="block text-xs font-semibold text-slate-500 mb-1.5" for="cari">Cari Nama / Keterangan</label>
            <input id="cari" type="search" name="cari" value="{{ $cari }}" class="input-compact w-full min-h-[44px]" placeholder="mis. nama guru">
        </div>
        <div class="flex items-end">
            <button type="submit" class="btn-compact bg-[#17663B] hover:bg-[#06472F] text-white font-bold px-5 min-h-[44px] rounded-xl text-sm">Tampilkan</button>
        </div>
    </form>
</div>

@if(!$tabelAda)
<div class="bg-amber-50 border border-amber-300 text-amber-900 p-4 rounded-2xl text-sm font-semibold">
    Tabel audit belum ada di database. Jalankan Pembaruan Database di menu Pengaturan Web terlebih dahulu.
</div>
@elseif($logs->isEmpty())
<div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-8 text-center text-sm text-slate-500">
    @include('partials.robot-kapur', ['kelas' => 'w-12 h-12 mx-auto mb-2', 'gerak' => 'kosong'])
    <p>Belum ada catatan aktivitas yang cocok.</p>
    @if($aksiTerpilih || $cari)
    <br><a href="{{ route('admin.audit-log') }}" class="inline-flex items-center justify-center min-h-[44px] px-4 py-2 mt-4 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold not-italic transition-colors">Lihat Semua Aktivitas</a>
    @endif
</div>
@else
<div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
    <div class="overflow-x-auto">
        <table class="sp-tabel-kartu sp-audit-sejajar w-full text-sm">
            <thead>
                <tr class="bg-[#FFFBE8] text-left text-xs text-slate-500">
                    <th scope="col" class="px-4 py-3">Waktu</th>
                    <th scope="col" class="px-4 py-3">Pengguna</th>
                    <th scope="col" class="px-4 py-3">Aktivitas</th>
                    <th scope="col" class="px-4 py-3">Keterangan</th>
                    <th scope="col" class="px-4 py-3">Alamat Perangkat</th>
                </tr>
            </thead>
            <tbody>
                @foreach($logs as $log)
                <tr class="border-t border-slate-100 align-top">
                    <td data-label="Waktu" class="px-4 py-3 whitespace-nowrap">{{ $log->created_at?->translatedFormat('d M Y H:i') }}</td>
                    <td data-label="Pengguna" class="px-4 py-3 font-semibold text-slate-700">{{ $log->user_name ?? '—' }}</td>
                    <td data-label="Aktivitas" class="px-4 py-3"><span class="inline-block rounded-md bg-slate-100 px-2 py-1 text-xs font-bold text-slate-700">{{ $namaAksi($log->aksi) }}</span></td>
                    <td data-label="Keterangan" class="px-4 py-3 text-slate-600">{{ $log->keterangan ?? '—' }}</td>
                    <td data-label="Alamat Perangkat" class="px-4 py-3 whitespace-nowrap text-slate-500">{{ $log->ip ?? '—' }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <div class="p-4">{{ $logs->links() }}</div>
</div>
@endif
@endsection
