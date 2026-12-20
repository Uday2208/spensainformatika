// Excel Mini persis simulasi Ajeng v8 (excel-mini-v8.html): tampilan, mesin,
// dan interaksi sama. Adaptasi hanya: data awal dari soal database, sel aktif
// awal = sel target soal, Cek Jawaban + petunjuk terhubung ke server.
function spInitLatihanSheet(){
 const root=document.getElementById('latihan-sheet');
 if(!root||root.dataset.siap)return; root.dataset.siap='1';
 const tabelAwal=JSON.parse(root.dataset.tabel||'[]');
 const adaSoal=root.dataset.soal==='1';
 let COLS=['A','B','C','D','E'],ROWS=12;
 const lebarTabel=Math.max(0,...tabelAwal.map(r=>r.length));
 if(adaSoal){
  // Soal: baris/kolom persis tabel soal, tanpa sisa dan tanpa tambah.
  const target=root.dataset.target||'A1';
  const kolomTarget=target.charCodeAt(0)-64, barisTarget=parseInt(target.slice(1),10)||1;
  const jumlahKolom=Math.max(lebarTabel,kolomTarget,1);
  COLS=Array.from({length:jumlahKolom},(_,i)=>String.fromCharCode(65+i));
  ROWS=Math.max(tabelAwal.length,barisTarget,1);
 }else{
  while(COLS.length<lebarTabel)COLS.push(String.fromCharCode(65+COLS.length));
  ROWS=Math.max(12,tabelAwal.length);
 }
 const FUNGSI=['SUM','AVERAGE','MAX','MIN','COUNT','IF','SQRT','ABS','ROUND','POWER','MOD','INT','PRODUCT'];
 let data={},aktif=root.dataset.target||'D2',sedangEdit=false,pilihAwal=false;
 const contoh={A1:'Menu',B1:'Penjualan (Rp)',C1:'Diskon',D1:'Harga',A2:'Nasi bungkus',B2:'120000',C2:'10%',A3:'Mie goreng',B3:'85000',C3:'10%',A4:'Es teh',B4:'40000',C4:'10%',A5:'Gorengan',B5:'55000',C5:'10%',A6:'Total penjualan'};
 const dataSoal={};
 tabelAwal.forEach((r,ri)=>r.forEach((v,ci)=>{if(v!==''&&v!==null)dataSoal[String.fromCharCode(65+ci)+(ri+1)]=String(v)}));
 const $=id=>document.getElementById(id),f=$('formula');
 function pa(a){const m=a.match(/^([A-Z])(\d+)$/);return{c:COLS.indexOf(m[1]),r:+m[2]}}
 function nilai(a,seen){seen=seen||new Set();if(seen.has(a))throw Error('Rumus berputar.');seen.add(a);const raw=(data[a]||'').trim();if(!raw)return 0;if(raw[0]==='=')return hitung(raw.slice(1),seen);if(/^-?[0-9.,]+%$/.test(raw))return Number(raw.slice(0,-1).replace(',','.'))/100;const n=Number(raw.replace(/\./g,''));return isNaN(n)?raw:n}
 function hitung(expr,seen){expr=expr.trim();
  let fn=expr.match(new RegExp('^('+FUNGSI.join('|')+')\\((.*)\\)$','i'));
  if(fn){let d=0,utuh=true;for(let k=expr.indexOf('(');k<expr.length;k++){if(expr[k]==='(')d++;if(expr[k]===')')d--;if(d===0&&k<expr.length-1){utuh=false;break}}if(!utuh)fn=null}
  if(fn){const nama=fn[1].toUpperCase(),isi=fn[2],bagian=isi.split(';');
   if(nama==='IF'){if(bagian.length!==3)throw Error('IF butuh syarat;nilai benar;nilai salah.');const s=hitung(bagian[0],new Set(seen));let v=bagian[s?1:2].trim();return /^".*"$/.test(v)?v.slice(1,-1):hitung(v,new Set(seen))}
   if(nama==='SQRT')return Math.sqrt(hitung(isi,new Set(seen)));
   if(nama==='ABS')return Math.abs(hitung(isi,new Set(seen)));
   if(nama==='INT')return Math.floor(hitung(isi,new Set(seen)));
   if(nama==='ROUND'){const d=bagian[1]?hitung(bagian[1],new Set(seen)):0,k=10**d;return Math.round(hitung(bagian[0],new Set(seen))*k)/k}
   if(nama==='POWER')return hitung(bagian[0],new Set(seen))**hitung(bagian[1],new Set(seen));
   if(nama==='MOD'){const b=hitung(bagian[1],new Set(seen));if(!b)throw Error('Tidak bisa membagi dengan nol.');return hitung(bagian[0],new Set(seen))%b}
   let vals=[];bagian.forEach(p=>{p=p.trim();const rg=p.match(/^([A-Z]\d+):([A-Z]\d+)$/i);
    if(rg){const x=pa(rg[1].toUpperCase()),y=pa(rg[2].toUpperCase());for(let c=Math.min(x.c,y.c);c<=Math.max(x.c,y.c);c++)for(let r=Math.min(x.r,y.r);r<=Math.max(x.r,y.r);r++){const v=nilai(COLS[c]+r,new Set(seen));if(typeof v==='number')vals.push(v)}}
    else{const v=hitung(p,new Set(seen));if(typeof v==='number')vals.push(v)}});
   if(!vals.length)throw Error('Rentang kosong.');
   return {SUM:vals.reduce((a,b)=>a+b,0),AVERAGE:vals.reduce((a,b)=>a+b,0)/vals.length,MAX:Math.max(...vals),MIN:Math.min(...vals),COUNT:vals.length,PRODUCT:vals.reduce((a,b)=>a*b,1)}[nama]}
  const cmp=expr.match(/^(.+?)(>=|<=|<>|>|<|=)(.+)$/);
  if(cmp&&!/^[A-Z]\d+$/i.test(expr)){const l=hitung(cmp[1],new Set(seen)),r=hitung(cmp[3],new Set(seen));return{'>':l>r,'<':l<r,'>=':l>=r,'<=':l<=r,'<>':l!==r,'=':l===r}[cmp[2]]}
  if(/^[A-Z]\d+$/i.test(expr)){const v=nilai(expr.toUpperCase(),seen);return typeof v==='number'?v:0}
  if(/^".*"$/.test(expr))return expr.slice(1,-1);
  return aritmatika(expr,seen)}
 function aritmatika(expr,seen){
  const token=[];let i=0;
  while(i<expr.length){const ch=expr[i];
   if(ch===' '){i++;continue}
   const fnc=expr.slice(i).match(new RegExp('^('+FUNGSI.join('|')+')\\(','i'));
   if(fnc){let depth=0,j=i+fnc[0].length-1;for(;j<expr.length;j++){if(expr[j]==='(')depth++;if(expr[j]===')'){depth--;if(!depth)break}}
    token.push(hitung(expr.slice(i,j+1),new Set(seen)));i=j+1;continue}
   const ref=expr.slice(i).match(/^[A-Z]\d+/i);
   if(ref){const v=nilai(ref[0].toUpperCase(),new Set(seen));token.push(typeof v==='number'?v:0);i+=ref[0].length;continue}
   const num=expr.slice(i).match(/^[0-9]+([.,][0-9]+)?/);
   if(num){let v=Number(num[0].replace(',','.'));i+=num[0].length;if(expr[i]==='%'){v/=100;i++}token.push(v);continue}
   if('+-*/^()'.includes(ch)){token.push(ch);i++;continue}
   throw Error('Rumus belum dikenal, periksa kurungnya.')}
  let pos=0;
  function primer(){const t=token[pos++];
    if(t==='('){const v=tambah();if(token[pos++]!==')')throw Error('Kurung belum ditutup.');return v}
    if(t==='-')return -primer();
    if(t==='+')return primer();
    if(typeof t!=='number')throw Error('Rumus belum lengkap.');
    return t}
  function pangkat(){let v=primer();while(token[pos]==='^'){pos++;v=v**primer()}return v}
  function kali(){let v=pangkat();while(token[pos]==='*'||token[pos]==='/'){const op=token[pos++],r=pangkat();if(op==='/'&&r===0)throw Error('Tidak bisa membagi dengan nol.');v=op==='*'?v*r:v/r}return v}
  function tambah(){let v=kali();while(token[pos]==='+'||token[pos]==='-'){const op=token[pos++],r=kali();v=op==='+'?v+r:v-r}return v}
  const hasil=tambah();
  if(pos<token.length)throw Error('Rumus belum lengkap, periksa kurungnya.');
  return hasil}
 function fmt(v){return typeof v==='number'?v.toLocaleString('id-ID'):typeof v==='boolean'?(v?'BENAR':'SALAH'):v}
 function tampil(a){const raw=(data[a]||'').trim();if(!raw)return'';if(raw[0]!=='=')return raw;try{return fmt(nilai(a))}catch(e){return'⚠'}}
 function render(){
  const ukur=document.createElement('canvas').getContext('2d');ukur.font='14px Arial';
  const lebar=COLS.map(c=>{let m=ukur.measureText(c).width;for(let r=1;r<=ROWS;r++)m=Math.max(m,ukur.measureText(tampil(c+r)).width);return Math.min(260,Math.max(64,Math.ceil(m*1.2)+28))});
  let h='<colgroup><col>'+lebar.map(()=>'<col>').join('')+'</colgroup><tr><th></th>'+COLS.map(c=>'<th>'+c+'</th>').join('')+'</tr>';
  for(let r=1;r<=ROWS;r++){h+='<tr><td class="rn">'+r+'</td>';for(const c of COLS){const a=c+r,t=tampil(a);
   h+='<td data-a="'+a+'" class="'+(a===aktif?'aktif ':'')+(adaSoal&&a===root.dataset.target?'target ':'')+(/^-?[0-9.,%]+$/.test(t)?'num':'')+'">'+t.replace(/</g,'&lt;')+(a===aktif?'<span class="handle" id="handle"></span>':'')+'</td>'}h+='</tr>'}
  const t=$('grid');t.style.width=(36+lebar.reduce((a,b)=>a+b,0))+'px';t.innerHTML=h;
  t.querySelectorAll('col').forEach((col,i)=>{col.style.width=(i===0?36:lebar[i-1])+'px'});
  t.querySelectorAll('td[data-a]').forEach(td=>td.addEventListener('click',e=>{if(e.target.id!=='handle')klikSel(td.dataset.a)}));
  $('addr').textContent=aktif;
  if(!sedangEdit)f.value=data[aktif]||'';
  try{$('hasil').textContent=(data[aktif]||'').trim()?fmt(nilai(aktif)):'—';$('pesan').textContent=''}
  catch(e){$('hasil').textContent='—';$('pesan').textContent=e.message}
 }
 function klikSel(a){
  if(sedangEdit&&f.value.trim()[0]==='='&&a!==aktif){f.value+=a;data[aktif]=f.value;render();f.focus();return}
  aktif=a;sedangEdit=false;render();f.focus();
 }
 f.addEventListener('focus',()=>{sedangEdit=true});
 f.addEventListener('input',()=>{sedangEdit=true;data[aktif]=f.value;render()});
 f.addEventListener('keydown',e=>{if(e.key==='Enter'){let v=f.value.trim();
  if(v[0]==='='){const b=(v.match(/\(/g)||[]).length,t=(v.match(/\)/g)||[]).length;if(b>t)v+=')'.repeat(b-t)}
  data[aktif]=v;sedangEdit=false;const p=pa(aktif);if(p.r<ROWS)aktif=COLS[p.c]+(p.r+1);render();f.focus()}});
 $('menu').innerHTML=FUNGSI.map(x=>'<button type="button" data-f="'+x+'">'+x+'</button>').join('');
 $('fxbtn').onclick=()=>{const m=$('menu');m.style.display=m.style.display==='block'?'none':'block'};
 $('menu').querySelectorAll('button').forEach(b=>b.onclick=()=>{sedangEdit=true;if(!f.value.trim())f.value='=';f.value+=b.dataset.f+'(';data[aktif]=f.value;$('menu').style.display='none';render();f.focus()});
 function geser(rumus,dr){if(!rumus||rumus.trim()[0]!=='=')return rumus;return rumus.replace(/(\$?)([A-Z])(\$?)(\d+)/gi,(m,d1,c,d2,r)=>d1+c+d2+(d2?r:+r+dr))}
 let drag=null;
 document.addEventListener('pointerdown',e=>{if(e.target.id==='handle'){e.preventDefault();drag=aktif}});
 document.addEventListener('pointerup',e=>{if(!drag)return;const el=document.elementFromPoint(e.clientX,e.clientY),td=el&&el.closest?el.closest('td[data-a]'):null,dari=drag;drag=null;
  if(td){const a=pa(dari),b=pa(td.dataset.a);if(b.c===a.c&&b.r>a.r){for(let r=a.r+1;r<=b.r;r++)data[COLS[a.c]+r]=geser(data[dari]||'',r-a.r);aktif=td.dataset.a;sedangEdit=false}}render()});
 // Contoh Kantin/Kosongkan hanya Excel Mini bebas, bukan soal siswa.
 if($('contoh'))$('contoh').onclick=()=>{data={...contoh};aktif='D2';sedangEdit=false;render()};
 if($('tambahbaris'))$('tambahbaris').onclick=()=>{ROWS++;render()};
 if($('tambahkolom'))$('tambahkolom').onclick=()=>{if(COLS.length<26)COLS.push(String.fromCharCode(65+COLS.length));render()};
 if($('kosong'))$('kosong').onclick=()=>{data={};aktif='A1';sedangEdit=false;render()};
 // Sambungan soal/database (di luar kartu v8): Cek Jawaban + petunjuk.
 const form=$('ls-form');
 if(form)form.addEventListener('submit',e=>{
  // Cek Jawaban TIDAK menukar halaman: kirim fetch, keterangan tampil
  // di bawah tombol, isian rumus siswa tetap utuh. (Alur lama lewat
  // flash + tukar halaman AJAX membuat keterangan tak terlihat dan
  // rumus kosong lagi karena halaman soal dimuat ulang dari awal.)
  e.preventDefault();e.stopPropagation();
  if(sedangEdit)data[aktif]=f.value;
  const rumus=(data[root.dataset.target]||'').trim();
  $('ls-rumus-kirim').value=rumus;
  const ket=$('ls-keterangan');
  const tampilKet=(pesan,benar)=>{if(!ket)return;ket.hidden=false;
   ket.className=benar?'ls-sukses':'ls-gagal';ket.textContent=pesan;
   ket.scrollIntoView({block:'center'});};
  if(!rumus){
   tampilKet('Sel target '+root.dataset.target+' masih kosong. Ketuk sel kuning '+root.dataset.target+', tulis rumusmu di kotak rumus, lalu Cek Jawaban lagi.',false);
   aktif=root.dataset.target;sedangEdit=false;render();f.focus();return;}
  const tombol=form.querySelector('.ls-cek-tombol');
  if(tombol){tombol.disabled=true;tombol.textContent='Memeriksa…';}
  fetch(form.action,{method:'POST',body:new FormData(form),credentials:'same-origin',
   headers:{'Accept':'application/json','X-Requested-With':'XMLHttpRequest'}})
  .then(res=>{if(!res.ok)throw Error(res.status);return res.json();})
  .then(hasil=>{
   tampilKet(hasil.pesan,!!hasil.benar);
   const berikut=$('ls-berikutnya');
   if(berikut&&hasil.benar){if(hasil.berikutnya_url)berikut.href=hasil.berikutnya_url;berikut.hidden=false;}
  })
  .catch(()=>tampilKet('Koneksi bermasalah, jawaban belum terkirim. Rumusmu tetap tersimpan di layar, ketuk Cek Jawaban lagi.',false))
  .finally(()=>{if(tombol){tombol.disabled=false;tombol.textContent='Cek Jawaban';}});
 });
 const petunjuk=JSON.parse(root.dataset.petunjuk||'[]');
 let dipakai=+($('ls-petunjuk-kirim')?.value||0);
 const tombol=$('ls-petunjuk');
 function segarkanPetunjuk(){
  const tanda=$('ls-petunjuk-tanda');if(tanda)tanda.textContent='Petunjuk dipakai: '+dipakai;
  const kirim=$('ls-petunjuk-kirim');if(kirim)kirim.value=dipakai;
  if(tombol){tombol.disabled=dipakai>=3;
   tombol.textContent=dipakai>=3?'Petunjuk Habis':(dipakai?'Petunjuk Berikutnya ('+(dipakai+1)+' dari 3)':'Minta Petunjuk');}
 }
 if(tombol)tombol.onclick=()=>{
  if(dipakai>=3)return;const kotak=$('ls-petunjuk-kotak');
  kotak.classList.remove('hidden');kotak.textContent='💡 '+petunjuk[dipakai];dipakai++;segarkanPetunjuk();};
 segarkanPetunjuk();
 data=adaSoal?{...dataSoal}:{...contoh};
 // Rumus terakhir siswa dipulihkan, tidak kosong lagi setelah muat ulang.
 if(adaSoal&&root.dataset.rumusAwal)data[root.dataset.target]=root.dataset.rumusAwal;
 render();
}
spInitLatihanSheet();
document.addEventListener('spensa:halaman',spInitLatihanSheet);

