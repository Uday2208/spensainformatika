@extends('layouts.app')
@section('title', 'Latihan Sheet')
@section('page_title', 'Latihan Sheet')
@section('content')

@if(session('success'))
<div class="mb-4 border border-emerald-300 bg-emerald-50 text-emerald-900 px-4 py-3 rounded-md text-sm font-semibold">{{ session('success') }}</div>
@endif
@if($errors->any())
<div class="mb-4 border border-red-300 bg-red-50 text-red-900 px-4 py-3 rounded-md text-sm">
    <strong class="block">Terjadi kesalahan:</strong>
    <ul class="list-disc ml-5 mt-1">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
</div>
@endif

<div class="max-w-5xl mx-auto bg-[#faf8f3] border border-[#e3ddd0] rounded-md overflow-hidden">
    <div class="bg-[#173a63] text-white px-5 py-5 sm:px-7 border-b-4 border-[#d9a441]">
        <p class="text-[11px] font-bold uppercase tracking-[0.14em] text-blue-200">SMPN 1 Sumedang · Informatika</p>
        <h1 class="sp-serif text-2xl sm:text-3xl font-semibold mt-2">Latihan Sheet Kelas 7</h1>
        <p class="text-blue-100 text-sm mt-1">Aktifkan menu dan soal untuk kelas ampuan, lalu pantau progres siswa dari HP mereka.</p>
    </div>

    @if(!empty($perluPembaruan))
    <div class="px-5 sm:px-7 py-6">
        <p class="text-sm text-[#5d6b7a]">Database belum diperbarui. Admin perlu menekan <strong>Jalankan Pembaruan Database</strong> di Pengaturan terlebih dahulu.</p>
    </div>
    @elseif(!$kelas)
    <div class="px-5 sm:px-7 py-6">
        <p class="text-sm text-[#5d6b7a]">Anda belum mengampu kelas. Hubungi admin untuk pengaturan kelas ampuan.</p>
    </div>
    @else
    <div class="px-5 sm:px-7 py-5">
        <form method="GET" action="{{ url('/app/latihan-sheet-guru') }}" class="flex flex-wrap items-end gap-3">
            <label class="block">
                <span class="block text-[11px] font-bold uppercase tracking-[0.12em] text-[#8a5708]">Kelas</span>
                <select name="kelas_id" onchange="this.form.submit()"
                    class="mt-1 min-h-[48px] rounded-md border border-[#d8d2c4] bg-white px-3 font-semibold text-[#173a63]">
                    @foreach($kelasGuru as $k)
                    <option value="{{ $k->id }}" @selected($k->id == $kelasId)>{{ $k->nama_kelas }}</option>
                    @endforeach
                </select>
            </label>
        </form>

        {{-- Sakelar menu per kelas --}}
        <section class="mt-6 border border-[#e3ddd0] bg-white rounded-md px-4 py-4" aria-labelledby="sakelar-menu">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div>
                    <h2 id="sakelar-menu" class="sp-serif text-lg font-semibold text-[#173a63]">Menu Latihan untuk {{ $kelas->nama_kelas }}</h2>
                    <p class="text-sm text-[#5d6b7a] mt-1">
                        Status: <strong>{{ $menuAktif ? 'Aktif — menu Latihan tampil di HP siswa' : 'Nonaktif — menu Latihan hilang dari HP siswa' }}</strong>
                    </p>
                </div>
                <form method="POST" action="{{ url('/app/latihan-sheet-guru/menu') }}">
                    @csrf
                    <input type="hidden" name="kelas_id" value="{{ $kelasId }}">
                    <input type="hidden" name="aktif" value="{{ $menuAktif ? 0 : 1 }}">
                    <button type="submit"
                        class="min-h-[52px] rounded-md px-5 font-bold text-white {{ $menuAktif ? 'bg-red-700 hover:bg-red-800' : 'bg-[#173a63] hover:bg-[#10294a]' }}">
                        {{ $menuAktif ? 'Nonaktifkan Menu' : 'Aktifkan Menu' }}
                    </button>
                </form>
            </div>
        </section>


        {{-- Sakelar per kelompok --}}
        <section class="mt-6" aria-labelledby="daftar-kelompok-guru">
            <h2 id="daftar-kelompok-guru" class="sp-serif text-lg font-semibold text-[#173a63]">Kelompok Latihan</h2>
            <p class="text-sm text-[#5d6b7a] mt-1">Kelompok nonaktif tidak tampil untuk siswa kelas ini, walau menu aktif.</p>
            <div class="mt-3 border border-[#e3ddd0] bg-white rounded-md divide-y divide-[#e3ddd0]">
                @foreach(\App\Support\LatihanSheetSoal::kelompok() as $slug => $judulKelompok)
                @php $aktifKelompok = !in_array($slug, $kelompokNonaktif, true); @endphp
                <div class="flex flex-wrap items-center justify-between gap-3 px-4 py-3">
                    <div>
                        <p class="font-semibold text-[#173a63]">{{ $judulKelompok }}</p>
                        <p class="text-xs text-[#5d6b7a]">{{ collect($soals)->where('kelompok', $judulKelompok)->count() }} soal · {{ $aktifKelompok ? 'Aktif' : 'Nonaktif' }}</p>
                    </div>
                    <form method="POST" action="{{ url('/app/latihan-sheet-guru/kelompok') }}">
                        @csrf
                        <input type="hidden" name="kelas_id" value="{{ $kelasId }}">
                        <input type="hidden" name="kelompok" value="{{ $slug }}">
                        <input type="hidden" name="aktif" value="{{ $aktifKelompok ? 0 : 1 }}">
                        <button type="submit"
                            class="min-h-[44px] rounded-md border-2 px-4 font-bold {{ $aktifKelompok ? 'border-red-700 text-red-700 bg-white' : 'border-[#173a63] text-[#173a63] bg-white' }}">
                            {{ $aktifKelompok ? 'Nonaktifkan' : 'Aktifkan' }}
                        </button>
                    </form>
                </div>
                @endforeach
            </div>
        </section>

        {{-- Sakelar per soal --}}
        <section class="mt-6" aria-labelledby="daftar-soal-guru">
            <h2 id="daftar-soal-guru" class="sp-serif text-lg font-semibold text-[#173a63]">Soal untuk {{ $kelas->nama_kelas }}</h2>
            <p class="text-sm text-[#5d6b7a] mt-1">Soal nonaktif tidak tampil untuk siswa kelas ini, walau menu aktif.</p>
            <div class="mt-3 border border-[#e3ddd0] bg-white rounded-md divide-y divide-[#e3ddd0]">
                @foreach($soals as $i => $soal)
                @php $aktifSoal = in_array($soal['kode'], $soalAktif, true); @endphp
                <div class="flex flex-wrap items-center justify-between gap-3 px-4 py-3">
                    <div>
                        <p class="font-semibold text-[#173a63]">{{ $i + 1 }}. {{ $soal['judul'] }}</p>
                        <p class="text-xs text-[#5d6b7a]">{{ $soal['kelompok'] }} · {{ $soal['tingkat'] }}@if($soal['fungsi']) · {{ $soal['fungsi'] }}@endif · {{ $aktifSoal ? 'Aktif' : 'Nonaktif' }}</p>
                    </div>
                    <form method="POST" action="{{ url('/app/latihan-sheet-guru/soal') }}">
                        @csrf
                        <input type="hidden" name="kelas_id" value="{{ $kelasId }}">
                        <input type="hidden" name="soal_kode" value="{{ $soal['kode'] }}">
                        <input type="hidden" name="aktif" value="{{ $aktifSoal ? 0 : 1 }}">
                        <button type="submit"
                            class="min-h-[44px] rounded-md border-2 px-4 font-bold {{ $aktifSoal ? 'border-red-700 text-red-700 bg-white' : 'border-[#173a63] text-[#173a63] bg-white' }}">
                            {{ $aktifSoal ? 'Nonaktifkan' : 'Aktifkan' }}
                        </button>
                    </form>
                </div>
                @endforeach
            </div>
        </section>

        {{-- Progres siswa --}}
        <section class="mt-8" aria-labelledby="progres-siswa">
            <h2 id="progres-siswa" class="sp-serif text-lg font-semibold text-[#173a63]">Progres Siswa {{ $kelas->nama_kelas }}</h2>
            <p class="text-sm text-[#5d6b7a] mt-1">Tanda ✓ berarti soal selesai dijawab benar. Progres latihan bukan nilai rapor.</p>
            <div class="mt-3 overflow-x-auto border border-[#e3ddd0] bg-white rounded-md">
                <table class="w-full border-collapse text-sm">
                    <thead>
                        <tr class="bg-[#173a63] text-white">
                            <th class="border border-[#d8d2c4] px-3 py-2 text-left">Nama Siswa</th>
                            <th class="border border-[#d8d2c4] px-3 py-2 text-center">Selesai</th>
                            @foreach($soals as $i => $soal)
                            <th class="border border-[#d8d2c4] px-2 py-2 text-center" title="{{ $soal['judul'] }}">{{ $i + 1 }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($siswas as $siswa)
                        @php $selesaiSiswa = collect($progres[$siswa->id] ?? [])->where('selesai', true)->count(); @endphp
                        <tr>
                            <td class="border border-[#e3ddd0] px-3 py-2 font-semibold text-[#173a63]">{{ $siswa->user->name ?? '-' }}</td>
                            <td class="border border-[#e3ddd0] px-3 py-2 text-center font-bold">{{ $selesaiSiswa }}/{{ count($soals) }}</td>
                            @foreach($soals as $soal)
                            <td class="border border-[#e3ddd0] px-2 py-2 text-center">
                                @if(!empty($progres[$siswa->id][$soal['kode']]) && $progres[$siswa->id][$soal['kode']]->selesai)
                                <span class="font-bold text-emerald-700" aria-label="Selesai">✓</span>
                                @else
                                <span class="text-[#b6ad99]" aria-label="Belum selesai">·</span>
                                @endif
                            </td>
                            @endforeach
                        </tr>
                        @empty
                        <tr><td colspan="{{ count($soals) + 2 }}" class="px-3 py-4 text-[#5d6b7a]">Belum ada siswa di kelas ini.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
    @endif
</div>
@endsection
