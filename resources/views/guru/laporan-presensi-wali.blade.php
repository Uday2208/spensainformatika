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
                <select name="periode_id" class="input-compact bg-slate-50 w-full cursor-pointer font-semibold text-slate-700" onchange="this.form.submit()" aria-label="Periode">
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
                    <button type="submit" class="btn-compact w-full bg-emerald-600 hover:bg-emerald-700 text-white shadow-sm text-xs min-h-[44px]">Export PDF</button>
                </form>
                <form action="{{ url('/app/wali-kelas/laporan/export-csv') }}" method="GET" class="flex-1">
                    <input type="hidden" name="periode_id" value="{{ $periode_id ?? 'semua' }}">
                    <button type="submit" class="btn-compact w-full bg-slate-800 hover:bg-slate-900 text-white shadow-sm text-xs min-h-[44px]">Export CSV</button>
                </form>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3">
        <div class="bg-white rounded-xl border border-slate-200 p-3 shadow-sm">
            <span class="text-[11px] font-bold uppercase tracking-wider text-green-600">Total Hari Aktif</span>
            <div class="mt-1"><span class="text-xl font-extrabold text-green-700">{{ $stats['total_hari_aktif'] }} <span class="text-xs font-bold">hari</span></span></div>
        </div>
        <div class="bg-white rounded-xl border border-slate-200 p-3 shadow-sm">
            <span class="text-[11px] font-bold uppercase tracking-wider text-green-600">Hadir (H)</span>
            <div class="mt-1"><span class="text-xl font-extrabold text-green-700">{{ $stats['total_hadir'] }}</span></div>
        </div>
        <div class="bg-white rounded-xl border border-slate-200 p-3 shadow-sm">
            <span class="text-[11px] font-bold uppercase tracking-wider text-blue-600">Sakit (S)</span>
            <div class="mt-1"><span class="text-xl font-extrabold text-blue-700">{{ $stats['total_sakit'] }}</span></div>
        </div>
        <div class="bg-white rounded-xl border border-slate-200 p-3 shadow-sm">
            <span class="text-[11px] font-bold uppercase tracking-wider text-amber-600">Izin (I)</span>
            <div class="mt-1"><span class="text-xl font-extrabold text-amber-700">{{ $stats['total_izin'] }}</span></div>
        </div>
        <div class="bg-white rounded-xl border border-slate-200 p-3 shadow-sm">
            <span class="text-[11px] font-bold uppercase tracking-wider text-purple-600">Dispen (D)</span>
            <div class="mt-1"><span class="text-xl font-extrabold text-purple-700">{{ $stats['total_dispen'] }}</span></div>
        </div>
        <div class="bg-white rounded-xl border border-slate-200 p-3 shadow-sm">
            <span class="text-[11px] font-bold uppercase tracking-wider text-red-600">Alpha (A)</span>
            <div class="mt-1"><span class="text-xl font-extrabold text-red-700">{{ $stats['total_alpha'] }}</span></div>
        </div>
    </div>
</div>

<div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
    @if($siswas->isEmpty())
        <div class="p-12 text-center text-slate-400 italic">Tidak ada data siswa yang sesuai.</div>
    @else
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse table-compact">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-200 text-[11px] uppercase tracking-wider text-slate-500">
                        <th class="w-12 text-center py-3">No</th>
                        <th class="py-3">NISN</th>
                        <th class="py-3">Nama Siswa</th>
                        <th class="text-center w-16 py-3 text-green-700 bg-green-50/50 font-bold">H</th>
                        <th class="text-center w-16 py-3 text-blue-700 bg-blue-50/50 font-bold">S</th>
                        <th class="text-center w-16 py-3 text-amber-700 bg-amber-50/50 font-bold">I</th>
                        <th class="text-center w-16 py-3 text-purple-700 bg-purple-50/50 font-bold">D</th>
                        <th class="text-center w-16 py-3 text-red-700 bg-red-50/50 font-bold">A</th>
                        <th class="text-center w-24 py-3 no-print">Aksi</th>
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
                                <button type="button" onclick="bukaDetailPresensi({{ $siswa->id }})" class="btn-compact bg-blue-50 text-blue-700 hover:bg-blue-600 hover:text-white transition-colors text-[11px] font-bold px-2.5 py-1 rounded-lg min-h-[44px]">Detail</button>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>