// Editor tabel soal guru: tambah/hapus baris dan kolom, tanpa JSON mentah.
// Tampilan seperti gambar Wahyu: header hijau A · Judul, nomor baris kiri.
function spInitEditorTabel(){
 const root=document.querySelector('[data-editor-tabel]');if(!root||root.dataset.siap)return;root.dataset.siap='1';
 const grid=root.querySelector('[data-editor-grid]'),body=grid.tBodies[0],head=grid.tHead.rows[0];
 const buatInput=(ri,ci)=>{const i=document.createElement('input');
  i.name='tabel_sel['+ri+'][]';i.setAttribute('aria-label','Sel '+String.fromCharCode(65+ci)+(ri+1));return i;};
 const selBaru=(ri,ci)=>{const td=document.createElement('td');td.appendChild(buatInput(ri,ci));return td;};
 const judulBaru=ci=>{const th=document.createElement('th');th.scope='col';
  const sp=document.createElement('span');sp.className='ls-huruf-kolom';sp.textContent=String.fromCharCode(65+ci)+' ·';
  const i=buatInput(0,ci);i.setAttribute('aria-label','Judul kolom '+String.fromCharCode(65+ci));
  th.append(sp,i);return th;};
 const tombolHapus=()=>{const td=document.createElement('td');td.className='ls-aksi-sel';
  const b=document.createElement('button');b.type='button';b.dataset.hapusBaris='';b.textContent='×';
  b.title='Hapus baris';b.setAttribute('aria-label','Hapus baris ini');td.appendChild(b);return td;};
 const segarkan=()=>{
  [...head.cells].forEach((th,ci)=>{if(ci===0||ci===head.cells.length-1)return;
   th.querySelector('.ls-huruf-kolom').textContent=String.fromCharCode(64+ci)+' ·';
   th.querySelector('input').setAttribute('aria-label','Judul kolom '+String.fromCharCode(64+ci));});
  [...body.rows].forEach((tr,bi)=>{const ri=bi+1;
   tr.querySelector('.ls-nomor-baris').textContent=ri+1;
   [...tr.querySelectorAll('input')].forEach((i,ci)=>{
    i.name='tabel_sel['+ri+'][]';
    i.setAttribute('aria-label','Sel '+String.fromCharCode(65+ci)+(ri+1));
    i.classList.toggle('ls-angka',/^-?\d+([.,]\d+)?$/.test(i.value.trim()));});});
 };
 root.addEventListener('input',e=>{if(e.target.matches('[data-editor-grid] tbody input'))segarkan();});
 root.addEventListener('click',e=>{
  if(e.target.closest('[data-tambah-baris]')){
   const kolom=head.cells.length-2,ri=body.rows.length+1,tr=body.insertRow();
   const th=document.createElement('th');th.scope='row';th.className='ls-nomor-baris';th.textContent=ri+1;tr.appendChild(th);
   for(let c=0;c<kolom;c++)tr.appendChild(selBaru(ri,c));tr.appendChild(tombolHapus());segarkan();}
  else if(e.target.closest('[data-tambah-kolom]')){
   const ci=head.cells.length-2;
   head.insertBefore(judulBaru(ci),head.lastElementChild);
   [...body.rows].forEach((tr,bi)=>tr.insertBefore(selBaru(bi+1,ci),tr.lastElementChild));segarkan();}
  else if(e.target.closest('[data-hapus-kolom]')){
   if(head.cells.length>3){head.deleteCell(head.cells.length-2);
    [...body.rows].forEach(tr=>tr.deleteCell(tr.cells.length-2));segarkan();}}
  else if(e.target.closest('[data-hapus-baris]')){
   if(body.rows.length>1){e.target.closest('tr').remove();segarkan();}}
 });
 segarkan();
}
spInitEditorTabel();
document.addEventListener('spensa:halaman',spInitEditorTabel);

// Menu titik tiga kartu soal guru: <details> native agar ketukan pasti
// berfungsi; JS hanya menutup menu lain dan membuka form Edit.
document.addEventListener('click',e=>{
 const menu=e.target.closest('details[data-menu-aksi]');
 document.querySelectorAll('details[data-menu-aksi][open]').forEach(d=>{if(d!==menu)d.removeAttribute('open');});
 const kartu=e.target.closest('[data-kartu-soal]');
 if(kartu){
  if(e.target.closest('[data-buka-edit]')){
   kartu.querySelector('details[data-menu-aksi]')?.removeAttribute('open');
   const form=kartu.querySelector('[data-form-edit]');form.hidden=false;
   form.querySelector('input[name="judul"]')?.focus();}
  if(e.target.closest('[data-tutup-edit]'))kartu.querySelector('[data-form-edit]').hidden=true;
 }
 const buka=e.target.closest('[data-detail-siswa]');
 if(buka){document.getElementById(buka.dataset.detailSiswa)?.showModal();return;}
 if(e.target.closest('[data-tutup-detail]'))e.target.closest('dialog')?.close();
 if(e.target.tagName==='DIALOG')e.target.close();
});
