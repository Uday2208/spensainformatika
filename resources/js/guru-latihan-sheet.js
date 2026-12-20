function spInitLatihanGuru() {
// Editor Latihan Sheet guru. Dipindah dari Blade guru/latihan-sheet
// (anti-slop tahap 20); data awal lewat #latihan-guru-config (JSON).
(function(){
  var wadah=document.getElementById('baris-data'); if(!wadah) return;
  function ikat(btn){btn.addEventListener('click',function(){var item=btn.closest('.baris-data-item'); if(wadah.children.length>1) item.remove();});}
  wadah.querySelectorAll('.hapus-baris').forEach(ikat);
  document.getElementById('tambah-baris').addEventListener('click',function(){
    if(wadah.children.length>=12) return;
    var div=document.createElement('div'); div.className='baris-data-item grid grid-cols-[1fr_1fr_auto] gap-2';
    div.innerHTML='<input name="data_keterangan[]" maxlength="80" class="min-h-[48px] rounded-md border border-[#CBD8C4] px-3" placeholder="Keterangan"><input name="data_nilai[]" maxlength="40" class="min-h-[48px] rounded-md border border-[#CBD8C4] px-3" placeholder="Nilai"><button type="button" class="hapus-baris min-h-[48px] rounded-md border-2 border-red-700 px-3 font-bold text-red-700 bg-white">Hapus</button>';
    wadah.appendChild(div); ikat(div.querySelector('.hapus-baris'));
  });
})();

(function(){
  var mode=document.getElementById('mode-tabel'); if(!mode) return;
  var editor=document.getElementById('editor-tabel');
  var lama=document.getElementById('bidang-lama');
  var kepala=document.getElementById('kepala-tabel');
  var grupKolom=document.getElementById('kolom-tabel');
  var badan=document.getElementById('badan-tabel');
  var cfg=JSON.parse(document.getElementById('latihan-guru-config').textContent);
  var kolom=cfg.kolomAwal;
  var baris=cfg.barisAwal;
  var fungsiPilihan=['','SUM','AVERAGE','MAX','MIN','COUNT','COUNTIF','IF'];
  function huruf(i){return String.fromCharCode(65+i);}
  function esc(v){return String(v===null||v===undefined?'':v).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/"/g,'&quot;');}
  function baca(){
    kolom=Array.prototype.map.call(Array.prototype.slice.call(kepala.children,1,-1),function(th,i){
      return {judul:th.querySelector('.k-judul').value,
        jenis:th.querySelector('.k-jenis').value,
        fungsi:th.querySelector('.k-fungsi').value,
        rumus:th.querySelector('.k-rumus').value,
        lebar:th.querySelector('.k-lebar')?th.querySelector('.k-lebar').value:'otomatis'};
    });
    baris=Array.prototype.map.call(badan.children,function(tr){
      return Array.prototype.map.call(tr.querySelectorAll('.sel-data'),function(inp){return inp.value;});
    });
  }
  // Lebar kolom mengikuti judul: isi sel tidak melebihi karakter judul.
  function lebarKolom(k){
    if(k.lebar==='sempit') return 84;
    if(k.lebar==='sedang') return 128;
    if(k.lebar==='lebar') return 180;
    var n=String(k.judul||'').trim().length;
    return Math.max(104,Math.min(220,n*8+36));
  }
  function render(){
    // Kolom nama (pertama) tanpa lebar tetap: fleksibel mengikuti sisa.
    if(grupKolom){
      grupKolom.innerHTML='<col><col>'+kolom.slice(1).map(function(){return '<col>';}).join('')+'<col>';
      grupKolom.children[0].style.width='40px';
      kolom.slice(1).forEach(function(k,i){ grupKolom.children[i+2].style.width=lebarKolom(k)+'px'; });
      grupKolom.children[grupKolom.children.length-1].style.width='76px';
    }
    var tabelEditor=document.getElementById('tabel-editor');
    if(tabelEditor) tabelEditor.style.minWidth=(40+140+76+kolom.slice(1).reduce(function(a,k){return a+lebarKolom(k);},0))+'px';
    kepala.innerHTML='<th class="border border-[#CBD8C4] px-2 py-2 w-10"></th>'+kolom.map(function(k,i){
      var opsi=fungsiPilihan.map(function(f){
        return '<option value="'+f+'"'+(k.fungsi===f?' selected':'')+'>'+(f||'Tanpa fungsi wajib')+'</option>';
      }).join('');
      return '<th class="border border-[#CBD8C4] p-2 align-top text-left">'
        +'<span class="block text-[11px] font-bold uppercase tracking-wide text-blue-200">Kolom '+huruf(i)+'</span>'
        +'<input name="kolom_judul[]" value="'+esc(k.judul)+'" maxlength="80" aria-label="Judul kolom '+huruf(i)+'" class="k-judul mt-1 min-h-[44px] w-full min-w-0 rounded-sm border border-[#CBD8C4] bg-white px-2 font-bold text-[#17663B]">'
        +'<select name="kolom_jenis[]" aria-label="Jenis kolom '+huruf(i)+'" class="k-jenis mt-2 min-h-[48px] w-full min-w-0 rounded-sm border-2 border-[#E8C547] bg-white px-2 font-bold text-[#17663B]">'
        +'<option value="data"'+((k.jenis||(k.target?'hitung':'data'))==='data'?' selected':'')+'>Data (terisi guru)</option>'
        +'<option value="isian"'+(k.jenis==='isian'?' selected':'')+'>Isian Siswa</option>'
        +'<option value="hitung"'+((k.jenis||(k.target?'hitung':'data'))==='hitung'?' selected':'')+'>Perhitungan (rumus)</option></select>'
        +'<select name="kolom_fungsi[]" aria-label="Fungsi wajib kolom '+huruf(i)+'" class="k-fungsi mt-1 min-h-[44px] w-full min-w-0 rounded-sm border border-[#CBD8C4] bg-white px-2 text-[#17663B] '+((k.jenis||(k.target?'hitung':'data'))==='hitung'?'':'hidden')+'">'+opsi+'</select>'
        +'<input name="kolom_rumus[]" value="'+esc(k.rumus)+'" maxlength="200" placeholder="Rumus contoh, mis. =SUM(B2:D2)" aria-label="Rumus contoh kolom '+huruf(i)+'" class="k-rumus mt-1 min-h-[44px] w-full min-w-0 rounded-sm border border-[#CBD8C4] bg-white px-2 font-mono text-[#17663B] '+((k.jenis||(k.target?'hitung':'data'))==='hitung'?'':'hidden')+'">'
        +(i===0
          ? '<input type="hidden" name="kolom_lebar[]" value="otomatis"><span class="mt-2 block text-[11px] font-bold text-blue-200">Lebar fleksibel</span>'
          : '<select name="kolom_lebar[]" aria-label="Lebar kolom '+huruf(i)+'" class="k-lebar mt-2 min-h-[44px] w-full min-w-0 rounded-sm border border-[#CBD8C4] bg-white px-2 font-bold text-[#17663B]">'
            +['otomatis','sempit','sedang','lebar'].map(function(l){
              var label={otomatis:'Lebar otomatis',sempit:'Sempit',sedang:'Sedang',lebar:'Lebar'}[l];
              return '<option value="'+l+'"'+((k.lebar||'otomatis')===l?' selected':'')+'>'+label+'</option>';
            }).join('')+'</select>')
        +'<button type="button" class="hapus-kolom mt-2 min-h-[40px] rounded-sm border border-white px-3 text-sm font-bold text-white" data-i="'+i+'">Hapus</button>'
        +'</th>';
    }).join('')+'<th class="border border-[#CBD8C4] px-2 py-2"></th>';
    badan.innerHTML=baris.map(function(r,bi){
      return '<tr><td class="border border-[#DDE4D6] bg-[#FFFBE8] px-2 py-1 text-center text-xs font-bold text-[#52665A]">'+(bi+2)+'</td>'
        +kolom.map(function(k,ki){
          var jenis=k.jenis||(k.target?'hitung':'data');
          if(jenis==='hitung') return '<td class="border-2 border-[#E8C547] bg-[#FFF8D6] px-2 py-2 text-center text-xs font-bold text-[#A84B0B]">rumus siswa'
            +'<input type="hidden" class="sel-data" name="sel_data['+bi+']['+ki+']" value=""></td>';
          return '<td class="border border-[#DDE4D6] p-1 '+(jenis==='isian'?'bg-blue-50':'')+'"><input name="sel_data['+bi+']['+ki+']" value="'+esc(r[ki])+'" maxlength="80" placeholder="'+(jenis==='isian'?'Kunci isian':'Data')+'" aria-label="'+(jenis==='isian'?'Kunci isian':'Data')+' baris '+(bi+2)+' kolom '+huruf(ki)+'" class="sel-data min-h-[48px] w-full min-w-0 rounded-sm border border-[#CBD8C4] px-2"></td>';
        }).join('')
        +'<td class="border border-[#DDE4D6] p-1"><button type="button" class="hapus-baris-tabel min-h-[40px] rounded-sm border-2 border-red-700 px-3 text-sm font-bold text-red-700 bg-white" data-i="'+bi+'">Hapus</button></td></tr>';
    }).join('');
    kepala.querySelectorAll('.k-judul').forEach(function(inp,i){
      inp.addEventListener('input',function(){
        if(i===0) return;
        var sel=kepala.children[i+1].querySelector('.k-lebar');
        if(sel&&sel.value!=='otomatis') return;
        if(grupKolom&&grupKolom.children[i+1]) grupKolom.children[i+1].style.width=lebarKolom({judul:inp.value})+'px';
      });
    });
    kepala.querySelectorAll('.k-lebar').forEach(function(sel){
      sel.addEventListener('change',function(){ baca(); render(); });
    });
    kepala.querySelectorAll('.k-jenis').forEach(function(sel){
      sel.addEventListener('change',function(){ baca(); render(); });
    });
    kepala.querySelectorAll('.hapus-kolom').forEach(function(btn){
      btn.addEventListener('click',function(){
        if(kolom.length<=2) return; baca();
        var i=+btn.dataset.i; kolom.splice(i,1);
        baris=baris.map(function(r){ r.splice(i,1); return r; }); render();
      });
    });
    badan.querySelectorAll('.hapus-baris-tabel').forEach(function(btn){
      btn.addEventListener('click',function(){
        if(baris.length<=1) return; baca(); baris.splice(+btn.dataset.i,1); render();
      });
    });
  }
  function terapkanMode(){
    editor.classList.toggle('hidden',!mode.checked);
    lama.classList.toggle('hidden',mode.checked);
    lama.querySelectorAll('input,select,textarea').forEach(function(el){ el.disabled=mode.checked; });
  }
  mode.addEventListener('change',terapkanMode);
  document.getElementById('tambah-kolom').addEventListener('click',function(){
    if(kolom.length>=8) return; baca();
    kolom.push({judul:'Kolom Baru',jenis:'data',fungsi:'',rumus:''});
    baris=baris.map(function(r){ r.push(''); return r; }); render();
  });
  document.getElementById('tambah-baris-tabel').addEventListener('click',function(){
    if(baris.length>=15) return; baca();
    baris.push(kolom.map(function(){return '';})); render();
  });
  render(); terapkanMode();
})();


}
document.addEventListener('DOMContentLoaded', spInitLatihanGuru);
document.addEventListener('spensa:halaman', spInitLatihanGuru);
