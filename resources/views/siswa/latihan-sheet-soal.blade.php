@extends('layouts.app')
@section('title', $soal['judul'])
@section('page_title', 'Latihan Sheet')
@section('content')

<div class="max-w-3xl mx-auto bg-[#faf8f3] border border-[#e3ddd0] rounded-md overflow-hidden">
    <div class="bg-[#173a63] text-white px-5 py-5 sm:px-7 border-b-4 border-[#d9a441]">
        <p class="text-[11px] font-bold uppercase tracking-[0.14em] text-blue-200">
            {{ $soal['kelompok'] }} · {{ $soal['tingkat'] }}@if($soal['fungsi']) · Fungsi {{ $soal['fungsi'] }}@endif
        </p>
        <h1 class="sp-serif text-2xl sm:text-3xl font-semibold mt-2">{{ $soal['judul'] }}</h1>
        @if($progres && $progres->selesai)
        <p class="mt-2 inline-block rounded-md bg-emerald-700 px-3 py-1 text-xs font-bold">Sudah selesai — boleh latihan lagi</p>
        @endif
    </div>

    <div class="px-5 sm:px-7 py-5">
        <p class="text-[15px] leading-relaxed text-[#243447]">{{ $soal['cerita'] }}</p>
        <p class="mt-3 text-[15px] leading-relaxed text-[#243447]"><strong>Tugasmu:</strong> {{ $soal['tugas'] }}</p>
        @php $tabelSoal = \App\Support\LatihanSheetSoal::tabel($soal); @endphp
        @if($tabelSoal)
        <p class="mt-2 text-sm font-semibold text-[#5d6b7a]">Isi sel putih. Tulis rumus di sel kuning. Seret titik biru untuk menyalin rumus. Tabel geser ke samping →</p>
        @else
        <p class="mt-2 text-sm text-[#5d6b7a]">Ketuk sel target <strong class="text-[#173a63]">{{ $selTarget }}</strong>, lalu tulis rumusmu langsung di sel itu, seperti di spreadsheet sungguhan.</p>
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
            <span id="nama-sel-aktif" class="flex min-w-[52px] items-center justify-center rounded-md border border-[#d8d2c4] bg-white px-2 font-bold text-[#173a63]" aria-hidden="true">fx</span>
            <input id="rumus-fx-tabel" type="text" autocomplete="off" autocapitalize="characters" spellcheck="false"
                   placeholder="Ketuk sel target, rumus tampil di sini" aria-label="Bilah rumus sel terpilih"
                   class="min-h-[52px] w-full rounded-md border border-[#d8d2c4] bg-white px-4 text-base font-semibold text-[#173a63] focus:outline-none focus:ring-2 focus:ring-[#d9a441]">
        </div>
        <div class="mt-5 overflow-x-auto border border-[#d8d2c4] bg-white">
            <table class="border-collapse text-[15px]" aria-label="Tabel data soal">
                <thead>
                    <tr class="bg-[#173a63] text-white">
                        <th class="border border-[#d8d2c4] px-2 py-2 text-center text-xs w-10"></th>
                        @foreach($tabelSoal['kolom'] as $ki => $kolom)
                        <th class="border border-[#d8d2c4] px-3 py-2 text-left text-xs uppercase tracking-wide whitespace-nowrap">
                            {{ \App\Support\LatihanSheetSoal::hurufKolom($ki) }} · {{ $kolom['judul'] }}@php $jenisKolom = \App\Support\LatihanSheetSoal::jenisKolom($kolom); @endphp@if($jenisKolom === 'hitung' && $kolom['fungsi']) ({{ $kolom['fungsi'] }})@endif
                        </th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @foreach($tabelSoal['baris'] as $bi => $baris)
                    <tr>
                        <td class="border border-[#e3ddd0] px-2 py-2.5 text-center text-xs font-bold text-[#5d6b7a] bg-[#faf8f3]">{{ $bi + 2 }}</td>
                        @foreach($tabelSoal['kolom'] as $ki => $kolom)
                        @php $sel = \App\Support\LatihanSheetSoal::hurufKolom($ki) . ($bi + 2); $jenisSel = \App\Support\LatihanSheetSoal::jenisKolom($kolom); @endphp
                        @if($jenisSel === 'hitung')
                        <td class="sel-hitung relative border-2 border-[#d9a441] bg-[#fdf6e0] p-0 min-w-[120px]" data-sel="{{ $sel }}">
                            <input type="text" autocomplete="off" autocapitalize="characters" spellcheck="false"
                                   class="rumus-sel min-h-[56px] w-full bg-transparent px-3 pr-9 text-right text-base font-bold text-[#173a63] placeholder:text-xs placeholder:font-semibold placeholder:text-[#8a5708] focus:bg-white focus:outline-none"
                                   data-sel="{{ $sel }}" data-jenis="hitung" placeholder="Rumus"
                                   aria-label="Sel perhitungan {{ $sel }} kolom {{ $kolom['judul'] }}, tulis rumus di sini"
                                   value="{{ $jawabanTerakhir[$sel] ?? '' }}">
                            <span class="tampil-sel pointer-events-none absolute inset-0 hidden items-center justify-end bg-[#fdf6e0] px-3 pr-9 text-base font-bold text-[#173a63]" aria-hidden="true"></span>
                            <span class="tanda-sel pointer-events-none absolute left-1 top-1 text-sm font-bold" aria-hidden="true"></span>
                            <button type="button" class="pegangan-drag absolute bottom-0 right-0 flex h-9 w-9 touch-none items-end justify-end p-1" data-sel="{{ $sel }}" aria-label="Seret untuk menyalin rumus {{ $sel }} ke bawah atau ke samping"><span class="block h-4 w-4 rounded-sm border-2 border-white bg-[#173a63]"></span></button>
                        </td>
                        @elseif($jenisSel === 'isian')
                        <td class="relative border-2 border-[#173a63] bg-white p-0 min-w-[100px]" data-sel="{{ $sel }}">
                            <input type="text" autocomplete="off" spellcheck="false"
                                   class="rumus-sel min-h-[56px] w-full bg-transparent px-3 text-right text-base font-bold text-[#173a63] placeholder:text-xs placeholder:font-semibold placeholder:text-[#5d6b7a] focus:bg-blue-50 focus:outline-none"
                                   data-sel="{{ $sel }}" data-jenis="isian" placeholder="Isi"
                                   aria-label="Sel isian {{ $sel }} kolom {{ $kolom['judul'] }}"
                                   value="{{ $jawabanTerakhir[$sel] ?? '' }}">
                            <span class="tanda-sel pointer-events-none absolute left-1 top-1 text-sm font-bold" aria-hidden="true"></span>
                        </td>
                        @else
                        <td class="border border-[#e3ddd0] px-3 py-2.5 whitespace-nowrap {{ is_numeric($baris[$ki] ?? null) ? 'text-right font-semibold' : '' }}">{{ is_numeric($baris[$ki] ?? null) ? number_format($baris[$ki], fmod((float) $baris[$ki], 1.0) === 0.0 ? 0 : 2, ',', '.') : ($baris[$ki] ?? '') }}</td>
                        @endif
                        @endforeach
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <button type="button" id="btn-salin-bawah" class="mt-4 min-h-[56px] w-full rounded-md border-2 border-[#173a63] bg-white px-4 text-base font-bold text-[#173a63]">Salin Rumus ke Bawah</button>
        <div class="mt-3 grid grid-cols-2 gap-3">
            <button type="button" id="btn-cek-tabel" class="min-h-[56px] rounded-md bg-[#173a63] px-4 text-base font-bold text-white">Cek Jawaban</button>
            <button type="button" id="btn-reset-tabel" class="min-h-[56px] rounded-md border-2 border-[#173a63] bg-white px-4 text-base font-bold text-[#173a63]">Reset</button>
        </div>
        <button type="button" id="btn-petunjuk-tabel" class="mt-3 min-h-[52px] w-full rounded-md border border-[#d8d2c4] bg-white px-4 text-base font-semibold text-[#173a63]">Minta Petunjuk</button>
        <div id="umpan-balik-tabel" class="mt-5 hidden rounded-md border px-4 py-4 text-[15px]" role="status"></div>
        <div id="petunjuk-tabel" class="mt-4 hidden rounded-md border border-[#d8d2c4] bg-white px-4 py-4 text-[15px] text-[#243447]"></div>
        <div id="pembahasan-tabel" class="mt-4 hidden rounded-md border border-emerald-300 bg-emerald-50 px-4 py-4 text-[15px] text-emerald-950"></div>
        <a href="{{ url('/app/latihan-sheet/kelompok/' . \App\Support\LatihanSheetSoal::slugKelompok($soal['kelompok'])) }}"
           class="mt-7 flex min-h-[52px] items-center justify-center rounded-md border border-[#d8d2c4] bg-white px-4 font-bold text-[#173a63]">
            Kembali ke {{ $soal['kelompok'] }}
        </a>
        <script>
        (function () {
            var dataAwal = @json(\App\Support\LatihanSheetSoal::petaDataSaja($tabelSoal));
            var dataSel = Object.assign({}, dataAwal);
            var inputs = Array.prototype.slice.call(document.querySelectorAll('.rumus-sel'));
            var fx = document.getElementById('rumus-fx-tabel');
            var namaSel = document.getElementById('nama-sel-aktif');
            var umpan = document.getElementById('umpan-balik-tabel');
            var csrf = @json(csrf_token());
            var aktif = null;
            function format(v) {
                if (typeof v === 'number') return v.toLocaleString('id-ID', {maximumFractionDigits: 2});
                return String(v);
            }
            function nilaiRumus(rumus) {
                rumus = (rumus || '').trim();
                if (!rumus.startsWith('=')) return null;
                var s = rumus.slice(1).toUpperCase();
                try {
                    s = s.replace(/(SUM|AVERAGE|MAX|MIN|COUNT)\s*\(\s*([A-Z]+\d+)\s*:\s*([A-Z]+\d+)\s*\)/g, function (_, fn, a, b) {
                        var ka = a.replace(/\d+/, ''), kb = b.replace(/\d+/, '');
                        var r1 = +a.replace(/\D+/g, ''), r2 = +b.replace(/\D+/g, '');
                        var vals = [];
                        for (var k = ka.charCodeAt(0); k <= kb.charCodeAt(0); k++)
                            for (var r = r1; r <= r2; r++) {
                                var v = dataSel[String.fromCharCode(k) + r];
                                if (v !== undefined && !isNaN(v)) vals.push(v);
                            }
                        if (!vals.length) throw 0;
                        if (fn === 'SUM') return '(' + vals.join('+') + ')';
                        if (fn === 'AVERAGE') return '((' + vals.join('+') + ')/' + vals.length + ')';
                        if (fn === 'MAX') return Math.max.apply(null, vals);
                        if (fn === 'MIN') return Math.min.apply(null, vals);
                        return vals.length;
                    });
                    var m = s.match(/^IF\((.+?)(>=|<=|<>|>|<|=)(.+?),"([^"]*)","([^"]*)"\)$/);
                    if (m) {
                        var kiri = nilaiRumus('=' + m[1]), kanan = nilaiRumus('=' + m[3]);
                        if (kiri === null || kanan === null) return null;
                        var ok = m[2] === '>=' ? kiri >= kanan : m[2] === '<=' ? kiri <= kanan : m[2] === '<>' ? kiri !== kanan :
                            m[2] === '>' ? kiri > kanan : m[2] === '<' ? kiri < kanan : kiri === kanan;
                        return ok ? m[4] : m[5];
                    }
                    s = s.replace(/([A-Z]+\d+)/g, function (_, sel) {
                        if (dataSel[sel] === undefined) throw 0;
                        return '(' + dataSel[sel] + ')';
                    });
                    s = s.replace(/(\d+(?:[.,]\d+)?)%/g, '($1/100)').replace(/,/g, '.');
                    if (!/^[\d+\-*/(). ]+$/.test(s)) return null;
                    var hasil = Function('"use strict";return(' + s + ')')();
                    return (typeof hasil === 'number' && isFinite(hasil)) ? hasil : null;
                } catch (e) { return null; }
            }
            function tampil(input, v) {
                var span = input.parentElement.querySelector('.tampil-sel');
                if (!span) return;
                if (v === null || v === undefined || document.activeElement === input) {
                    span.className = 'tampil-sel pointer-events-none absolute inset-0 hidden items-center justify-end bg-[#fdf6e0] px-3 text-base font-bold text-[#173a63]';
                    return;
                }
                span.textContent = format(v);
                span.className = 'tampil-sel pointer-events-none absolute inset-0 flex items-center justify-end bg-[#fdf6e0] px-3 text-base font-bold text-[#173a63]';
            }
            function segarkanData() {
                dataSel = Object.assign({}, dataAwal);
                inputs.forEach(function (inp) {
                    var v = inp.value.trim();
                    if (inp.dataset.jenis === 'isian' && v !== '') {
                        var n = parseFloat(v.replace(/\./g, '').replace(',', '.'));
                        dataSel[inp.dataset.sel] = isNaN(n) ? v : n;
                    }
                });
                inputs.forEach(function (inp) {
                    if (inp.dataset.jenis === 'hitung') {
                        var h = nilaiRumus(inp.value);
                        if (h !== null) dataSel[inp.dataset.sel] = h;
                    }
                });
            }
            function geserRumus(rumus, dKolom, dBaris) {
                return rumus.replace(/(\$?)([A-Z]+)(\$?)(\d+)/g, function (m, dk, kolom, db, baris) {
                    var k = kolom.split('').reduce(function (n, c) { return n * 26 + c.charCodeAt(0) - 64; }, 0);
                    if (!dk) k += dKolom;
                    var r = +baris; if (!db) r += dBaris;
                    var h = ''; var n = k;
                    while (n > 0) { n--; h = String.fromCharCode(65 + n % 26) + h; n = Math.floor(n / 26); }
                    return dk + h + db + r;
                });
            }
            function alamat(sel) {
                var m = sel.match(/^([A-Z]+)(\d+)$/);
                return {k: m[1].split('').reduce(function (n, c) { return n * 26 + c.charCodeAt(0) - 64; }, 0), r: +m[2]};
            }
            function salinKe(sumber, tujuan) {
                if (!sumber.value.trim().startsWith('=')) return;
                var a = alamat(sumber.dataset.sel), b = alamat(tujuan.dataset.sel);
                tujuan.value = geserRumus(sumber.value.trim(), b.k - a.k, b.r - a.r);
                segarkanData(); tampil(tujuan, nilaiRumus(tujuan.value));
            }
            document.getElementById('btn-salin-bawah').addEventListener('click', function () {
                if (!aktif || aktif.dataset.jenis !== 'hitung' || !aktif.value.trim().startsWith('=')) {
                    umpan.textContent = 'Ketuk sel kuning yang sudah ada rumusnya, lalu tekan Salin Rumus ke Bawah.';
                    umpan.className = 'mt-5 rounded-md border border-amber-300 bg-amber-50 px-4 py-4 text-[15px] font-semibold text-amber-950';
                    return;
                }
                var a = alamat(aktif.dataset.sel);
                inputs.forEach(function (inp) {
                    var b = alamat(inp.dataset.sel);
                    if (inp !== aktif && inp.dataset.jenis === 'hitung' && b.k === a.k && b.r > a.r) salinKe(aktif, inp);
                });
            });
            segarkanData();
            document.querySelectorAll('.pegangan-drag').forEach(function (pegangan) {
                pegangan.addEventListener('pointerdown', function (e) {
                    e.preventDefault();
                    var sumber = inputs.filter(function (i) { return i.dataset.sel === pegangan.dataset.sel; })[0];
                    if (!sumber || !sumber.value.trim().startsWith('=')) return;
                    aktif = sumber; namaSel.textContent = sumber.dataset.sel; fx.value = sumber.value;
                    var a = alamat(sumber.dataset.sel), terpilih = [];
                    function gerak(ev) {
                        var el = document.elementFromPoint(ev.clientX, ev.clientY);
                        var td = el && el.closest ? el.closest('td[data-sel]') : null;
                        terpilih.forEach(function (t) { t.style.outline = ''; });
                        terpilih = [];
                        if (!td) return;
                        var b = alamat(td.dataset.sel);
                        var keBawah = Math.abs(b.r - a.r) >= Math.abs(b.k - a.k);
                        inputs.forEach(function (inp) {
                            var c = alamat(inp.dataset.sel);
                            var masuk = inp.dataset.jenis === 'hitung' && (keBawah
                                ? (c.k === a.k && c.r > a.r && c.r <= b.r)
                                : (c.r === a.r && c.k > a.k && c.k <= b.k));
                            if (masuk) { terpilih.push(inp); inp.parentElement.style.outline = '3px solid #173a63'; }
                        });
                    }
                    function lepas() {
                        document.removeEventListener('pointermove', gerak);
                        document.removeEventListener('pointerup', lepas);
                        terpilih.forEach(function (inp) { inp.parentElement.style.outline = ''; salinKe(sumber, inp); });
                    }
                    document.addEventListener('pointermove', gerak);
                    document.addEventListener('pointerup', lepas);
                });
            });
            inputs.forEach(function (input) {
                input.addEventListener('focus', function () {
                    aktif = input; namaSel.textContent = input.dataset.sel;
                    fx.value = input.value; tampil(input, null);
                });
                input.addEventListener('input', function () { fx.value = input.value; segarkanData(); });
                input.addEventListener('blur', function () { segarkanData(); if (input.dataset.jenis === 'hitung') tampil(input, nilaiRumus(input.value)); });
                input.addEventListener('keydown', function (e) { if (e.key === 'Enter') { e.preventDefault(); input.blur(); } });
                if (input.dataset.jenis === 'hitung') tampil(input, nilaiRumus(input.value));
            });
            fx.addEventListener('input', function () { if (aktif) aktif.value = fx.value; });
            fx.addEventListener('blur', function () { if (aktif) tampil(aktif, nilaiRumus(aktif.value)); });
            document.getElementById('btn-reset-tabel').addEventListener('click', function () {
                function segarkanData() {
                dataSel = Object.assign({}, dataAwal);
                inputs.forEach(function (inp) {
                    var v = inp.value.trim();
                    if (inp.dataset.jenis === 'isian' && v !== '') {
                        var n = parseFloat(v.replace(/\./g, '').replace(',', '.'));
                        dataSel[inp.dataset.sel] = isNaN(n) ? v : n;
                    }
                });
                inputs.forEach(function (inp) {
                    if (inp.dataset.jenis === 'hitung') {
                        var h = nilaiRumus(inp.value);
                        if (h !== null) dataSel[inp.dataset.sel] = h;
                    }
                });
            }
            function geserRumus(rumus, dKolom, dBaris) {
                return rumus.replace(/(\$?)([A-Z]+)(\$?)(\d+)/g, function (m, dk, kolom, db, baris) {
                    var k = kolom.split('').reduce(function (n, c) { return n * 26 + c.charCodeAt(0) - 64; }, 0);
                    if (!dk) k += dKolom;
                    var r = +baris; if (!db) r += dBaris;
                    var h = ''; var n = k;
                    while (n > 0) { n--; h = String.fromCharCode(65 + n % 26) + h; n = Math.floor(n / 26); }
                    return dk + h + db + r;
                });
            }
            function alamat(sel) {
                var m = sel.match(/^([A-Z]+)(\d+)$/);
                return {k: m[1].split('').reduce(function (n, c) { return n * 26 + c.charCodeAt(0) - 64; }, 0), r: +m[2]};
            }
            function salinKe(sumber, tujuan) {
                if (!sumber.value.trim().startsWith('=')) return;
                var a = alamat(sumber.dataset.sel), b = alamat(tujuan.dataset.sel);
                tujuan.value = geserRumus(sumber.value.trim(), b.k - a.k, b.r - a.r);
                segarkanData(); tampil(tujuan, nilaiRumus(tujuan.value));
            }
            document.getElementById('btn-salin-bawah').addEventListener('click', function () {
                if (!aktif || aktif.dataset.jenis !== 'hitung' || !aktif.value.trim().startsWith('=')) {
                    umpan.textContent = 'Ketuk sel kuning yang sudah ada rumusnya, lalu tekan Salin Rumus ke Bawah.';
                    umpan.className = 'mt-5 rounded-md border border-amber-300 bg-amber-50 px-4 py-4 text-[15px] font-semibold text-amber-950';
                    return;
                }
                var a = alamat(aktif.dataset.sel);
                inputs.forEach(function (inp) {
                    var b = alamat(inp.dataset.sel);
                    if (inp !== aktif && inp.dataset.jenis === 'hitung' && b.k === a.k && b.r > a.r) salinKe(aktif, inp);
                });
            });
            segarkanData();
            document.querySelectorAll('.pegangan-drag').forEach(function (pegangan) {
                pegangan.addEventListener('pointerdown', function (e) {
                    e.preventDefault();
                    var sumber = inputs.filter(function (i) { return i.dataset.sel === pegangan.dataset.sel; })[0];
                    if (!sumber || !sumber.value.trim().startsWith('=')) return;
                    aktif = sumber; namaSel.textContent = sumber.dataset.sel; fx.value = sumber.value;
                    var a = alamat(sumber.dataset.sel), terpilih = [];
                    function gerak(ev) {
                        var el = document.elementFromPoint(ev.clientX, ev.clientY);
                        var td = el && el.closest ? el.closest('td[data-sel]') : null;
                        terpilih.forEach(function (t) { t.style.outline = ''; });
                        terpilih = [];
                        if (!td) return;
                        var b = alamat(td.dataset.sel);
                        var keBawah = Math.abs(b.r - a.r) >= Math.abs(b.k - a.k);
                        inputs.forEach(function (inp) {
                            var c = alamat(inp.dataset.sel);
                            var masuk = inp.dataset.jenis === 'hitung' && (keBawah
                                ? (c.k === a.k && c.r > a.r && c.r <= b.r)
                                : (c.r === a.r && c.k > a.k && c.k <= b.k));
                            if (masuk) { terpilih.push(inp); inp.parentElement.style.outline = '3px solid #173a63'; }
                        });
                    }
                    function lepas() {
                        document.removeEventListener('pointermove', gerak);
                        document.removeEventListener('pointerup', lepas);
                        terpilih.forEach(function (inp) { inp.parentElement.style.outline = ''; salinKe(sumber, inp); });
                    }
                    document.addEventListener('pointermove', gerak);
                    document.addEventListener('pointerup', lepas);
                });
            });
            inputs.forEach(function (input) {
                    input.value = ''; tampil(input, null);
                    input.parentElement.querySelector('.tanda-sel').textContent = '';
                    input.parentElement.className = input.dataset.jenis === 'hitung'
                        ? 'sel-hitung relative border-2 border-[#d9a441] bg-[#fdf6e0] p-0 min-w-[120px]'
                        : 'relative border-2 border-[#173a63] bg-white p-0 min-w-[100px]';
                });
                fx.value = '';
                umpan.className = 'mt-5 hidden rounded-md border px-4 py-4 text-[15px]';
            });
            document.getElementById('btn-cek-tabel').addEventListener('click', function () {
                var btn = this; btn.disabled = true; btn.textContent = 'Memeriksa…';
                var rumusSel = {};
                function segarkanData() {
                dataSel = Object.assign({}, dataAwal);
                inputs.forEach(function (inp) {
                    var v = inp.value.trim();
                    if (inp.dataset.jenis === 'isian' && v !== '') {
                        var n = parseFloat(v.replace(/\./g, '').replace(',', '.'));
                        dataSel[inp.dataset.sel] = isNaN(n) ? v : n;
                    }
                });
                inputs.forEach(function (inp) {
                    if (inp.dataset.jenis === 'hitung') {
                        var h = nilaiRumus(inp.value);
                        if (h !== null) dataSel[inp.dataset.sel] = h;
                    }
                });
            }
            function geserRumus(rumus, dKolom, dBaris) {
                return rumus.replace(/(\$?)([A-Z]+)(\$?)(\d+)/g, function (m, dk, kolom, db, baris) {
                    var k = kolom.split('').reduce(function (n, c) { return n * 26 + c.charCodeAt(0) - 64; }, 0);
                    if (!dk) k += dKolom;
                    var r = +baris; if (!db) r += dBaris;
                    var h = ''; var n = k;
                    while (n > 0) { n--; h = String.fromCharCode(65 + n % 26) + h; n = Math.floor(n / 26); }
                    return dk + h + db + r;
                });
            }
            function alamat(sel) {
                var m = sel.match(/^([A-Z]+)(\d+)$/);
                return {k: m[1].split('').reduce(function (n, c) { return n * 26 + c.charCodeAt(0) - 64; }, 0), r: +m[2]};
            }
            function salinKe(sumber, tujuan) {
                if (!sumber.value.trim().startsWith('=')) return;
                var a = alamat(sumber.dataset.sel), b = alamat(tujuan.dataset.sel);
                tujuan.value = geserRumus(sumber.value.trim(), b.k - a.k, b.r - a.r);
                segarkanData(); tampil(tujuan, nilaiRumus(tujuan.value));
            }
            document.getElementById('btn-salin-bawah').addEventListener('click', function () {
                if (!aktif || aktif.dataset.jenis !== 'hitung' || !aktif.value.trim().startsWith('=')) {
                    umpan.textContent = 'Ketuk sel kuning yang sudah ada rumusnya, lalu tekan Salin Rumus ke Bawah.';
                    umpan.className = 'mt-5 rounded-md border border-amber-300 bg-amber-50 px-4 py-4 text-[15px] font-semibold text-amber-950';
                    return;
                }
                var a = alamat(aktif.dataset.sel);
                inputs.forEach(function (inp) {
                    var b = alamat(inp.dataset.sel);
                    if (inp !== aktif && inp.dataset.jenis === 'hitung' && b.k === a.k && b.r > a.r) salinKe(aktif, inp);
                });
            });
            segarkanData();
            document.querySelectorAll('.pegangan-drag').forEach(function (pegangan) {
                pegangan.addEventListener('pointerdown', function (e) {
                    e.preventDefault();
                    var sumber = inputs.filter(function (i) { return i.dataset.sel === pegangan.dataset.sel; })[0];
                    if (!sumber || !sumber.value.trim().startsWith('=')) return;
                    aktif = sumber; namaSel.textContent = sumber.dataset.sel; fx.value = sumber.value;
                    var a = alamat(sumber.dataset.sel), terpilih = [];
                    function gerak(ev) {
                        var el = document.elementFromPoint(ev.clientX, ev.clientY);
                        var td = el && el.closest ? el.closest('td[data-sel]') : null;
                        terpilih.forEach(function (t) { t.style.outline = ''; });
                        terpilih = [];
                        if (!td) return;
                        var b = alamat(td.dataset.sel);
                        var keBawah = Math.abs(b.r - a.r) >= Math.abs(b.k - a.k);
                        inputs.forEach(function (inp) {
                            var c = alamat(inp.dataset.sel);
                            var masuk = inp.dataset.jenis === 'hitung' && (keBawah
                                ? (c.k === a.k && c.r > a.r && c.r <= b.r)
                                : (c.r === a.r && c.k > a.k && c.k <= b.k));
                            if (masuk) { terpilih.push(inp); inp.parentElement.style.outline = '3px solid #173a63'; }
                        });
                    }
                    function lepas() {
                        document.removeEventListener('pointermove', gerak);
                        document.removeEventListener('pointerup', lepas);
                        terpilih.forEach(function (inp) { inp.parentElement.style.outline = ''; salinKe(sumber, inp); });
                    }
                    document.addEventListener('pointermove', gerak);
                    document.addEventListener('pointerup', lepas);
                });
            });
            inputs.forEach(function (input) { rumusSel[input.dataset.sel] = input.value; });
                fetch(@json(url('/app/latihan-sheet/' . $soal['kode'] . '/cek')), {
                    method: 'POST',
                    headers: {'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json'},
                    body: JSON.stringify({rumus_sel: rumusSel})
                }).then(function (r) { return r.json(); }).then(function (j) {
                    umpan.textContent = j.pesan || 'Terjadi kesalahan. Coba lagi.';
                    umpan.className = 'mt-5 rounded-md border px-4 py-4 text-[15px] font-semibold ' +
                        (j.benar ? 'border-emerald-300 bg-emerald-50 text-emerald-950'
                                 : 'border-amber-300 bg-amber-50 text-amber-950');
                    if (document.activeElement) document.activeElement.blur();
                    function segarkanData() {
                dataSel = Object.assign({}, dataAwal);
                inputs.forEach(function (inp) {
                    var v = inp.value.trim();
                    if (inp.dataset.jenis === 'isian' && v !== '') {
                        var n = parseFloat(v.replace(/\./g, '').replace(',', '.'));
                        dataSel[inp.dataset.sel] = isNaN(n) ? v : n;
                    }
                });
                inputs.forEach(function (inp) {
                    if (inp.dataset.jenis === 'hitung') {
                        var h = nilaiRumus(inp.value);
                        if (h !== null) dataSel[inp.dataset.sel] = h;
                    }
                });
            }
            function geserRumus(rumus, dKolom, dBaris) {
                return rumus.replace(/(\$?)([A-Z]+)(\$?)(\d+)/g, function (m, dk, kolom, db, baris) {
                    var k = kolom.split('').reduce(function (n, c) { return n * 26 + c.charCodeAt(0) - 64; }, 0);
                    if (!dk) k += dKolom;
                    var r = +baris; if (!db) r += dBaris;
                    var h = ''; var n = k;
                    while (n > 0) { n--; h = String.fromCharCode(65 + n % 26) + h; n = Math.floor(n / 26); }
                    return dk + h + db + r;
                });
            }
            function alamat(sel) {
                var m = sel.match(/^([A-Z]+)(\d+)$/);
                return {k: m[1].split('').reduce(function (n, c) { return n * 26 + c.charCodeAt(0) - 64; }, 0), r: +m[2]};
            }
            function salinKe(sumber, tujuan) {
                if (!sumber.value.trim().startsWith('=')) return;
                var a = alamat(sumber.dataset.sel), b = alamat(tujuan.dataset.sel);
                tujuan.value = geserRumus(sumber.value.trim(), b.k - a.k, b.r - a.r);
                segarkanData(); tampil(tujuan, nilaiRumus(tujuan.value));
            }
            document.getElementById('btn-salin-bawah').addEventListener('click', function () {
                if (!aktif || aktif.dataset.jenis !== 'hitung' || !aktif.value.trim().startsWith('=')) {
                    umpan.textContent = 'Ketuk sel kuning yang sudah ada rumusnya, lalu tekan Salin Rumus ke Bawah.';
                    umpan.className = 'mt-5 rounded-md border border-amber-300 bg-amber-50 px-4 py-4 text-[15px] font-semibold text-amber-950';
                    return;
                }
                var a = alamat(aktif.dataset.sel);
                inputs.forEach(function (inp) {
                    var b = alamat(inp.dataset.sel);
                    if (inp !== aktif && inp.dataset.jenis === 'hitung' && b.k === a.k && b.r > a.r) salinKe(aktif, inp);
                });
            });
            segarkanData();
            document.querySelectorAll('.pegangan-drag').forEach(function (pegangan) {
                pegangan.addEventListener('pointerdown', function (e) {
                    e.preventDefault();
                    var sumber = inputs.filter(function (i) { return i.dataset.sel === pegangan.dataset.sel; })[0];
                    if (!sumber || !sumber.value.trim().startsWith('=')) return;
                    aktif = sumber; namaSel.textContent = sumber.dataset.sel; fx.value = sumber.value;
                    var a = alamat(sumber.dataset.sel), terpilih = [];
                    function gerak(ev) {
                        var el = document.elementFromPoint(ev.clientX, ev.clientY);
                        var td = el && el.closest ? el.closest('td[data-sel]') : null;
                        terpilih.forEach(function (t) { t.style.outline = ''; });
                        terpilih = [];
                        if (!td) return;
                        var b = alamat(td.dataset.sel);
                        var keBawah = Math.abs(b.r - a.r) >= Math.abs(b.k - a.k);
                        inputs.forEach(function (inp) {
                            var c = alamat(inp.dataset.sel);
                            var masuk = inp.dataset.jenis === 'hitung' && (keBawah
                                ? (c.k === a.k && c.r > a.r && c.r <= b.r)
                                : (c.r === a.r && c.k > a.k && c.k <= b.k));
                            if (masuk) { terpilih.push(inp); inp.parentElement.style.outline = '3px solid #173a63'; }
                        });
                    }
                    function lepas() {
                        document.removeEventListener('pointermove', gerak);
                        document.removeEventListener('pointerup', lepas);
                        terpilih.forEach(function (inp) { inp.parentElement.style.outline = ''; salinKe(sumber, inp); });
                    }
                    document.addEventListener('pointermove', gerak);
                    document.addEventListener('pointerup', lepas);
                });
            });
            inputs.forEach(function (input) {
                        var h = (j.hasil_sel || {})[input.dataset.sel];
                        if (!h) return;
                        var tanda = input.parentElement.querySelector('.tanda-sel');
                        tanda.textContent = h.benar ? '✓' : '✗';
                        tanda.className = 'tanda-sel pointer-events-none absolute left-1 top-1 text-sm font-bold ' +
                            (h.benar ? 'text-emerald-700' : 'text-red-700');
                        input.parentElement.className = 'relative border-2 p-0 ' +
                            (input.dataset.jenis === 'hitung' ? 'min-w-[120px] ' : 'min-w-[100px] ') +
                            (h.benar ? 'border-emerald-600 bg-emerald-50' : 'border-red-600 bg-red-50');
                        if (input.dataset.jenis === 'hitung') tampil(input, h.hasil !== null && h.hasil !== undefined ? h.hasil : nilaiRumus(input.value));
                    });
                    if (j.benar && j.pembahasan) {
                        var p = document.getElementById('pembahasan-tabel');
                        p.innerHTML = '<strong>Pembahasan:</strong> ';
                        p.appendChild(document.createTextNode(j.pembahasan));
                        p.className = 'mt-4 rounded-md border border-emerald-300 bg-emerald-50 px-4 py-4 text-[15px] text-emerald-950';
                    }
                }).catch(function () {
                    umpan.textContent = 'Koneksi bermasalah. Coba lagi.';
                    umpan.className = 'mt-5 rounded-md border border-amber-300 bg-amber-50 px-4 py-4 text-[15px] font-semibold text-amber-950';
                }).finally(function () { btn.disabled = false; btn.textContent = 'Cek Jawaban'; });
            });
            document.getElementById('btn-petunjuk-tabel').addEventListener('click', function () {
                fetch(@json(url('/app/latihan-sheet/' . $soal['kode'] . '/petunjuk')), {
                    method: 'POST',
                    headers: {'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json'},
                    body: '{}'
                }).then(function (r) { return r.json(); }).then(function (j) {
                    var p = document.getElementById('petunjuk-tabel');
                    p.innerHTML = '<strong>Petunjuk ' + j.ke + ' dari ' + j.total + ':</strong> ';
                    p.appendChild(document.createTextNode(j.petunjuk || ''));
                    p.className = 'mt-4 rounded-md border border-[#d8d2c4] bg-white px-4 py-4 text-[15px] text-[#243447]';
                });
            });
        })();
        </script>
    </div>
