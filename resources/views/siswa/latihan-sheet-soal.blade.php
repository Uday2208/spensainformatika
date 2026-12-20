@extends('layouts.app')
@section('title', $soal['judul'])
@section('page_title', 'Latihan Sheet')
@section('content')
@php
    $petunjukDipakai = (int) ($progres->petunjuk_dipakai ?? 0);
    $teksTombolPetunjuk = $petunjukDipakai >= 3 ? 'Petunjuk Habis' : ($petunjukDipakai > 0 ? 'Petunjuk Berikutnya (' . ($petunjukDipakai + 1) . ' dari 3)' : 'Minta Petunjuk');
@endphp

<div class="max-w-3xl mx-auto bg-[#FFFBE8] border border-[#DDE4D6] rounded-md overflow-hidden">
    <div class="bg-[#17663B] text-white px-5 py-5 sm:px-7 border-b-4 border-[#E8C547]">
        <p class="text-[12px] font-bold uppercase tracking-[0.14em] text-blue-200">
            {{ $soal['kelompok'] }} · {{ $soal['tingkat'] }}@if($soal['fungsi']) · Fungsi {{ $soal['fungsi'] }}@endif
        </p>
        <h1 class="sp-serif text-2xl sm:text-3xl font-semibold mt-2">{{ $soal['judul'] }}</h1>
        @if($progres && $progres->selesai)
        <p class="mt-2 inline-block rounded-md bg-emerald-700 px-3 py-1 text-xs font-bold">{{ $petunjukDipakai > 0 ? 'Benar dengan petunjuk' : 'Sudah selesai' }} — boleh latihan lagi</p>
        @endif
    </div>

    <div class="px-5 sm:px-7 py-5">
        <p class="text-[15px] leading-relaxed text-[#17365B]">{{ $soal['cerita'] }}</p>
        <p class="mt-3 text-[15px] leading-relaxed text-[#17365B]"><strong>Tugasmu:</strong> {{ $soal['tugas'] }}</p>
        <p id="tanda-petunjuk" class="mt-3 {{ $petunjukDipakai > 0 ? 'inline-block' : 'hidden' }} rounded-md bg-amber-100 border border-amber-300 px-3 py-1 text-sm font-bold text-amber-950">Petunjuk dipakai: <span id="jumlah-petunjuk">{{ $petunjukDipakai }}</span></p>
        @php $tabelSoal = \App\Support\LatihanSheetSoal::tabel($soal); @endphp
        @if($tabelSoal)
        <p class="mt-2 text-sm font-semibold text-[#52665A]">Isi sel putih. Tulis rumus di sel kuning. Seret titik biru untuk menyalin rumus. Tabel geser ke samping →</p>
        @else
        <p class="mt-2 text-sm text-[#52665A]">Ketuk sel target <strong class="text-[#17663B]">{{ $selTarget }}</strong>, lalu tulis rumusmu langsung di sel itu, seperti di spreadsheet sungguhan.</p>
        @endif


        @if($tabelSoal)
        {{-- Soal tabel fleksibel: kolom/baris sesuai guru, target bisa banyak kolom --}}
        @php
            $jawabanTerakhir = [];
            if ($progres && $progres->jawaban_terakhir) {
                $terdecode = json_decode($progres->jawaban_terakhir, true);
                if (is_array($terdecode)) $jawabanTerakhir = $terdecode;
            }
        @endphp
        <div class="mt-4 flex items-stretch gap-2">
            <span id="nama-sel-aktif" class="flex min-w-[52px] items-center justify-center rounded-md border border-[#CBD8C4] bg-white px-2 font-bold text-[#17663B]" aria-hidden="true">fx</span>
            <input id="rumus-fx-tabel" type="text" autocomplete="off" autocapitalize="characters" spellcheck="false"
                   placeholder="Ketuk sel target, rumus tampil di sini" aria-label="Bilah rumus sel terpilih"
                   class="min-h-[52px] w-full rounded-md border border-[#CBD8C4] bg-white px-4 text-base font-semibold text-[#17663B] focus:outline-none focus:ring-2 focus:ring-[#E8C547]">
        </div>
        <div class="mt-5 overflow-x-auto border border-[#CBD8C4] bg-white">
            @php $lebarLain = collect($tabelSoal['kolom'])->map(fn ($k, $i) => \App\Support\LatihanSheetSoal::lebarKolom($k, $i))->filter()->sum(); @endphp
            <table class="w-full table-fixed border-collapse text-[15px] {{ $lebarLain > 520 ? 'min-w-[860px]' : ($lebarLain > 320 ? 'min-w-[640px]' : '') }}" aria-label="Tabel data soal">
                <colgroup>
                    <col class="w-10">
                    @foreach($tabelSoal['kolom'] as $ki => $kolom)
                    @php $lebarPx = \App\Support\LatihanSheetSoal::lebarKolom($kolom, $ki); @endphp
                    <col @if($lebarPx) class="sp-lebar-{{ $lebarPx }}" @endif>
                    @endforeach
                </colgroup>
                <thead>
                    <tr class="bg-[#17663B] text-white">
                        <th scope="col" class="border border-[#CBD8C4] px-2 py-2 text-center text-xs text-white w-10"></th>
                        @foreach($tabelSoal['kolom'] as $ki => $kolom)
                        <th scope="col" class="border border-[#CBD8C4] px-3 py-2 text-left text-xs uppercase tracking-wide text-white">
                            {{ \App\Support\LatihanSheetSoal::hurufKolom($ki) }} · {{ $kolom['judul'] }}@php $jenisKolom = \App\Support\LatihanSheetSoal::jenisKolom($kolom); @endphp@if($jenisKolom === 'hitung' && $kolom['fungsi']) ({{ $kolom['fungsi'] }})@endif
                        </th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @foreach($tabelSoal['baris'] as $bi => $baris)
                    <tr>
                        <td class="border border-[#DDE4D6] px-2 py-2.5 text-center text-xs font-bold text-[#52665A] bg-[#FFFBE8]">{{ $bi + 2 }}</td>
                        @foreach($tabelSoal['kolom'] as $ki => $kolom)
                        @php $sel = \App\Support\LatihanSheetSoal::hurufKolom($ki) . ($bi + 2); $jenisSel = \App\Support\LatihanSheetSoal::jenisKolom($kolom); @endphp
                        @if($jenisSel === 'hitung')
                        <td class="sel-hitung relative border-2 border-[#E8C547] bg-[#FFF8D6] p-0" data-sel="{{ $sel }}">
                            <input type="text" autocomplete="off" autocapitalize="characters" spellcheck="false"
                                   class="rumus-sel min-h-[56px] w-full bg-transparent px-3 pr-9 text-right text-base font-bold text-[#17663B] placeholder:text-xs placeholder:font-semibold placeholder:text-[#A84B0B] focus:bg-white focus:outline-none"
                                   data-sel="{{ $sel }}" data-jenis="hitung" placeholder="Rumus"
                                   aria-label="Sel perhitungan {{ $sel }} kolom {{ $kolom['judul'] }}, tulis rumus di sini"
                                   value="{{ $jawabanTerakhir[$sel] ?? '' }}">
                            <span class="tampil-sel pointer-events-none absolute inset-0 hidden items-center justify-end bg-[#FFF8D6] px-3 pr-9 text-base font-bold text-[#17663B]" aria-hidden="true"></span>
                            <span class="tanda-sel pointer-events-none absolute left-1 top-1 text-sm font-bold" aria-hidden="true"></span>
                            <button type="button" class="pegangan-drag absolute bottom-0 right-0 flex h-9 w-9 touch-none items-end justify-end p-1" data-sel="{{ $sel }}" aria-label="Seret untuk menyalin rumus {{ $sel }} ke bawah atau ke samping"><span class="block h-4 w-4 rounded-sm border-2 border-white bg-[#17663B]"></span></button>
                        </td>
                        @elseif($jenisSel === 'isian')
                        <td class="relative border-2 border-[#17663B] bg-white p-0" data-sel="{{ $sel }}">
                            <input type="text" autocomplete="off" spellcheck="false"
                                   class="rumus-sel min-h-[56px] w-full bg-transparent px-3 text-right text-base font-bold text-[#17663B] placeholder:text-xs placeholder:font-semibold placeholder:text-[#52665A] focus:bg-blue-50 focus:outline-none"
                                   data-sel="{{ $sel }}" data-jenis="isian" placeholder="Isi"
                                   aria-label="Sel isian {{ $sel }} kolom {{ $kolom['judul'] }}"
                                   value="{{ $jawabanTerakhir[$sel] ?? '' }}">
                            <span class="tanda-sel pointer-events-none absolute left-1 top-1 text-sm font-bold" aria-hidden="true"></span>
                        </td>
                        @else
                        <td class="border border-[#DDE4D6] px-3 py-2.5 break-words {{ is_numeric($baris[$ki] ?? null) ? 'text-right font-semibold' : '' }}">{{ is_numeric($baris[$ki] ?? null) ? number_format($baris[$ki], fmod((float) $baris[$ki], 1.0) === 0.0 ? 0 : 2, ',', '.') : ($baris[$ki] ?? '') }}</td>
                        @endif
                        @endforeach
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <button type="button" id="btn-salin-bawah" class="mt-4 min-h-[56px] w-full rounded-md border-2 border-[#17663B] bg-white px-4 text-base font-bold text-[#17663B]">Salin Rumus ke Bawah</button>
        <div class="mt-3 grid grid-cols-2 gap-3">
            <button type="button" id="btn-cek-tabel" class="min-h-[56px] rounded-md bg-[#17663B] px-4 text-base font-bold text-white">Cek Jawaban</button>
            <button type="button" id="btn-reset-tabel" class="min-h-[56px] rounded-md border-2 border-[#17663B] bg-white px-4 text-base font-bold text-[#17663B]">Reset</button>
        </div>
        <button type="button" id="btn-petunjuk-tabel" {{ $petunjukDipakai >= 3 ? 'disabled' : '' }} class="mt-3 min-h-[52px] w-full rounded-md border border-[#CBD8C4] bg-white px-4 text-base font-semibold text-[#17663B] disabled:opacity-60">{{ $teksTombolPetunjuk }}</button>
        <div id="umpan-balik-tabel" class="mt-5 hidden rounded-md border px-4 py-4 text-[15px]" role="status"></div>
        <div id="petunjuk-tabel" class="mt-4 hidden rounded-md border border-amber-300 bg-amber-50 px-4 py-4 text-[15px] text-amber-950" role="status"></div>
        <div id="pembahasan-tabel" class="mt-4 hidden rounded-md border border-emerald-300 bg-emerald-50 px-4 py-4 text-[15px] text-emerald-950"></div>
        @if(!empty($soalBerikutnya))
        <a id="btn-berikutnya-tabel" href="{{ url('/app/latihan-sheet/' . $soalBerikutnya['kode']) }}"
           class="mt-5 {{ ($progres && $progres->selesai) ? 'flex' : 'hidden' }} min-h-[56px] items-center justify-center rounded-md bg-[#17663B] px-4 text-base font-bold text-white">
            Berikutnya: {{ $soalBerikutnya['judul'] }} →
        </a>
        @endif
        <a href="{{ url('/app/latihan-sheet/kelompok/' . \App\Support\LatihanSheetSoal::slugKelompok($soal['kelompok'])) }}"
           class="mt-7 flex min-h-[52px] items-center justify-center rounded-md border border-[#CBD8C4] bg-white px-4 font-bold text-[#17663B]">
            Kembali ke {{ $soal['kelompok'] }}
        </a>
        <script type="application/json" id="latihan-config">@json(['data' => \App\Support\LatihanSheetSoal::petaDataSaja($tabelSoal), 'urlCek' => url('/app/latihan-sheet/' . $soal['kode'] . '/cek'), 'urlPetunjuk' => url('/app/latihan-sheet/' . $soal['kode'] . '/petunjuk')])</script>
    </div>
