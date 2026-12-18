{{-- Input filter bulan / rentang tanggal untuk form laporan GET. --}}
<div class="grid grid-cols-1 sm:grid-cols-3 gap-2">
    <div>
        <label for="f-bulan" class="block text-[11px] font-semibold text-slate-500 mb-1">Bulan</label>
        <input id="f-bulan" type="month" name="bulan" value="{{ request('bulan') }}" class="input-compact bg-slate-50 w-full">
    </div>
    <div>
        <label for="f-tanggal-mulai" class="block text-[11px] font-semibold text-slate-500 mb-1">Dari tanggal</label>
        <input id="f-tanggal-mulai" type="date" name="tanggal_mulai" value="{{ request('tanggal_mulai') }}" class="input-compact bg-slate-50 w-full">
    </div>
    <div>
        <label for="f-tanggal-selesai" class="block text-[11px] font-semibold text-slate-500 mb-1">Sampai tanggal</label>
        <input id="f-tanggal-selesai" type="date" name="tanggal_selesai" value="{{ request('tanggal_selesai') }}" class="input-compact bg-slate-50 w-full">
    </div>
</div>
<p class="text-[11px] text-slate-400 mt-1">Isi bulan saja untuk laporan bulanan, atau rentang tanggal untuk potongan khusus. Rentang tanggal didahulukan bila keduanya diisi.</p>
