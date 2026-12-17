@extends('layouts.app')
@section('title', 'Wali Kelas')
@section('page_title', 'Wali Kelas ' . ($wali->kelas->nama_kelas ?? ''))
@section('content')
<div class="flex flex-wrap items-center justify-between gap-3 mb-4">
    <div>
        <h2 class="font-bold text-slate-800">Kehadiran Kelas {{ $wali->kelas->nama_kelas ?? '-' }}</h2>
        <p class="text-xs text-slate-500">Setiap hari sekolah (Senin–Jumat, di luar hari libur). Hari tanpa presensi tercatat tampil “belum ada presensi”.</p>
    </div>
    <div class="flex items-center gap-2">
        <a href="{{ url('/app/wali-kelas') }}?bulan={{ $bulanPrev }}" class="btn-compact bg-white border border-slate-200 min-h-[44px] px-3 inline-flex items-center">← Bulan lalu</a>
        <span class="font-bold text-sm">{{ $bulanLabel }}</span>
        <a href="{{ url('/app/wali-kelas') }}?bulan={{ $bulanNext }}" class="btn-compact bg-white border border-slate-200 min-h-[44px] px-3 inline-flex items-center">Bulan depan →</a>
        <a href="{{ url('/app/wali-kelas/export') }}" class="btn-compact bg-blue-600 hover:bg-blue-700 text-white min-h-[44px] px-3 inline-flex items-center">Export PDF</a>
    </div>
</div>

@if(session('success'))
<div class="bg-green-50 border border-green-200 text-green-800 rounded p-3 mb-4 text-sm font-semibold">{{ session('success') }}</div>
@endif
@if($errors->any())
<div class="bg-red-50 border border-red-200 text-red-800 rounded p-3 mb-4 text-sm">{{ $errors->first() }}</div>
@endif

<div class="bg-white rounded border border-slate-200 shadow-sm p-4 mb-4">
    <div class="flex flex-wrap items-end justify-between gap-3 mb-3">
        <div>
            <h3 class="font-bold text-slate-700 text-sm">Input Presensi Harian — Kelas {{ $wali->kelas->nama_kelas ?? '-' }}</h3>
            <p class="text-xs text-slate-500">{{ $tanggalLabel }} · {{ $siswas->count() }} siswa
                @if(count($statusTersimpan)) · <span class="text-green-700 font-semibold">sudah terisi {{ count($statusTersimpan) }} siswa, bisa diubah</span>@else · belum terisi @endif
            </p>
            @if($keteranganLibur)<p class="text-xs text-amber-700 font-semibold mt-1">{{ $keteranganLibur }} — presensi tetap bisa disimpan bila ada kegiatan.</p>@endif
        </div>
        <form method="GET" action="{{ url('/app/wali-kelas') }}" class="flex items-end gap-2">
            <label class="text-xs font-semibold text-slate-600">Tanggal
                <input type="date" name="tanggal" value="{{ $tanggalPresensi }}" class="block border border-slate-300 rounded px-2 min-h-[44px] text-sm">
            </label>
            <button type="submit" class="btn-compact bg-white border border-slate-300 min-h-[44px] px-3">Lihat Tanggal</button>
        </form>
    </div>
    <form method="POST" action="{{ route('guru.wali-kelas.presensi') }}">
        @csrf
        <input type="hidden" name="tanggal" value="{{ $tanggalPresensi }}">
        <div class="flex flex-wrap gap-2 mb-3">
            <button type="button" onclick="semuaHadirWali()" class="btn-compact bg-emerald-100 hover:bg-emerald-200 text-emerald-800 font-bold min-h-[44px] px-3">Semua Hadir</button>
            <button type="submit" class="btn-compact bg-blue-600 hover:bg-blue-700 text-white font-bold min-h-[44px] px-4">Simpan Presensi</button>
        </div>
        <div class="overflow-x-auto"><table class="w-full text-left border-collapse table-compact">
            <thead><tr><th class="w-10 text-center">No</th><th>Nama Siswa</th><th class="text-center w-48">Status Kehadiran</th><th class="text-center w-24">Data</th></tr></thead>
            <tbody>
            @foreach($siswas as $i => $siswa)
            @php $st = $statusTersimpan[$siswa->id] ?? 'hadir'; $ada = isset($statusTersimpan[$siswa->id]); @endphp
            <tr class="hover:bg-slate-50">
                <td class="text-center">{{ $i + 1 }}</td>
                <td class="font-semibold">{{ $siswa->user->name ?? '-' }}</td>
                <td>
                    <select name="absensi[{{ $siswa->id }}]" class="presensi-wali-select w-full text-sm font-semibold bg-white border border-slate-300 rounded px-2 min-h-[44px]">
                        <option value="hadir" {{ $st === 'hadir' ? 'selected' : '' }}>Hadir</option>
                        <option value="sakit" {{ $st === 'sakit' ? 'selected' : '' }}>Sakit</option>
                        <option value="izin" {{ $st === 'izin' ? 'selected' : '' }}>Izin</option>
                        <option value="dispen" {{ $st === 'dispen' ? 'selected' : '' }}>Dispen</option>
                        <option value="alpha" {{ $st === 'alpha' ? 'selected' : '' }}>Alpha</option>
                    </select>
                </td>
                <td class="text-center text-xs">{{ $ada ? 'Terisi' : '— Kosong' }}</td>
            </tr>
            @endforeach
            </tbody></table></div>
        <button type="submit" class="btn-compact bg-blue-600 hover:bg-blue-700 text-white font-bold min-h-[44px] px-4 mt-3 w-full sm:w-auto">Simpan Presensi {{ $tanggalLabel }}</button>
    </form>
