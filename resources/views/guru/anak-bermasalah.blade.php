@extends('layouts.app')
@section('title', 'Catatan Pendampingan Siswa')
@section('page_title', 'Catatan Pendampingan Siswa')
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

<div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5 mb-5">
    <h2 class="font-bold text-slate-800 text-base">Catatan Pendampingan Siswa</h2>
    <p class="text-xs text-slate-500 mt-1 leading-relaxed">
        Diisi manual oleh wali kelas. Tambahkan siswa dari kelas wali Anda,
        tulis masalahnya, lalu pantau tindak lanjut dan statusnya.
    </p>
</div>

@if(!$tabelAda)
<div class="bg-amber-50 border border-amber-200 text-amber-800 p-4 rounded-2xl shadow-sm mb-5">
    <p class="font-semibold text-sm">Database belum diperbarui. Admin perlu menekan Jalankan Pembaruan Database di Pengaturan terlebih dahulu agar menu ini bisa dipakai.</p>
</div>
@else
{{-- Form tambah catatan --}}
<div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5 mb-5">
    <h3 class="font-bold text-slate-800 text-sm mb-3">Tambah Catatan</h3>
    <form action="{{ url('/app/anak-bermasalah') }}" method="POST" class="grid grid-cols-1 sm:grid-cols-2 gap-3">
        @csrf
        <div>
            <label class="block text-xs font-semibold text-slate-500 mb-1.5 uppercase tracking-wide" for="siswa_id">Siswa</label>
            <select name="siswa_id" id="siswa_id" required class="w-full text-sm bg-slate-50 border border-slate-200 rounded-xl px-3 py-2.5 min-h-[44px]">
                <option value="">Pilih siswa</option>
                @foreach($grup as $g)
                <optgroup label="{{ $g['kelas']->nama_kelas }} ({{ $g['peran'] }})">
                    @foreach($g['siswas'] as $s)
                    <option value="{{ $s->id }}" {{ old('siswa_id') == $s->id ? 'selected' : '' }}>{{ $s->user->name ?? '-' }}</option>
                    @endforeach
                </optgroup>
                @endforeach
            </select>
        </div>
        <div class="grid grid-cols-2 gap-3">
            <div>
                <label class="block text-xs font-semibold text-slate-500 mb-1.5 uppercase tracking-wide" for="tanggal">Tanggal</label>
                <input type="date" name="tanggal" id="tanggal" required value="{{ old('tanggal', now()->format('Y-m-d')) }}"
                    class="w-full text-sm bg-slate-50 border border-slate-200 rounded-xl px-3 py-2.5 min-h-[44px]">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-500 mb-1.5 uppercase tracking-wide" for="status">Status</label>
                <select name="status" id="status" class="w-full text-sm bg-slate-50 border border-slate-200 rounded-xl px-3 py-2.5 min-h-[44px]">
                    <option value="aktif" {{ old('status') === 'aktif' ? 'selected' : '' }}>Aktif</option>
                    <option value="selesai" {{ old('status') === 'selesai' ? 'selected' : '' }}>Selesai</option>
                </select>
            </div>
        </div>
        <div>
            <label class="block text-xs font-semibold text-slate-500 mb-1.5 uppercase tracking-wide" for="masalah">Masalah / Catatan</label>
            <textarea name="masalah" id="masalah" required maxlength="2000" rows="3" placeholder="Contoh: Sering terlambat, tugas tidak dikumpulkan, perlu dipanggil orang tua"
                class="w-full text-sm bg-slate-50 border border-slate-200 rounded-xl px-3 py-2.5">{{ old('masalah') }}</textarea>
        </div>
        <div>
            <label class="block text-xs font-semibold text-slate-500 mb-1.5 uppercase tracking-wide" for="tindak_lanjut">Tindak Lanjut (opsional)</label>
            <textarea name="tindak_lanjut" id="tindak_lanjut" maxlength="2000" rows="3" placeholder="Contoh: Sudah dibina, pantau seminggu"
                class="w-full text-sm bg-slate-50 border border-slate-200 rounded-xl px-3 py-2.5">{{ old('tindak_lanjut') }}</textarea>
        </div>
        <div class="sm:col-span-2">
            <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white font-bold text-sm rounded-xl px-4 min-h-[44px]">Tambah Catatan</button>
        </div>
    </form>
</div>

