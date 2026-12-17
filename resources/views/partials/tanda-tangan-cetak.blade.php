{{-- Blok tanda tangan guru, hanya tampil saat cetak. --}}
<div class="print-only" style="margin-top:36px;">
    <table style="width:100%; border:none !important;">
        <tr>
            <td style="border:none !important; width:60%;"></td>
            <td style="border:none !important; text-align:left; font-size:11pt;">
                {{ now()->translatedFormat('d F Y') }}<br>
                Guru Mata Pelajaran Informatika,
                <div style="height:72px;"></div>
                <div style="font-weight:700; text-decoration:underline;">{{ auth()->user()->name ?? 'Guru' }}</div>
            </td>
        </tr>
    </table>
</div>