</div>
        @else

        {{-- Bilah rumus fx: cermin rumus di sel target, seperti spreadsheet asli --}}
        <div class="mt-4 flex items-stretch gap-2">
            <span class="flex min-w-[52px] items-center justify-center rounded-md border border-[#d8d2c4] bg-white px-2 font-bold text-[#173a63]" aria-hidden="true">{{ $selTarget }}</span>
            <span class="flex items-center rounded-md border border-[#d8d2c4] bg-white px-3 font-bold text-[#173a63]" aria-hidden="true">fx</span>
            <input id="rumus-fx" type="text" inputmode="text" autocomplete="off" autocapitalize="characters"
                   spellcheck="false" placeholder="=SUM(B2:B5)" aria-label="Bilah rumus untuk sel {{ $selTarget }}"
                   value="{{ $progres->jawaban_terakhir ?? '' }}"
                   class="min-h-[52px] w-full rounded-md border border-[#d8d2c4] bg-white px-4 text-base font-semibold text-[#173a63] focus:outline-none focus:ring-2 focus:ring-[#d9a441]">
        </div>
        <p class="mt-2 text-sm text-[#5d6b7a]">Hasil sementara: <strong id="hasil-sementara" class="text-[#173a63]">—</strong></p>

        {{-- Tabel sheet sederhana, nyaman disentuh di HP --}}
        <div class="mt-5 overflow-x-auto border border-[#d8d2c4] bg-white">
            <table class="w-full border-collapse text-[15px]" aria-label="Tabel data soal">
                <thead>
                    <tr class="bg-[#173a63] text-white">
                        <th class="border border-[#d8d2c4] px-2 py-2 text-center text-xs w-10"></th>
                        <th class="border border-[#d8d2c4] px-3 py-2 text-left text-xs uppercase tracking-wide">A · {{ $soal['header'][0] }}</th>
                        <th class="border border-[#d8d2c4] px-3 py-2 text-right text-xs uppercase tracking-wide">B · {{ $soal['header'][1] }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($soal['data'] as $i => $baris)
                    <tr>
                        <td class="border border-[#e3ddd0] px-2 py-2.5 text-center text-xs font-bold text-[#5d6b7a] bg-[#faf8f3]">{{ $i + 2 }}</td>
                        <td class="border border-[#e3ddd0] px-3 py-2.5">{{ $baris[0] }}</td>
                        <td class="border border-[#e3ddd0] px-3 py-2.5 text-right font-semibold">{{ number_format($baris[1], 0, ',', '.') }}</td>
                    </tr>
                    @endforeach
                    <tr class="bg-[#fdf6e0]">
                        <td class="border border-[#e3ddd0] px-2 py-2.5 text-center text-xs font-bold text-[#8a5708]">{{ count($soal['data']) + 2 }}</td>
                        <td class="border border-[#e3ddd0] px-3 py-2.5 font-bold text-[#173a63]">{{ $soal['label_target'] }}</td>
                        <td class="relative border-2 border-[#d9a441] bg-[#fdf6e0] p-0">
                            <input id="rumus" type="text" inputmode="text" autocomplete="off" autocapitalize="characters"
                                   spellcheck="false" placeholder="Ketuk, tulis rumus"
                                   aria-label="Sel target {{ $selTarget }}, tulis rumus di sini"
                                   value="{{ $progres->jawaban_terakhir ?? '' }}"
                                   class="min-h-[56px] w-full bg-transparent px-3 text-right text-lg font-bold text-[#173a63] placeholder:text-sm placeholder:font-semibold placeholder:text-[#8a5708] focus:bg-white focus:outline-none">
                            <span id="sel-target-tampil" aria-hidden="true"
                                  class="pointer-events-none absolute inset-0 hidden items-center justify-end bg-[#fdf6e0] px-3 text-lg font-bold text-[#173a63]"></span>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div class="mt-5 grid grid-cols-2 gap-3">
            <button type="button" id="btn-cek"
                class="min-h-[56px] rounded-md bg-[#173a63] px-4 text-base font-bold text-white hover:bg-[#10294a] focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#8a5708]">
                Cek Jawaban
            </button>
            <button type="button" id="btn-reset"
                class="min-h-[56px] rounded-md border-2 border-[#173a63] bg-white px-4 text-base font-bold text-[#173a63] focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#8a5708]">
                Reset
            </button>
        </div>
        <button type="button" id="btn-petunjuk"
            class="mt-3 min-h-[52px] w-full rounded-md border border-[#d8d2c4] bg-white px-4 text-base font-semibold text-[#173a63] focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#8a5708]">
            Minta Petunjuk
        </button>

        <div id="umpan-balik" class="mt-5 hidden rounded-md border px-4 py-4 text-[15px]" role="status"></div>
        <div id="petunjuk" class="mt-4 hidden rounded-md border border-[#d8d2c4] bg-white px-4 py-4 text-[15px] text-[#243447]"></div>
        <div id="pembahasan" class="mt-4 hidden rounded-md border border-emerald-300 bg-emerald-50 px-4 py-4 text-[15px] text-emerald-950"></div>

        <a href="{{ url('/app/latihan-sheet/kelompok/' . \App\Support\LatihanSheetSoal::slugKelompok($soal['kelompok'])) }}"
           class="mt-7 flex min-h-[52px] items-center justify-center rounded-md border border-[#d8d2c4] bg-white px-4 font-bold text-[#173a63]">
            Kembali ke {{ $soal['kelompok'] }}
        </a>
    </div>
</div>

<script>
(function () {
    var dataSel = @json(\App\Support\LatihanSheetSoal::petaSel($soal));
    var input = document.getElementById('rumus');
    var fx = document.getElementById('rumus-fx');
    var tampil = document.getElementById('sel-target-tampil');
    var sementara = document.getElementById('hasil-sementara');
    var umpan = document.getElementById('umpan-balik');
    var csrf = @json(csrf_token());

    function format(v) {
        if (typeof v === 'number') return v.toLocaleString('id-ID', {maximumFractionDigits: 2});
        return String(v);
    }
    // Penilai pratinjau sederhana: fungsi dasar + alamat sel + hitungan.
    function nilaiRumus(rumus) {
        rumus = rumus.trim();
        if (!rumus.startsWith('=')) return null;
        var s = rumus.slice(1).toUpperCase();
        try {
            s = s.replace(/(SUM|AVERAGE|MAX|MIN|COUNT)\s*\(\s*([A-Z]+\d+)\s*:\s*([A-Z]+\d+)\s*\)/g, function (_, fn, a, b) {
                var kolom = a.replace(/\d+/, ''), r1 = +a.replace(/\D+/g, ''), r2 = +b.replace(/\D+/g, '');
                var vals = [];
                for (var r = r1; r <= r2; r++) if (dataSel[kolom + r] !== undefined) vals.push(dataSel[kolom + r]);
                if (!vals.length) throw 0;
                if (fn === 'SUM') return '(' + vals.join('+') + ')';
                if (fn === 'AVERAGE') return '((' + vals.join('+') + ')/' + vals.length + ')';
                if (fn === 'MAX') return Math.max.apply(null, vals);
                if (fn === 'MIN') return Math.min.apply(null, vals);
                return vals.length;
            });
            s = s.replace(/COUNTIF\(([A-Z]+\d+):([A-Z]+\d+),"(>=|<=|<>|>|<|=)(-?[\d.,]+)"\)/g, function (_, a, b, op, batas) {
                var kolom = a.replace(/\d+/, ''), r1 = +a.replace(/\D+/g, ''), r2 = +b.replace(/\D+/g, '');
                var n = 0; batas = parseFloat(batas.replace(',', '.'));
                for (var r = r1; r <= r2; r++) {
                    var v = dataSel[kolom + r]; if (v === undefined) continue;
                    if (op === '>=' ? v >= batas : op === '<=' ? v <= batas : op === '<>' ? v !== batas :
                        op === '>' ? v > batas : op === '<' ? v < batas : v === batas) n++;
                }
                return n;
            });
            var m = s.match(/^IF\((.+?)(>=|<=|<>|>|<|=)(.+?),"([^"]*)","([^"]*)"\)$/);
            if (m) {
                var kiri = nilaiRumus('=' + m[1]), kanan = nilaiRumus('=' + m[3]);
                if (kiri === null || kanan === null) return null;
                var ok = m[2] === '>=' ? kiri >= kanan : m[2] === '<=' ? kiri <= kanan : m[2] === '<>' ? kiri !== kanan :
                    m[2] === '>' ? kiri > kanan : m[2] === '<' ? kiri < kanan : kiri === kanan;
                return ok ? m[4] : m[5];
            }
            s = s.replace(/([A-Z]+\d+)/g, function (_, sel) {
                if (dataSel[sel] === undefined) throw 0;
                return '(' + dataSel[sel] + ')';
            });
            s = s.replace(/(\d+(?:[.,]\d+)?)%/g, '($1/100)').replace(/,/g, '.');
            if (!/^[\d+\-*/(). ]+$/.test(s)) return null;
            var hasil = Function('"use strict";return(' + s + ')')();
            return (typeof hasil === 'number' && isFinite(hasil)) ? hasil : null;
        } catch (e) { return null; }
    }
    // Seperti spreadsheet asli: saat sel diedit, sel menampilkan rumus;
    // saat tidak diedit, sel menampilkan hasil jumlahnya (bukan tanda tanya).
    // Bilah fx selalu mencerminkan rumus.
    function tampilHasil(v) {
        if (v === null || v === undefined || document.activeElement === input) {
            tampil.className = 'pointer-events-none absolute inset-0 hidden items-center justify-end bg-[#fdf6e0] px-3 text-lg font-bold text-[#173a63]';
            return;
        }
        tampil.textContent = format(v);
        tampil.className = 'pointer-events-none absolute inset-0 flex items-center justify-end bg-[#fdf6e0] px-3 text-lg font-bold text-[#173a63]';
    }
    function pratinjau() {
        var v = nilaiRumus(input.value);
        sementara.textContent = v === null ? '—' : format(v);
        tampilHasil(v);
        return v;
    }
    input.addEventListener('input', function () { fx.value = input.value; pratinjau(); });
    fx.addEventListener('input', function () { input.value = fx.value; pratinjau(); });
    input.addEventListener('focus', function () { tampilHasil(null); });
    input.addEventListener('blur', pratinjau);
    input.addEventListener('keydown', function (e) {
        if (e.key === 'Enter') { e.preventDefault(); input.blur(); }
    });
    fx.addEventListener('keydown', function (e) {
        if (e.key === 'Enter') { e.preventDefault(); fx.blur(); pratinjau(); }
    });
    pratinjau();

    document.getElementById('btn-reset').addEventListener('click', function () {
        input.value = ''; fx.value = ''; pratinjau(); input.focus();
        umpan.className = 'mt-5 hidden rounded-md border px-4 py-4 text-[15px]';
    });

    document.getElementById('btn-cek').addEventListener('click', function () {
        var btn = this; btn.disabled = true; btn.textContent = 'Memeriksa…';
        fetch(@json(url('/app/latihan-sheet/' . $soal['kode'] . '/cek')), {
            method: 'POST',
            headers: {'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json'},
            body: JSON.stringify({rumus: input.value})
        }).then(function (r) { return r.json(); }).then(function (j) {
            umpan.textContent = j.pesan || 'Terjadi kesalahan. Coba lagi.';
            umpan.className = 'mt-5 rounded-md border px-4 py-4 text-[15px] font-semibold ' +
                (j.benar ? 'border-emerald-300 bg-emerald-50 text-emerald-950'
                         : 'border-amber-300 bg-amber-50 text-amber-950');
            if (j.benar) {
                // Jawaban benar: sel target menampilkan jumlahnya, rumus tetap di bilah fx.
                if (document.activeElement) document.activeElement.blur();
                tampilHasil(j.hasil !== undefined ? j.hasil : nilaiRumus(input.value));
                sementara.textContent = j.hasil !== undefined ? format(j.hasil) : sementara.textContent;
            }
            if (j.benar && j.pembahasan) {
                var p = document.getElementById('pembahasan');
                p.innerHTML = '<strong>Pembahasan:</strong> ';
                p.appendChild(document.createTextNode(j.pembahasan));
                p.className = 'mt-4 rounded-md border border-emerald-300 bg-emerald-50 px-4 py-4 text-[15px] text-emerald-950';
            }
        }).catch(function () {
            umpan.textContent = 'Koneksi bermasalah. Coba lagi.';
            umpan.className = 'mt-5 rounded-md border border-amber-300 bg-amber-50 px-4 py-4 text-[15px] font-semibold text-amber-950';
        }).finally(function () { btn.disabled = false; btn.textContent = 'Cek Jawaban'; });
    });

    document.getElementById('btn-petunjuk').addEventListener('click', function () {
        fetch(@json(url('/app/latihan-sheet/' . $soal['kode'] . '/petunjuk')), {
            method: 'POST',
            headers: {'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json'},
            body: '{}'
        }).then(function (r) { return r.json(); }).then(function (j) {
            var p = document.getElementById('petunjuk');
            p.innerHTML = '<strong>Petunjuk ' + j.ke + ' dari ' + j.total + ':</strong> ';
            p.appendChild(document.createTextNode(j.petunjuk || ''));
            p.className = 'mt-4 rounded-md border border-[#d8d2c4] bg-white px-4 py-4 text-[15px] text-[#243447]';
        });
    });
})();
</script>
        @endif
@endsection