@forelse($grup as $g)
<div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5 mb-5">
    <h3 class="font-bold text-slate-800 text-sm mb-3">{{ $g['kelas']->nama_kelas }} <span class="text-slate-400 font-semibold">· {{ $g['peran'] }}</span>
        <span class="text-xs font-bold text-red-600">({{ $g['catatan']->where('status', 'aktif')->count() }} aktif)</span>
    </h3>
    @if(count($g['catatan']))
    <div class="space-y-3">
        @foreach($g['catatan'] as $c)
        <div class="border border-slate-100 rounded-xl p-4 {{ $c->status === 'selesai' ? 'opacity-60' : '' }}">
            <div class="flex flex-wrap items-center gap-2 mb-1">
                <span class="font-semibold text-slate-700 text-sm">{{ $c->siswa->user->name ?? '-' }}</span>
                <span class="text-xs text-slate-400">{{ \Carbon\Carbon::parse($c->tanggal)->locale('id')->translatedFormat('l, d F Y') }}</span>
                <span class="text-xs font-bold rounded-full px-2 py-0.5 {{ $c->status === 'aktif' ? 'bg-red-50 text-red-700 border border-red-100' : 'bg-emerald-50 text-emerald-700 border border-emerald-100' }}">{{ ucfirst($c->status) }}</span>
                <span class="text-xs text-slate-400">oleh {{ $c->guru->name ?? '-' }} ({{ $c->peran === 'wali' ? 'Wali Kelas' : 'Informatika' }})</span>
            </div>
            <p class="text-sm text-slate-700 whitespace-pre-line">{{ $c->masalah }}</p>
            @if($c->tindak_lanjut)
            <p class="text-sm text-slate-500 mt-1"><span class="font-semibold">Tindak lanjut:</span> <span class="whitespace-pre-line">{{ $c->tindak_lanjut }}</span></p>
            @endif
            @if((int) $c->guru_id === (int) auth()->id() || ($wali && (int) $wali->kelas_id === (int) $c->kelas_id))
            <details class="mt-2">
                <summary class="text-blue-600 text-xs font-bold cursor-pointer min-h-[44px] inline-flex items-center">Edit</summary>
                <form action="{{ url('/app/anak-bermasalah/' . $c->id) }}" method="POST" class="grid grid-cols-1 sm:grid-cols-2 gap-3 mt-2">
                    @csrf @method('PUT')
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label for="f-tanggal" class="block text-xs font-semibold text-slate-500 mb-1.5 uppercase tracking-wide">Tanggal</label>
                            <input id="f-tanggal" type="date" name="tanggal" required value="{{ \Carbon\Carbon::parse($c->tanggal)->format('Y-m-d') }}"
                                class="w-full text-sm bg-slate-50 border border-slate-200 rounded-xl px-3 py-2.5 min-h-[44px]">
                        </div>
                        <div>
                            <label for="f-status" class="block text-xs font-semibold text-slate-500 mb-1.5 uppercase tracking-wide">Status</label>
                            <select id="f-status" name="status" class="w-full text-sm bg-slate-50 border border-slate-200 rounded-xl px-3 py-2.5 min-h-[44px]">
                                <option value="aktif" {{ $c->status === 'aktif' ? 'selected' : '' }}>Aktif</option>
                                <option value="selesai" {{ $c->status === 'selesai' ? 'selected' : '' }}>Selesai</option>
                            </select>
                        </div>
                    </div>
                    <div></div>
                    <div>
                        <label for="f-masalah" class="block text-xs font-semibold text-slate-500 mb-1.5 uppercase tracking-wide">Masalah / Catatan</label>
                        <textarea id="f-masalah" name="masalah" required maxlength="2000" rows="3"
                            class="w-full text-sm bg-slate-50 border border-slate-200 rounded-xl px-3 py-2.5">{{ $c->masalah }}</textarea>
                    </div>
                    <div>
                        <label for="f-tindak-lanjut" class="block text-xs font-semibold text-slate-500 mb-1.5 uppercase tracking-wide">Tindak Lanjut</label>
                        <textarea id="f-tindak-lanjut" name="tindak_lanjut" maxlength="2000" rows="3"
                            class="w-full text-sm bg-slate-50 border border-slate-200 rounded-xl px-3 py-2.5">{{ $c->tindak_lanjut }}</textarea>
                    </div>
                    <div class="sm:col-span-2 flex gap-2">
                        <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white font-bold text-sm rounded-xl px-4 min-h-[44px]">Simpan Perubahan</button>
                    </div>
                </form>
                <form action="{{ url('/app/anak-bermasalah/' . $c->id) }}" method="POST" class="mt-2"
                    data-confirm="Hapus catatan ini?">
                    @csrf @method('DELETE')
                    <button type="submit" class="text-red-600 text-xs font-bold min-h-[44px] px-2">Hapus Catatan</button>
                </form>
            </details>
            @endif
        </div>
        @endforeach
    </div>
    @else
    <p class="text-xs text-slate-500">Belum ada catatan pendampingan di kelas ini.</p><a href="#masalah" class="inline-flex items-center justify-center min-h-[44px] px-4 py-2 mt-3 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold">Tambah Catatan</a>
    <a href="#siswa_id" class="inline-flex items-center justify-center min-h-[44px] px-4 py-2 mt-4 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold not-italic transition-colors">Tambah Catatan</a>
    @endif
</div>
@empty
<div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5">
    <p class="text-sm text-slate-500">Anda belum mengampu kelas dan belum diaktifkan sebagai wali kelas.</p>
</div>
@endforelse
@endif

@endsection
