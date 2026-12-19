{{-- Kop resmi laporan, hanya tampil saat cetak. Variabel: $judulLaporan, $barisKop (array), $periodeLabel, $rentangLabel --}}
<div class="print-only" style="text-align:center; margin-bottom:14px;">
    <div style="font-size:16pt; font-weight:800; letter-spacing:.02em; text-transform:uppercase;">{{ $app_settings['app_name'] ?? 'SPENSA' }}</div>
    @if(!empty($app_settings['app_subname']))
        <div style="font-size:10pt;">{{ $app_settings['app_subname'] }}</div>
    @endif
    <div style="border-bottom:3px double #17663B; margin:8px 0 12px;"></div>
    <div style="font-size:13pt; font-weight:800; text-transform:uppercase;">{{ $judulLaporan ?? 'Laporan' }}</div>
    @foreach(($barisKop ?? []) as $baris)
        <div style="font-size:10pt;">{{ $baris }}</div>
    @endforeach
    @if(!empty($periodeLabel))
        <div style="font-size:10pt;">Tahun Ajaran / Periode: {{ $periodeLabel }}</div>
    @endif
    @if(!empty($rentangLabel))
        <div style="font-size:10pt;">Rentang: {{ $rentangLabel }}</div>
    @endif
    <div style="font-size:10pt;">Mata Pelajaran: Informatika &middot; Dicetak: {{ now()->translatedFormat('d F Y') }}</div>
</div>