</div>
<script>
function semuaHadirWali() { document.querySelectorAll('.presensi-wali-select').forEach(s => s.value = 'hadir'); }
</script>

@if($hariIni)
<div class="bg-white rounded border border-slate-200 shadow-sm p-4 mb-4">
    <h3 class="font-bold text-slate-700 text-sm mb-2">Hari ini — {{ $hariIni['label'] }}</h3>
    @if($hariIni['ada_presensi'])
    <div class="flex flex-wrap gap-2 text-sm">
        <span class="px-3 py-2 rounded bg-green-50 text-green-800 font-semibold">Hadir {{ $hariIni['hitung']['hadir'] }}</span>
        <span class="px-3 py-2 rounded bg-amber-50 text-amber-800 font-semibold">Sakit {{ $hariIni['hitung']['sakit'] }}</span>
        <span class="px-3 py-2 rounded bg-sky-50 text-sky-800 font-semibold">Izin {{ $hariIni['hitung']['izin'] }}</span>
        <span class="px-3 py-2 rounded bg-violet-50 text-violet-800 font-semibold">Dispen {{ $hariIni['hitung']['dispen'] }}</span>
        <span class="px-3 py-2 rounded bg-red-50 text-red-800 font-semibold">Alpha {{ $hariIni['hitung']['alpha'] }}</span>
    </div>
    @else
    <p class="text-sm text-slate-500">Belum ada presensi tercatat hari ini.</p>
    @endif
</div>
@endif

<div class="bg-white rounded border border-slate-200 shadow-sm p-4 mb-4">
    <h3 class="font-bold text-slate-700 text-sm mb-3">Kehadiran per Hari — {{ $bulanLabel }}</h3>
    <div class="overflow-x-auto"><table class="w-full text-left border-collapse table-compact">
        <thead><tr><th>Hari, Tanggal</th><th class="text-center">Hadir</th><th class="text-center">Sakit</th><th class="text-center">Izin</th><th class="text-center">Dispen</th><th class="text-center">Alpha</th><th>Tidak Hadir</th></tr></thead>
        <tbody>
        @forelse($perHari as $hari)
        <tr class="{{ $hari['hari_ini'] ? 'bg-amber-50 font-semibold' : 'hover:bg-slate-50' }}">
            <td>{{ $hari['label'] }}</td>
            @if($hari['ada_presensi'])
            <td class="text-center">{{ $hari['hitung']['hadir'] }}</td><td class="text-center">{{ $hari['hitung']['sakit'] }}</td>
            <td class="text-center">{{ $hari['hitung']['izin'] }}</td><td class="text-center">{{ $hari['hitung']['dispen'] }}</td>
            <td class="text-center">{{ $hari['hitung']['alpha'] }}</td>
            <td class="text-xs">{{ collect($hari['tidak_hadir'])->map(fn($t) => $t['nama'] . ' (' . ucfirst($t['status']) . ')')->join(', ') ?: '—' }}</td>
            @else
            <td colspan="6" class="text-slate-400 text-xs">Belum ada presensi</td>
            @endif
        </tr>
        @empty
        <tr><td colspan="7" class="text-center text-slate-500 py-6">Tidak ada hari sekolah pada bulan ini.</td></tr>
        @endforelse
        </tbody></table></div>
