@extends('layouts.app')
@section('title', 'Kehadiran Saya')
@section('page_title', 'Kehadiran Saya')
@section('content')

<div class="space-y-6">

    <!-- A. IDENTITAS SISWA -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-xs p-5 flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
        <div>
            <div class="flex items-center gap-2 mb-1">
                <span class="text-[12px] font-bold uppercase tracking-wider bg-blue-100 text-blue-800 px-2.5 py-0.5 rounded-md border border-blue-200">
                    Kelas: {{ $siswa->kelas->nama_kelas ?? '-' }}
                </span>
                <span class="text-[12px] font-bold uppercase tracking-wider bg-slate-100 text-slate-700 px-2.5 py-0.5 rounded-md border border-slate-200">
                    NISN: {{ $siswa->nisn ?? '-' }}
                </span>
            </div>
            <h1 class="text-xl font-black text-slate-800">{{ Auth::user()->name }}</h1>
            <p class="text-xs text-slate-500 font-medium">Buku Presensi Digital Siswa</p>
            @isset($periodeAktif)
            <p class="text-[12px] font-bold text-blue-700 mt-1">Periode aktif: {{ $periodeAktif->label() }}</p>
            @endisset
        </div>
        <div class="bg-blue-50 border border-blue-200 px-4 py-2.5 rounded-xl flex items-center gap-3 w-full md:w-auto">
            <div>
                <span class="text-[12px] text-blue-600 font-bold uppercase block">Mata Pelajaran</span>
                <span class="text-sm font-black text-blue-900 block">Informatika</span>
            </div>
        </div>
    </div>

    <!-- B. REKAP KEHADIRAN -->
    <div>
        <h2 class="text-sm font-bold text-slate-700 uppercase tracking-wider mb-3 flex items-center gap-2">
            Rekap Kehadiran Presensi
        </h2>
        <div class="sp-rekap-kehadiran grid grid-cols-3 lg:grid-cols-6 gap-2">
            
            <!-- Hadir (Hijau) -->
            <div class="bg-green-50 border border-green-200 rounded-xl p-3 text-center">
                <span class="text-xs font-bold text-green-700 uppercase tracking-wider block mb-1">Hadir</span>
                <span class="text-2xl font-black text-green-800 block">{{ $rekap['hadir'] }}</span>
                <span class="text-[12px] text-green-600 font-medium mt-1 block">Pertemuan</span>
            </div>

            <!-- Sakit (Kuning) -->
            <div class="bg-yellow-50 border border-yellow-200 rounded-xl p-3 text-center">
                <span class="text-xs font-bold text-yellow-700 uppercase tracking-wider block mb-1">Sakit</span>
                <span class="text-2xl font-black text-yellow-800 block">{{ $rekap['sakit'] }}</span>
                <span class="text-[12px] text-yellow-600 font-medium mt-1 block">Hari</span>
            </div>

            <!-- Ijin (Biru) -->
            <div class="bg-blue-50 border border-blue-200 rounded-xl p-3 text-center">
                <span class="text-xs font-bold text-blue-700 uppercase tracking-wider block mb-1">Ijin</span>
                <span class="text-2xl font-black text-blue-800 block">{{ $rekap['izin'] }}</span>
                <span class="text-[12px] text-blue-600 font-medium mt-1 block">Hari</span>
            </div>

            <!-- Dispen (Ungu) -->
            <div class="bg-purple-50 border border-purple-200 rounded-xl p-3 text-center">
                <span class="text-xs font-bold text-purple-700 uppercase tracking-wider block mb-1">Dispen (Dispensasi)</span>
                <span class="text-2xl font-black text-purple-800 block">{{ $rekap['dispen'] }}</span>
                <span class="text-[12px] text-purple-600 font-medium mt-1 block">Hari</span>
            </div>

            <!-- Alpa (Merah) -->
            <div class="bg-red-50 border border-red-200 rounded-xl p-3 text-center">
                <span class="text-xs font-bold text-red-700 uppercase tracking-wider block mb-1">Alpa</span>
                <span class="text-2xl font-black text-red-800 block">{{ $rekap['alpa'] }}</span>
                <span class="text-[12px] text-red-600 font-medium mt-1 block">Hari</span>
            </div>

            <!-- Total Pertemuan (Slate) -->
            <div class="bg-slate-50 border border-slate-200 rounded-xl p-3 text-center ">
                <span class="text-xs font-bold text-slate-600 uppercase tracking-wider block mb-1">Total Presensi</span>
                <span class="text-2xl font-black text-slate-800 block">{{ $rekap['total'] }}</span>
                <span class="text-[12px] text-slate-500 font-medium mt-1 block">Tercatat</span>
            </div>

        </div>
    </div>

    @php
        $rangkaianHadir = 0;
        foreach ($absensis as $absenCek) {
            if (strtolower(trim($absenCek->status)) === 'hadir') { $rangkaianHadir++; } else { break; }
        }
    @endphp
    @if($rangkaianHadir >= 3)
    <div class="flex items-center gap-3 rounded-2xl border border-[#E8C547] bg-[#FFFBE8] p-4">
        <svg class="h-7 w-7 shrink-0 text-[#A84B0B]" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 2c.6 3.2-.7 5-2.2 6.7C8.4 10.2 7 11.8 7 14a5 5 0 0 0 10 0c0-1.5-.6-2.8-1.4-4-.3 1-.9 1.8-1.8 2.3.4-3.4-.4-7-1.8-10.3Z"/></svg>
        <p class="text-sm font-bold text-[#17365B]">Hadir {{ $rangkaianHadir }} pertemuan berturut-turut. Pertahankan semangatmu!</p>
    </div>
    @endif

    <!-- C. TABEL KEHADIRAN (READ-ONLY BUKU ABSENSI) -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden">
        <div class="p-4 bg-slate-50 border-b border-slate-200 flex justify-between items-center">
            <h3 class="text-sm font-bold text-slate-800 flex items-center gap-2">
                Detail Riwayat Kehadiran
            </h3>
            <span class="text-xs text-slate-500 font-medium">Hanya Lihat</span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs border-collapse">
                <thead>
                    <tr class="bg-slate-100/80 text-slate-600 uppercase font-bold text-[12px] border-b border-slate-200">
                        <th scope="col" class="hidden py-3 px-4 w-12 text-center sm:table-cell">No</th>
                        <th scope="col" class="py-3 px-4 ">Tanggal</th>
                        <th scope="col" class="py-3 px-4  text-center">Status</th>
                        <th scope="col" class="hidden py-3 px-4 sm:table-cell">Keterangan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($absensis as $index => $absen)
                    @php
                        $st = strtolower(trim($absen->status));
                    @endphp
                    <tr class="hover:bg-slate-50/80 transition-colors">
                        <td class="hidden py-3.5 px-4 text-center font-bold text-slate-500 sm:table-cell">
                            {{ $absensis->firstItem() + $index }}
                        </td>
                        <td class="py-3.5 px-4 font-bold text-slate-800">
                            {{ \Carbon\Carbon::parse($absen->tanggal)->locale('id')->translatedFormat('l, d F Y') }}
                        </td>
                        <td class="py-3.5 px-4 text-center">
                            @if($st === 'hadir')
                                <span class="{{ $index === 0 ? 'sp-stempel ' : '' }}inline-block px-3 py-1 bg-green-100 text-green-800 border border-green-300 font-black rounded-full text-[12px] shadow-2xs">
                                    ✓ Hadir
                                </span>
                            @elseif($st === 'sakit')
                                <span class="inline-block px-3 py-1 bg-yellow-100 text-yellow-800 border border-yellow-300 font-black rounded-full text-[12px] shadow-2xs">
                                    Sakit
                                </span>
                            @elseif($st === 'izin')
                                <span class="inline-block px-3 py-1 bg-blue-100 text-blue-800 border border-blue-300 font-black rounded-full text-[12px] shadow-2xs">
                                    Ijin
                                </span>
                            @elseif($st === 'alpha' || $st === 'alpa')
                                <span class="inline-block px-3 py-1 bg-red-100 text-red-800 border border-red-300 font-black rounded-full text-[12px] shadow-2xs">
                                    Alpa
                                </span>
                            @elseif($st === 'dispen')
                                <span class="inline-block px-3 py-1 bg-purple-100 text-purple-800 border border-purple-300 font-black rounded-full text-[12px] shadow-2xs">
                                    Dispen
                                </span>
                            @else
                                <span class="inline-block px-3 py-1 bg-slate-100 text-slate-700 border border-slate-300 font-bold rounded-full text-[12px]">
                                    {{ ucfirst($absen->status) }}
                                </span>
                            @endif
                        </td>
                        <td class="hidden py-3.5 px-4 text-slate-600 font-medium sm:table-cell">
                            {{ $absen->catatan ?? $absen->keterangan ?? '-' }}
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="4" class="py-8 px-4 text-center text-slate-400 font-medium">
                            Belum ada catatan presensi/kehadiran.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- OPTIMASI: PAGINATION LINKS -->
        @if($absensis->hasPages())
        <div class="p-4 bg-slate-50 border-t border-slate-200">
            {{ $absensis->links() }}
        </div>
        @endif
    </div>

</div>

@endsection
