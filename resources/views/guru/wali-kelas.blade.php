@extends('layouts.app')
@section('title', 'Wali Kelas')
@section('page_title', 'Wali Kelas ' . ($wali->kelas->nama_kelas ?? ''))
@section('content')
{{-- Kehadiran Kelas Saya: satu tugas utama (presensi hari ini) di depan,
     rekap dilipat di bawah agar halaman pendek dan cepat dipakai di HP. --}}
<style>
.wk-row{display:flex;align-items:center;gap:.6rem;padding:.45rem 0;border-bottom:1px solid #eef2f7}
.wk-nama{flex:1 1 auto;min-width:0;font-weight:600;font-size:.9rem;color:#1e293b;overflow-wrap:anywhere}
.wk-seg{display:flex;gap:4px;flex:0 0 auto}
.wk-seg label{position:relative;cursor:pointer}
.wk-seg input{position:absolute;opacity:0;inset:0;cursor:pointer}
.wk-seg span{display:flex;align-items:center;justify-content:center;width:40px;height:44px;border:1px solid #cbd5e1;border-radius:8px;font-weight:700;font-size:.85rem;color:#64748b;background:#fff}
.wk-seg label:has(input:focus-visible) span{outline:2px solid #2563eb;outline-offset:1px}
.wk-seg label[data-st="hadir"]:has(input:checked) span{background:#16a34a;border-color:#16a34a;color:#fff}
.wk-seg label[data-st="sakit"]:has(input:checked) span{background:#d97706;border-color:#d97706;color:#fff}
.wk-seg label[data-st="izin"]:has(input:checked) span{background:#0284c7;border-color:#0284c7;color:#fff}
.wk-seg label[data-st="dispen"]:has(input:checked) span{background:#7c3aed;border-color:#7c3aed;color:#fff}
.wk-seg label[data-st="alpha"]:has(input:checked) span{background:#dc2626;border-color:#dc2626;color:#fff}
.wk-bar{position:sticky;bottom:0;z-index:20;display:flex;align-items:center;gap:.5rem;background:#fff;border-top:1px solid #e2e8f0;padding:.6rem 0 calc(.6rem + env(safe-area-inset-bottom));margin-top:.5rem}
.wk-lipat{background:#fff;border:1px solid #e2e8f0;border-radius:8px;margin-bottom:.75rem}
.wk-lipat>summary{cursor:pointer;font-weight:700;font-size:.9rem;color:#334155;padding:.85rem 1rem;min-height:44px;list-style:none}
.wk-lipat>summary::-webkit-details-marker{display:none}
.wk-lipat>summary::after{content:'▾';float:right;color:#94a3b8}
.wk-lipat[open]>summary::after{content:'▴'}
.wk-lipat .wk-isi{padding:0 1rem 1rem}
@media (max-width:480px){.wk-seg{gap:3px}.wk-seg span{width:33px;height:42px;font-size:.8rem}.wk-nama{font-size:.82rem;line-height:1.25}.wk-row{gap:.45rem}}
</style>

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
                <input type="date" name="tanggal" value="{{ $tanggalPresensi }}" onchange="this.form.submit()" class="block border border-slate-300 rounded px-2 min-h-[44px] text-sm">
            </label>
        </form>
    </div>

    <input type="search" id="wkCari" placeholder="Cari nama siswa…" autocomplete="off"
        class="w-full border border-slate-300 rounded px-3 min-h-[44px] text-sm mt-3">
    <p class="text-[11px] text-slate-500 mt-2">Ketuk huruf untuk mengubah: <b>H</b> Hadir · <b>S</b> Sakit · <b>I</b> Izin · <b>D</b> Dispen · <b>A</b> Alpha</p>

    <form method="POST" action="{{ route('guru.wali-kelas.presensi') }}" id="wkForm">
        @csrf
        <input type="hidden" name="tanggal" value="{{ $tanggalPresensi }}">
        <div id="wkDaftar">
        @foreach($siswas as $siswa)
        @php $st = $statusTersimpan[$siswa->id] ?? 'hadir'; @endphp
        <div class="wk-row" data-nama="{{ \Illuminate\Support\Str::lower($siswa->user->name ?? '') }}">
            <div class="wk-nama">{{ $siswa->user->name ?? '-' }}</div>
            <div class="wk-seg" role="radiogroup" aria-label="Status {{ $siswa->user->name ?? 'siswa' }}">
                @foreach(['hadir' => 'H', 'sakit' => 'S', 'izin' => 'I', 'dispen' => 'D', 'alpha' => 'A'] as $nilai => $huruf)
                <label data-st="{{ $nilai }}" title="{{ ucfirst($nilai) }}">
                    <input type="radio" name="absensi[{{ $siswa->id }}]" value="{{ $nilai }}" {{ $st === $nilai ? 'checked' : '' }}>
                    <span>{{ $huruf }}</span>
                </label>
                @endforeach
            </div>
        </div>
        @endforeach
        </div>
        <p id="wkKosong" class="hidden text-sm text-slate-500 py-4 text-center">Nama tidak ditemukan.</p>
        <div class="wk-bar">
            <span id="wkRingkasan" class="text-xs font-semibold text-slate-600 flex-1"></span>
            <button type="button" onclick="semuaHadirWali()" class="btn-compact bg-emerald-100 hover:bg-emerald-200 text-emerald-800 font-bold min-h-[44px] px-3">Semua Hadir</button>
            <button type="submit" class="btn-compact bg-blue-600 hover:bg-blue-700 text-white font-bold min-h-[44px] px-5">Simpan</button>
        </div>
    </form>
    @if(count($statusTersimpan))
    <form method="POST" action="{{ route('guru.wali-kelas.presensi.hapus') }}" class="mt-3"
          onsubmit="return confirm('Hapus presensi wali tanggal {{ $tanggalLabel }}? Tanggal itu tidak lagi dihitung hari aktif.')">
        @csrf
        @method('DELETE')
        <input type="hidden" name="tanggal" value="{{ $tanggalPresensi }}">
        <button type="submit" class="btn-compact bg-white border border-red-300 text-red-700 font-bold min-h-[44px] px-4 w-full">Hapus Presensi Tanggal Ini (salah tanggal)</button>
    </form>
    @endif
</div>
<script>
function wkHitung() {
    const c = {hadir:0, sakit:0, izin:0, dispen:0, alpha:0};
    document.querySelectorAll('#wkForm input[type=radio]:checked').forEach(r => c[r.value]++);
    const tidak = c.sakit + c.izin + c.dispen + c.alpha;
    document.getElementById('wkRingkasan').textContent =
        'H ' + c.hadir + (tidak ? ' · S' + c.sakit + ' I' + c.izin + ' D' + c.dispen + ' A' + c.alpha : ' · semua hadir');
}
function semuaHadirWali() {
    document.querySelectorAll('#wkForm input[type=radio][value=hadir]').forEach(r => r.checked = true);
    wkHitung();
}
document.getElementById('wkForm').addEventListener('change', wkHitung);
document.getElementById('wkCari').addEventListener('input', function () {
    const q = this.value.trim().toLowerCase(); let tampil = 0;
    document.querySelectorAll('.wk-row').forEach(row => {
        const cocok = !q || row.dataset.nama.includes(q);
        row.style.display = cocok ? '' : 'none'; if (cocok) tampil++;
    });
    document.getElementById('wkKosong').classList.toggle('hidden', tampil > 0);
});
wkHitung();
</script>

<details class="wk-lipat">
    <summary>Kehadiran per Hari — {{ $bulanLabel }}</summary>
    <div class="wk-isi">
        <div class="flex flex-wrap items-center gap-2 mb-3">
            <a href="{{ url('/app/wali-kelas') }}?bulan={{ $bulanPrev }}" class="btn-compact bg-white border border-slate-200 min-h-[44px] px-3 inline-flex items-center">← Bulan lalu</a>
            <a href="{{ url('/app/wali-kelas') }}?bulan={{ $bulanNext }}" class="btn-compact bg-white border border-slate-200 min-h-[44px] px-3 inline-flex items-center">Bulan depan →</a>
            <a href="{{ url('/app/wali-kelas/export') }}" class="btn-compact bg-blue-600 hover:bg-blue-700 text-white min-h-[44px] px-3 inline-flex items-center ml-auto">Export PDF</a>
        </div>
        <div class="overflow-x-auto"><table class="w-full text-left border-collapse table-compact">
            <thead><tr><th>Hari, Tanggal</th><th class="text-center">H</th><th class="text-center">S</th><th class="text-center">I</th><th class="text-center">D</th><th class="text-center">A</th><th>Tidak Hadir</th></tr></thead>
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
            <tr><td colspan="7" class="text-center text-slate-500 py-6">Belum ada hari aktif belajar pada bulan ini.</td></tr>
            @endforelse
            </tbody></table></div>
    </div>
</details>

<details class="wk-lipat">
    <summary>Total per Siswa (periode aktif)</summary>
    <div class="wk-isi">
        <div class="overflow-x-auto"><table class="w-full text-left border-collapse table-compact">
            <thead><tr><th>Nama Siswa</th><th class="text-center">H</th><th class="text-center">S</th><th class="text-center">I</th><th class="text-center">D</th><th class="text-center">A</th><th class="text-center">Detail</th></tr></thead>
            <tbody>
            @foreach($siswas as $siswa)
            <tr class="hover:bg-slate-50">
                <td class="font-semibold">{{ $siswa->user->name ?? '-' }}</td>
                <td class="text-center">{{ $siswa->hadir_count }}</td><td class="text-center">{{ $siswa->sakit_count }}</td>
                <td class="text-center">{{ $siswa->izin_count }}</td><td class="text-center">{{ $siswa->dispen_count }}</td>
                <td class="text-center">{{ $siswa->alpha_count }}</td>
                <td class="text-center"><button type="button" onclick="bukaDetailPresensi({{ $siswa->id }})" class="btn-compact bg-blue-50 text-blue-700 min-h-[44px] px-3">Detail</button></td>
            </tr>
            @endforeach
            </tbody></table></div>
    </div>
</details>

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
    // Nama dan hari ditampilkan sebagai teks (textContent), bukan HTML,
    // agar nama siswa tidak bisa menjalankan script (XSS popup presensi).
    const isi = document.getElementById('popupIsiPresensi');
    isi.replaceChildren();
    if (!bagian.length) {
        const p = document.createElement('p');
        p.textContent = 'Siswa ini, ' + d.nama + ', selalu hadir. Tidak ada hari sakit, izin, maupun alpha.';
        isi.appendChild(p);
    } else {
        bagian.forEach(([judul, hari]) => {
            const div = document.createElement('div');
            const p = document.createElement('p');
            p.className = 'font-bold';
            p.textContent = judul + ' (' + hari.length + ' hari)';
            const ul = document.createElement('ul');
            ul.className = 'list-disc ml-5';
            hari.forEach(h => { const li = document.createElement('li'); li.textContent = h; ul.appendChild(li); });
            div.append(p, ul);
            isi.appendChild(div);
        });
    }
    const p = document.getElementById('popupDetailPresensi'); p.classList.remove('hidden'); p.classList.add('flex');
}
function tutupDetailPresensi() { const p = document.getElementById('popupDetailPresensi'); p.classList.add('hidden'); p.classList.remove('flex'); }
document.addEventListener('keydown', e => { if (e.key === 'Escape') tutupDetailPresensi(); });
</script>
@endsection
