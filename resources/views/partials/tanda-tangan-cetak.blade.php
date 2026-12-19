{{-- Blok tanda tangan guru, hanya tampil saat cetak. --}}
<div class="print-only sp-ttd">
    <table>
        <tr>
            <td class="sp-ttd-kosong"></td>
            <td class="sp-ttd-isi">
                {{ now()->translatedFormat('d F Y') }}<br>
                Guru Mata Pelajaran Informatika,
                <div class="sp-ttd-ruang"></div>
                <div class="sp-ttd-nama">{{ auth()->user()->name ?? 'Guru' }}</div>
            </td>
        </tr>
    </table>
</div>