</div>
        @else

        {{-- Bilah rumus fx: cermin rumus di sel target, seperti spreadsheet asli --}}
        <div class="mt-4 flex items-stretch gap-2">
            <span class="flex min-w-[52px] items-center justify-center rounded-md border border-[#CBD8C4] bg-white px-2 font-bold text-[#17663B]" aria-hidden="true">{{ $selTarget }}</span>
            <span class="flex items-center rounded-md border border-[#CBD8C4] bg-white px-3 font-bold text-[#17663B]" aria-hidden="true">fx</span>
            <input id="rumus-fx" type="text" inputmode="text" autocomplete="off" autocapitalize="characters"
                   spellcheck="false" placeholder="Tulis rumusmu di sini" aria-label="Bilah rumus untuk sel {{ $selTarget }}"
                   value="{{ $progres->jawaban_terakhir ?? '' }}"
                   class="min-h-[52px] w-full rounded-md border border-[#CBD8C4] bg-white px-4 text-base font-semibold text-[#17663B] focus:outline-none focus:ring-2 focus:ring-[#E8C547]">
        </div>
        <p class="mt-2 text-sm text-[#52665A]">Hasil sementara: <strong id="hasil-sementara" class="text-[#17663B]">—</strong></p>

        {{-- Tabel sheet sederhana, nyaman disentuh di HP --}}
        <div class="mt-5 border border-[#CBD8C4] bg-white">
            <table class="w-full table-fixed border-collapse text-[15px]" aria-label="Tabel data soal">
                <colgroup><col class="w-10"><col><col class="w-[120px]"></colgroup>
                <thead>
                    <tr class="bg-[#17663B] text-white">
                        <th scope="col" class="border border-[#CBD8C4] px-2 py-2 text-center text-xs text-white w-10"></th>
                        <th scope="col" class="border border-[#CBD8C4] px-3 py-2 text-left text-xs uppercase tracking-wide text-white">A · {{ $soal['header'][0] }}</th>
                        <th scope="col" class="border border-[#CBD8C4] px-3 py-2 text-right text-xs uppercase tracking-wide text-white">B · {{ $soal['header'][1] }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($soal['data'] as $i => $baris)
                    <tr>
                        <td class="border border-[#DDE4D6] px-2 py-2.5 text-center text-xs font-bold text-[#52665A] bg-[#FFFBE8]">{{ $i + 2 }}</td>
                        <td class="border border-[#DDE4D6] px-3 py-2.5">{{ $baris[0] }}</td>
                        <td class="border border-[#DDE4D6] px-3 py-2.5 text-right font-semibold">{{ number_format($baris[1], 0, ',', '.') }}</td>
                    </tr>
                    @endforeach
                    <tr class="bg-[#FFF8D6]">
                        <td class="border border-[#DDE4D6] px-2 py-2.5 text-center text-xs font-bold text-[#A84B0B]">{{ count($soal['data']) + 2 }}</td>
                        <td class="border border-[#DDE4D6] px-3 py-2.5 font-bold text-[#17663B]">{{ $soal['label_target'] }}</td>
                        <td class="relative border-2 border-[#E8C547] bg-[#FFF8D6] p-0">
                            <input id="rumus" type="text" inputmode="text" autocomplete="off" autocapitalize="characters"
                                   spellcheck="false" placeholder="Ketuk di sini"
                                   aria-label="Sel target {{ $selTarget }}, tulis rumus di sini"
                                   value="{{ $progres->jawaban_terakhir ?? '' }}"
                                   class="min-h-[56px] w-full bg-transparent px-3 text-right text-lg font-bold text-[#17663B] placeholder:text-sm placeholder:font-semibold placeholder:text-[#A84B0B] focus:bg-white focus:outline-none">
                            <span id="sel-target-tampil" aria-hidden="true"
                                  class="pointer-events-none absolute inset-0 hidden items-center justify-end bg-[#FFF8D6] px-3 text-lg font-bold text-[#17663B]"></span>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div class="mt-5 grid grid-cols-2 gap-3">
            <button type="button" id="btn-cek"
                class="min-h-[56px] rounded-md bg-[#17663B] px-4 text-base font-bold text-white hover:bg-[#06472F] focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#A84B0B]">
                Cek Jawaban
            </button>
            <button type="button" id="btn-reset"
                class="min-h-[56px] rounded-md border-2 border-[#17663B] bg-white px-4 text-base font-bold text-[#17663B] focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#A84B0B]">
                Reset
            </button>
        </div>
        <button type="button" id="btn-petunjuk" {{ $petunjukDipakai >= 3 ? 'disabled' : '' }}
            class="mt-3 min-h-[52px] w-full rounded-md border border-[#CBD8C4] bg-white px-4 text-base font-semibold text-[#17663B] disabled:opacity-60 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#A84B0B]">
            {{ $teksTombolPetunjuk }}
        </button>

        <div id="umpan-balik" class="mt-5 hidden rounded-md border px-4 py-4 text-[15px]" role="status"></div>
        <div id="petunjuk" class="mt-4 hidden rounded-md border border-amber-300 bg-amber-50 px-4 py-4 text-[15px] text-amber-950" role="status"></div>
        <div id="pembahasan" class="mt-4 hidden rounded-md border border-emerald-300 bg-emerald-50 px-4 py-4 text-[15px] text-emerald-950"></div>

        @if(!empty($soalBerikutnya))
        <a id="btn-berikutnya" href="{{ url('/app/latihan-sheet/' . $soalBerikutnya['kode']) }}"
           class="mt-5 {{ ($progres && $progres->selesai) ? 'flex' : 'hidden' }} min-h-[56px] items-center justify-center rounded-md bg-[#17663B] px-4 text-base font-bold text-white">
            Berikutnya: {{ $soalBerikutnya['judul'] }} →
        </a>
        @endif
        <a href="{{ url('/app/latihan-sheet/kelompok/' . \App\Support\LatihanSheetSoal::slugKelompok($soal['kelompok'])) }}"
           class="mt-7 flex min-h-[52px] items-center justify-center rounded-md border border-[#CBD8C4] bg-white px-4 font-bold text-[#17663B]">
            Kembali ke {{ $soal['kelompok'] }}
        </a>
    </div>
</div>

<script type="application/json" id="latihan-config">@json(['data' => \App\Support\LatihanSheetSoal::petaSel($soal), 'urlCek' => url('/app/latihan-sheet/' . $soal['kode'] . '/cek'), 'urlPetunjuk' => url('/app/latihan-sheet/' . $soal['kode'] . '/petunjuk')])</script>
        @endif
@endsection