<div id="popupDetailPresensi" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/50 p-4 no-print" onclick="if(event.target===this)tutupDetailPresensi()">
    <div class="bg-white rounded-xl shadow-xl w-full max-w-md max-h-[85vh] overflow-y-auto p-5" role="dialog" aria-modal="true" aria-labelledby="popupNamaSiswa">
        <div class="flex items-start justify-between gap-3">
            <h3 id="popupNamaSiswa" class="font-bold text-slate-900 text-base"></h3>
            <button type="button" onclick="tutupDetailPresensi()" class="text-slate-400 hover:text-slate-700 text-xl leading-none px-2 min-h-[44px]" aria-label="Tutup">&times;</button>
        </div>
        <div id="popupIsiPresensi" class="mt-3 text-sm text-slate-700 space-y-3"></div>
        <button type="button" onclick="tutupDetailPresensi()" class="btn-compact bg-blue-600 hover:bg-blue-700 text-white px-4 mt-4 w-full min-h-[44px]">Tutup</button>
    </div>
</div>
<script>
const detailPresensi = @json($detailPresensi ?? []);
function bukaDetailPresensi(id) {
    const d = detailPresensi[id];
    if (!d) return;
    document.getElementById('popupNamaSiswa').textContent = d.nama;
    const bagian = [['Sakit', d.sakit || [], 'text-blue-700'], ['Izin', d.izin || [], 'text-amber-700'], ['Dispen', d.dispen || [], 'text-purple-700'], ['Alpha', d.alpha || [], 'text-red-700']];
    // Nama dan hari ditampilkan sebagai teks (textContent), bukan HTML,
    // agar nama siswa tidak bisa menjalankan script (XSS popup presensi).
    const isi = document.getElementById('popupIsiPresensi');
    isi.replaceChildren();
    if (bagian.every(([, hari]) => !hari.length)) {
        const p = document.createElement('p');
        p.className = 'bg-green-50 border border-green-200 text-green-800 rounded-lg p-3';
        const kuat = document.createElement('strong');
        kuat.textContent = d.nama;
        p.append('Siswa ini, ', kuat, ', selalu hadir. Tidak ada hari sakit, izin, dispen, maupun alpha.');
        isi.appendChild(p);
    } else {
        bagian.forEach(([label, hari, warna]) => {
            const div = document.createElement('div');
            const p = document.createElement('p');
            p.className = 'font-bold ' + warna;
            p.textContent = label + ' (' + hari.length + ' hari)';
            div.appendChild(p);
            if (hari.length) {
                const ul = document.createElement('ul');
                ul.className = 'list-disc ml-5 mt-1 space-y-0.5';
                hari.forEach(h => { const li = document.createElement('li'); li.textContent = h; ul.appendChild(li); });
                div.appendChild(ul);
            } else {
                const kosong = document.createElement('p');
                kosong.className = 'text-slate-400 mt-1';
                kosong.textContent = 'Tidak ada.';
                div.appendChild(kosong);
            }
            isi.appendChild(div);
        });
    }
    const popup = document.getElementById('popupDetailPresensi');
    popup.classList.remove('hidden'); popup.classList.add('flex');
}
function tutupDetailPresensi() {
    const popup = document.getElementById('popupDetailPresensi');
    popup.classList.add('hidden'); popup.classList.remove('flex');
}
document.addEventListener('keydown', e => { if (e.key === 'Escape') tutupDetailPresensi(); });
</script>

<div class="print-only" style="margin-top:36px;">
    <table style="width:100%; border:none !important;">
        <tr>
            <td style="border:none !important; width:60%;"></td>
            <td style="border:none !important; text-align:left; font-size:11pt;">
                {{ now()->translatedFormat('d F Y') }}<br>
                Wali Kelas,
                <div style="height:72px;"></div>
                <div style="font-weight:700; text-decoration:underline;">{{ auth()->user()->name ?? 'Wali Kelas' }}</div>
            </td>
        </tr>
    </table>
</div>

@endsection
