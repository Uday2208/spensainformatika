{{-- Kop resmi laporan, hanya tampil saat cetak. Variabel: $judulLaporan, $barisKop (array), $periodeLabel, $rentangLabel --}}
<div class="print-only sp-kop">
    <div class="sp-kop-nama">{{ $app_settings['app_name'] ?? 'SPENSA' }}</div>
    @if(!empty($app_settings['app_subname']))
        <div class="sp-kop-kecil">{{ $app_settings['app_subname'] }}</div>
    @endif
    <div class="sp-kop-garis"></div>
    <div class="sp-kop-judul">{{ $judulLaporan ?? 'Laporan' }}</div>
    @foreach(($barisKop ?? []) as $baris)
        <div class="sp-kop-kecil">{{ $baris }}</div>
    @endforeach
    @if(!empty($periodeLabel))
        <div class="sp-kop-kecil">Tahun Ajaran / Periode: {{ $periodeLabel }}</div>
    @endif
    @if(!empty($rentangLabel))
        <div class="sp-kop-kecil">Rentang: {{ $rentangLabel }}</div>
    @endif
    <div class="sp-kop-kecil">Mata Pelajaran: Informatika &middot; Dicetak: {{ now()->translatedFormat('d F Y') }}</div>
</div>