</div>

<div class="bg-white rounded border border-slate-200 shadow-sm p-4">
    <h3 class="font-bold text-slate-700 text-sm mb-3">Total per Siswa (periode aktif)</h3>
    <div class="overflow-x-auto"><table class="w-full text-left border-collapse table-compact">
        <thead><tr><th class="w-10 text-center">No</th><th>Nama Siswa</th><th class="text-center">H</th><th class="text-center">S</th><th class="text-center">I</th><th class="text-center">D</th><th class="text-center">A</th><th class="text-center">Detail</th></tr></thead>
        <tbody>
        @foreach($siswas as $i => $siswa)
        <tr class="hover:bg-slate-50">
            <td class="text-center">{{ $i + 1 }}</td><td class="font-semibold">{{ $siswa->user->name ?? '-' }}</td>
            <td class="text-center">{{ $siswa->hadir_count }}</td><td class="text-center">{{ $siswa->sakit_count }}</td>
            <td class="text-center">{{ $siswa->izin_count }}</td><td class="text-center">{{ $siswa->dispen_count }}</td>
            <td class="text-center">{{ $siswa->alpha_count }}</td>
            <td class="text-center"><button type="button" onclick="bukaDetailPresensi({{ $siswa->id }})" class="btn-compact bg-blue-50 text-blue-700 min-h-[44px] px-3">Detail</button></td>
        </tr>
        @endforeach
        </tbody></table></div>
</div>

<div id="popupDetailPresensi" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/50 p-4" onclick="if(event.target===this)tutupDetailPresensi()">
    <div class="bg-white rounded-xl max-w-md w-full p-5 max-h-[85vh] overflow-y-auto">
        <div class="flex items-start justify-between gap-3">
            <h3 id="popupNamaSiswa" class="font-bold text-slate-900 text-base"></h3>
            <button type="button" onclick="tutupDetailPresensi()" class="text-slate-400 hover:text-slate-700 text-xl leading-none px-2" aria-label="Tutup">&times;</button>
        </div>
        <div id="popupIsiPresensi" class="mt-3 text-sm text-slate-700 space-y-3"></div>
        <button type="button" onclick="tutupDetailPresensi()" class="btn-compact bg-blue-600 hover:bg-blue-700 text-white px-4 mt-4 w-full min-h-[44px]">Tutup</button>
    </div>
</div>
<script>
const detailPresensi = @json($detailPresensi ?? []);
function bukaDetailPresensi(id) {
    const d = detailPresensi[id]; if (!d) return;
    document.getElementById('popupNamaSiswa').textContent = d.nama;
    const bagian = [['Sakit', d.sakit], ['Izin', d.izin], ['Alpha', d.alpha]].filter(([, v]) => v.length);
    document.getElementById('popupIsiPresensi').innerHTML = bagian.length
        ? bagian.map(([judul, hari]) => '<div><p class="font-bold">' + judul + ' (' + hari.length + ' hari)</p><ul class="list-disc ml-5">' + hari.map(h => '<li>' + h + '</li>').join('') + '</ul></div>').join('')
        : '<p>Siswa ini, ' + d.nama + ', selalu hadir. Tidak ada hari sakit, izin, maupun alpha.</p>';
    const p = document.getElementById('popupDetailPresensi'); p.classList.remove('hidden'); p.classList.add('flex');
}
function tutupDetailPresensi() { const p = document.getElementById('popupDetailPresensi'); p.classList.add('hidden'); p.classList.remove('flex'); }
document.addEventListener('keydown', e => { if (e.key === 'Escape') tutupDetailPresensi(); });
</script>
@endsection
