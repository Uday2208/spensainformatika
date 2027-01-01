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
 const FUNGSI=['SUM','AVERAGE','MAX','MIN','COUNT','COUNTA','IF','SUMIF','COUNTIF','AVERAGEIF','MEDIAN','LARGE','SMALL','AND','OR','NOT','VLOOKUP','INDEX','MATCH','SQRT','ABS','ROUND','POWER','MOD','INT','PRODUCT'];
 let data={},aktif=root.dataset.target||'D2',sedangEdit=false,pilihAwal=false;
 let rentang=null,merges={},formatSel={},barisSembunyi=new Set();
 let kolomSembunyi=new Set(),freeze=null,filterState=null;
 let undoStack=[],redoStack=[],clipboard=null,rangeMode=0,rangeStart=null;
 let editAwal='',editSnapshot=false,abaikanKlikSampai=0;
 function snapshot(){return JSON.stringify({data,formatSel,merges,ROWS,COLS,
  baris:[...barisSembunyi],kolom:[...kolomSembunyi],freeze,filterState,aktif,rentang,
  target:root.dataset.target})}
 function pushUndo(){undoStack.push(snapshot());if(undoStack.length>50)undoStack.shift();redoStack=[]}
 function pulihkan(snap){const o=JSON.parse(snap);data=o.data;formatSel=o.formatSel;merges=o.merges;
  ROWS=o.ROWS;COLS=o.COLS;barisSembunyi=new Set(o.baris);kolomSembunyi=new Set(o.kolom||[]);
  freeze=o.freeze;filterState=o.filterState;aktif=o.aktif;rentang=o.rentang;
  if(o.target)root.dataset.target=o.target;sedangEdit=false;render()}
 function pesan(t){$('pesan').textContent=t}
 const contoh={A1:'Menu',B1:'Penjualan (Rp)',C1:'Diskon',D1:'Harga',A2:'Nasi bungkus',B2:'120000',C2:'10%',A3:'Mie goreng',B3:'85000',C3:'10%',A4:'Es teh',B4:'40000',C4:'10%',A5:'Gorengan',B5:'55000',C5:'10%',A6:'Total penjualan'};
 const dataSoal={};
 tabelAwal.forEach((r,ri)=>r.forEach((v,ci)=>{if(v!==''&&v!==null)dataSoal[String.fromCharCode(65+ci)+(ri+1)]=String(v)}));
 const $=id=>document.getElementById(id),f=$('formula');
 function pa(a){const m=a.match(/^([A-Z])(\d+)$/);return{c:COLS.indexOf(m[1]),r:+m[2]}}
 function nilai(a,seen){seen=seen||new Set();if(seen.has(a))throw Error('Rumus melingkar: sel '+a+' menunjuk dirinya sendiri, jadi hasilnya berputar. Ubah alamat di dalam rumus agar menunjuk sel lain.');seen.add(a);const raw=(data[a]||'').trim();if(!raw)return 0;if(raw[0]==='=')return hitung(raw.slice(1),seen);if(/^-?[0-9.,]+%$/.test(raw))return Number(raw.slice(0,-1).replace(',','.'))/100;const t=raw.trim();const n=/^-?\d{1,3}(\.\d{3})+(,\d+)?$/.test(t)?Number(t.replace(/\./g,'').replace(',','.')):Number(t.replace(',','.'));return isNaN(n)?raw:n}
 function pisahArg(isi){
  // Ada ; di tingkat atas => koma adalah desimal (ROUND(3,14;2)).
  let adaTitikKoma=false,dalam0=false,depth0=0;
  for(const ch of isi){if(ch==='"')dalam0=!dalam0;
   if(!dalam0){if(ch==='(')depth0++;if(ch===')')depth0--;if(ch===';'&&depth0===0)adaTitikKoma=true}}
  const out=[];let buf='',dalam=false,depth=0;
  for(const ch of isi){if(ch==='"')dalam=!dalam;
   if(!dalam){if(ch==='(')depth++;if(ch===')')depth--;
    if(depth===0&&(ch===';'||(ch===','&&!adaTitikKoma))){out.push(buf);buf='';continue}}
   buf+=ch}
  out.push(buf);return out}
 function selMentah(a,seen){if(!(data[a]||'').trim())return null;return nilai(a,new Set(seen))}
 function barisRentang(p,seen){const rg=p.trim().match(/^\$?([A-Z])\$?(\d+):\$?([A-Z])\$?(\d+)$/i);if(!rg)return null;
  const c1=COLS.indexOf(rg[1].toUpperCase()),c2=COLS.indexOf(rg[3].toUpperCase()),r1=+rg[2],r2=+rg[4],rows=[];
  for(let r=Math.min(r1,r2);r<=Math.max(r1,r2);r++){const row=[];
   for(let c=Math.min(c1,c2);c<=Math.max(c1,c2);c++)row.push(selMentah(COLS[c]+r,seen));
   rows.push(row)}
  return rows}
 function cocokKriteria(v,crit){if(v===null||v===undefined||v==='')return crit===''||crit===null;
  if(typeof crit==='string'&&/[*?]/.test(crit)&&!/^(>=|<=|<>|>|<|=)/.test(crit)){
   const rx=new RegExp('^'+crit.replace(/[.+^${}()|[\]\\]/g,'\\$&').replace(/\*/g,'.*').replace(/\?/g,'.')+'$','i');
   return rx.test(String(v))}
  if(typeof crit==='string'){const m=crit.match(/^(>=|<=|<>|>|<|=)(.+)$/);
   if(m){const kanan=isNaN(Number(m[2]))?m[2]:Number(m[2]);
    return{'>':v>kanan,'<':v<kanan,'>=':v>=kanan,'<=':v<=kanan,'<>':String(v)!==String(kanan),'=':String(v)===String(kanan)}[m[1]]}
   return String(v).toLowerCase()===crit.toLowerCase()}
  return v===crit}
 function hitung(expr,seen){expr=expr.trim();
  let fn=expr.match(new RegExp('^('+FUNGSI.join('|')+')\\((.*)\\)$','i'));
  if(fn){let d=0,utuh=true;for(let k=expr.indexOf('(');k<expr.length;k++){if(expr[k]==='(')d++;if(expr[k]===')')d--;if(d===0&&k<expr.length-1){utuh=false;break}}if(!utuh)fn=null}
  if(fn){const nama=fn[1].toUpperCase(),isi=fn[2],bagian=pisahArg(isi);
   if(nama==='IF'){if(bagian.length!==3)throw Error('IF butuh syarat;nilai benar;nilai salah.');const s=hitung(bagian[0],new Set(seen));let v=bagian[s?1:2].trim();return /^".*"$/.test(v)?v.slice(1,-1):hitung(v,new Set(seen))}
   if(nama==='SQRT')return Math.sqrt(hitung(isi,new Set(seen)));
   if(nama==='ABS')return Math.abs(hitung(isi,new Set(seen)));
   if(nama==='INT')return Math.floor(hitung(isi,new Set(seen)));
   if(nama==='ROUND'){const d=bagian[1]?hitung(bagian[1],new Set(seen)):0,k=10**d;return Math.round(hitung(bagian[0],new Set(seen))*k)/k}
   if(nama==='POWER')return hitung(bagian[0],new Set(seen))**hitung(bagian[1],new Set(seen));
   if(nama==='MOD'){const b=hitung(bagian[1],new Set(seen));if(!b)throw Error('Tidak bisa membagi dengan nol.');return hitung(bagian[0],new Set(seen))%b}
   if(['SUMIF','COUNTIF','AVERAGEIF'].includes(nama)){
    const rows=barisRentang(bagian[0],seen);if(!rows)throw Error(nama+' butuh rentang.');
    const crit=hitung(bagian[1],new Set(seen));
    const sumRows=bagian[2]?barisRentang(bagian[2],seen):rows;
    let total=0,jumlah=0,jumlahAngka=0;
    rows.forEach((row,i)=>row.forEach((v,j)=>{if(cocokKriteria(v,crit)){jumlah++;
     const sv=sumRows[i]?sumRows[i][j]:null;
     if(typeof sv==='number'){total+=sv;jumlahAngka++}}}));
    if(nama==='COUNTIF')return jumlah;
    if(nama==='AVERAGEIF'){if(!jumlahAngka)throw Error('Tidak ada data yang cocok.');return total/jumlahAngka}
    return total}
   if(nama==='COUNTA'){let n=0;bagian.forEach(p=>{const rows=barisRentang(p,seen);
     if(rows)rows.forEach(row=>row.forEach(v=>{if(v!==null&&v!=='')n++}));
     else if(p.trim()){const a=p.trim().toUpperCase();if(/^[A-Z]\d+$/.test(a)){if(selMentah(a,seen)!==null&&selMentah(a,seen)!=='')n++}else n++}});return n}
   if(nama==='AND'||nama==='OR'){const bs=[];
    bagian.forEach(p=>{const rows=barisRentang(p,seen);
     if(rows)rows.forEach(row=>row.forEach(v=>{if(typeof v==='boolean'||typeof v==='number')bs.push(!!v)}));
     else bs.push(!!hitung(p,new Set(seen)))});
    if(!bs.length)throw Error(nama+' butuh syarat benar/salah.');return nama==='AND'?bs.every(Boolean):bs.some(Boolean)}
   if(nama==='NOT')return !hitung(bagian[0],new Set(seen));
   if(nama==='VLOOKUP'){const cari=hitung(bagian[0],new Set(seen)),rows=barisRentang(bagian[1],seen);
    const kolom=Math.round(hitung(bagian[2],new Set(seen)));
    if(!rows||kolom<1)throw Error('VLOOKUP belum lengkap.');
    const persis=!(bagian[3]&&/^(true|1)$/i.test(bagian[3].trim()));
    if(persis){const ketemu=rows.find(row=>String(row[0]).toLowerCase()===String(cari).toLowerCase());
     if(!ketemu)throw Error('#N/A tidak ditemukan.');
     return ketemu[kolom-1]??''}
    let terbaik=null;rows.forEach(row=>{if(typeof row[0]==='number'&&typeof cari==='number'&&row[0]<=cari)terbaik=row});
    if(!terbaik)throw Error('#N/A tidak ditemukan.');
    return terbaik[kolom-1]??''}
   if(nama==='INDEX'){const rows=barisRentang(bagian[0],seen);
    const r=Math.round(hitung(bagian[1],new Set(seen))),c=bagian[2]?Math.round(hitung(bagian[2],new Set(seen))):1;
    if(!rows||!rows[r-1])throw Error('#REF! di luar rentang.');
    return rows[r-1][c-1]??''}
   if(nama==='MATCH'){const cari=hitung(bagian[0],new Set(seen)),rows=barisRentang(bagian[1],seen);
    if(!rows)throw Error('MATCH butuh rentang.');
    const datar=rows.flat();
    if(bagian[2]&&/^(1|true)$/i.test(bagian[2].trim())){
     let terbaik=-1;datar.forEach((v,i)=>{if(typeof v==='number'&&typeof cari==='number'&&v<=cari)terbaik=i});
     if(terbaik<0)throw Error('#N/A tidak ditemukan.');return terbaik+1}
    const i=datar.findIndex(v=>String(v).toLowerCase()===String(cari).toLowerCase());
    if(i<0)throw Error('#N/A tidak ditemukan.');return i+1}
   if(nama==='LARGE'||nama==='SMALL'){
    const rows=barisRentang(bagian[0],seen);let vs=[];
    if(rows)rows.forEach(row=>row.forEach(v=>{if(typeof v==='number')vs.push(v)}));
    else vs=[hitung(bagian[0],new Set(seen))].filter(v=>typeof v==='number');
    vs.sort((a,b)=>nama==='LARGE'?b-a:a-b);
    const k=Math.round(hitung(bagian[1]||'1',new Set(seen)));
    if(k<1||k>vs.length)throw Error('#NUM! urutan di luar data.');
    return vs[k-1]}
   let vals=[];bagian.forEach(p=>{p=p.trim();const rg=p.match(/^\$?([A-Z])\$?(\d+):\$?([A-Z])\$?(\d+)$/i);
    if(rg){const x={c:COLS.indexOf(rg[1].toUpperCase()),r:+rg[2]},y={c:COLS.indexOf(rg[3].toUpperCase()),r:+rg[4]};for(let c=Math.min(x.c,y.c);c<=Math.max(x.c,y.c);c++)for(let r=Math.min(x.r,y.r);r<=Math.max(x.r,y.r);r++){const v=nilai(COLS[c]+r,new Set(seen));if(typeof v==='number')vals.push(v)}}
    else{const v=hitung(p,new Set(seen));if(typeof v==='number')vals.push(v)}});
   if(!vals.length)throw Error('Rentang kosong.');
   const urut=[...vals].sort((a,b)=>a-b),tengah=Math.floor(urut.length/2);
   return {SUM:vals.reduce((a,b)=>a+b,0),AVERAGE:vals.reduce((a,b)=>a+b,0)/vals.length,MAX:Math.max(...vals),MIN:Math.min(...vals),COUNT:vals.length,PRODUCT:vals.reduce((a,b)=>a*b,1),MEDIAN:urut.length%2?urut[tengah]:(urut[tengah-1]+urut[tengah])/2}[nama]}
  if(/^".*"$/.test(expr))return expr.slice(1,-1);
  if(/^true$/i.test(expr))return true;
  if(/^false$/i.test(expr))return false;
  const cmp=expr.match(/^(.+?)(>=|<=|<>|>|<|=)(.+)$/);
  if(cmp&&!/^\$?[A-Z]\$?\d+$/i.test(expr)){const l=hitung(cmp[1],new Set(seen)),r=hitung(cmp[3],new Set(seen));
   const sama=(typeof l==='number'&&typeof r==='number')?l===r:String(l).toLowerCase()===String(r).toLowerCase();
   return{'>':l>r,'<':l<r,'>=':l>=r,'<=':l<=r,'<>':!sama,'=':sama}[cmp[2]]}
  if(/^\$?[A-Z]\$?\d+$/i.test(expr)){const v=nilai(expr.replace(/\$/g,'').toUpperCase(),seen);return v===null?0:v}
  return aritmatika(expr,seen)}
 function aritmatika(expr,seen){
  const token=[];let i=0;
  while(i<expr.length){const ch=expr[i];
   if(ch===' '){i++;continue}
   const fnc=expr.slice(i).match(new RegExp('^('+FUNGSI.join('|')+')\\(','i'));
   if(fnc){let depth=0,j=i+fnc[0].length-1;for(;j<expr.length;j++){if(expr[j]==='(')depth++;if(expr[j]===')'){depth--;if(!depth)break}}
    token.push(hitung(expr.slice(i,j+1),new Set(seen)));i=j+1;continue}
   const ref=expr.slice(i).match(/^\$?[A-Z]\$?\d+/i);
   if(ref){const v=nilai(ref[0].replace(/\$/g,'').toUpperCase(),new Set(seen));token.push(typeof v==='number'?v:0);i+=ref[0].length;continue}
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
 function formatAngka(v,jenis){
  if(jenis==='number')return v.toLocaleString('id-ID',{minimumFractionDigits:2,maximumFractionDigits:2});
  if(jenis==='currency')return 'Rp'+Math.round(v).toLocaleString('id-ID');
  if(jenis==='percentage')return (Math.round(v*10000)/100).toString().replace('.',',')+'%';
  if(jenis==='date'){const d=new Date(Date.UTC(1899,11,30)+Math.round(v)*864e5);
   return String(d.getUTCDate()).padStart(2,'0')+'/'+String(d.getUTCMonth()+1).padStart(2,'0')+'/'+d.getUTCFullYear()}
  return fmt(v)}
 function tampil(a){const raw=(data[a]||'').trim();if(!raw)return'';
  const jenis=(formatSel[a]||{}).numFmt;
  if(raw[0]!=='='){if(jenis&&jenis!=='general'){try{const v=nilai(a);if(typeof v==='number')return formatAngka(v,jenis)}catch(e){}}return raw}
  try{const v=nilai(a);return typeof v==='number'&&jenis?formatAngka(v,jenis):fmt(v)}catch(e){return'⚠'}}
 function esc(t){return String(t).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;')}
 function render(){
  const ukur=document.createElement('canvas').getContext('2d');ukur.font='14px Arial';
  const lebar=COLS.map(c=>{let m=ukur.measureText(c).width;
   for(let r=1;r<=ROWS;r++){const fs=(formatSel[c+r]||{}).size||14;
    m=Math.max(m,ukur.measureText(tampil(c+r)).width*Math.max(1,fs/14))}
   return Math.min(170,Math.max(56,Math.ceil(m*1.1)+20))});
  const kolomTampil=COLS.map((c,i)=>i).filter(i=>!kolomSembunyi.has(i));
  const kiriKolom={};let akum=36;kolomTampil.forEach(i=>{kiriKolom[i]=akum;akum+=lebar[i]});
  let h='<colgroup><col>'+kolomTampil.map(()=>'<col>').join('')+'</colgroup><tr><th'+(freeze?' data-gaya="position:sticky;top:0;left:0;z-index:6"':'')+'></th>'
   +kolomTampil.map(i=>'<th'+(freeze?' data-gaya="position:sticky;top:0;'+(i<freeze.c?'left:'+kiriKolom[i]+'px;z-index:5':'z-index:4')+'"':'')+'>'+COLS[i]+'</th>').join('')+'</tr>';
  const tertutup=new Set();
  Object.entries(merges).forEach(([jangkar,rg])=>{for(let r=rg.r1;r<=rg.r2;r++)for(let c=rg.c1;c<=rg.c2;c++){const a=COLS[c]+r;if(a!==jangkar)tertutup.add(a)}});
  for(let r=1;r<=ROWS;r++){if(barisSembunyi.has(r))continue;
   const atasBeku=freeze&&r<=freeze.r?'position:sticky;top:'+(37+(r-1)*37)+'px;':'';
   h+='<tr><td class="rn"'+(freeze?' data-gaya="position:sticky;left:0;z-index:5;'+atasBeku+'"':'')+'>'+r+'</td>';
   for(const ci of kolomTampil){const c=COLS[ci],a=c+r;if(tertutup.has(a))continue;const t=tampil(a);
    const dalamRentang=rentang&&ci>=rentang.c1&&ci<=rentang.c2&&r>=rentang.r1&&r<=rentang.r2;
    const rgMerge=merges[a],fs=formatSel[a]||{};
    let gaya='';
    if(fs.table==='header')gaya+='background:#217346;color:#fff;font-weight:700;';
    else if(fs.table==='band')gaya+='background:#e2efda;';
    if(fs.bold)gaya+='font-weight:700;';
    if(fs.italic)gaya+='font-style:italic;';
    if(fs.underline)gaya+='text-decoration:underline;';
    if(fs.color)gaya+='color:'+fs.color+';';
    if(fs.bg)gaya+='background:'+fs.bg+';';
    if(fs.font)gaya+='font-family:'+fs.font+';';
    if(fs.size)gaya+='font-size:'+fs.size+'px;';
    if(fs.border==='all'||fs.table)gaya+='border:2px solid #323130;';
    else if(fs.border==='bottom')gaya+='border-bottom:2px solid #323130;';
    gaya+='text-align:'+(fs.align||(rgMerge?'center':(/^-?[0-9.,%]+$/.test(t)||/^Rp[0-9.]+$/.test(t)?'right':'left')))+';';
    if(dalamRentang)gaya+='box-shadow:inset 0 0 0 999px rgba(33,115,70,.18);';
    if(freeze&&(r<=freeze.r||ci<freeze.c)){
     gaya+='position:sticky;z-index:3;'+atasBeku;
     if(ci<freeze.c)gaya+='left:'+kiriKolom[ci]+'px;';
     if(!fs.bg&&!fs.table)gaya+='background:#fff;';}
    const fbtn=filterState&&r===filterState.r1&&ci>=filterState.c1&&ci<=filterState.c2
     ?'<button type="button" class="ls-fbtn" data-filtercol="'+ci+'" title="Saring">⧩▾</button>':'';
    h+='<td data-a="'+a+'"'+(rgMerge?' colspan="'+(rgMerge.c2-rgMerge.c1+1)+'" rowspan="'+(rgMerge.r2-rgMerge.r1+1)+'"':'')
     +' data-gaya="'+gaya+'" class="'+(a===aktif?'aktif ':'')+(dalamRentang?'rentang ':'')
     +(adaSoal&&a===root.dataset.target?'target ':'')+(/^-?[0-9.,%]+$/.test(t)?'num':'')+'">'
     +(adaSoal&&a===root.dataset.target&&!t?'<span class="ls-jawaban-di-sini">Jawaban di sini</span>':esc(t))
     +fbtn+(a===aktif?'<span class="handle" id="handle"></span>':'')+'</td>'}
   h+='</tr>'}
  const t=$('grid');t.style.width=akum+'px';t.innerHTML=h;
  // CSP live style-src 'self' memblokir atribut style= dari innerHTML;
  // format sel diterapkan lewat CSSOM sesudah render agar tampil.
  t.querySelectorAll('[data-gaya]').forEach(el=>{el.style.cssText=el.dataset.gaya});
  t.querySelectorAll('col').forEach((col,i)=>{col.style.width=(i===0?36:lebar[kolomTampil[i-1]])+'px'});
  t.querySelectorAll('td[data-a]').forEach(td=>td.addEventListener('click',e=>{
   if(Date.now()<abaikanKlikSampai)return;
   if(e.target.id!=='handle'&&!e.target.closest('[data-filtercol]'))klikSel(td.dataset.a)}));
  t.querySelectorAll('[data-filtercol]').forEach(b=>{
   b.addEventListener('pointerdown',e=>e.stopPropagation());
   b.addEventListener('click',e=>{e.stopPropagation();bukaMenuFilter(+b.dataset.filtercol,b)});});
  $('addr').textContent=rentang?COLS[rentang.c1]+rentang.r1+':'+COLS[rentang.c2]+rentang.r2:aktif;
  if(!sedangEdit)f.value=data[aktif]||'';
  try{$('hasil').textContent=(data[aktif]||'').trim()?fmt(nilai(aktif)):'—';
   if(!sedangEdit)$('pesan').textContent=''}
  catch(e){$('hasil').textContent='—';$('pesan').textContent=e.message}
  if($('ls-undo'))$('ls-undo').disabled=!undoStack.length;
  if($('ls-redo'))$('ls-redo').disabled=!redoStack.length;
  if($('ls-numfmt-label')){const j=(formatSel[aktif]||{}).numFmt||'general';
   $('ls-numfmt-label').textContent={general:'Umum',number:'Angka',currency:'Mata Uang',percentage:'Persentase',date:'Tanggal'}[j]}
  if($('ls-freeze'))$('ls-freeze').classList.toggle('on',!!freeze);
 }
 function sisipDiKursor(teks){
  const awal=f.selectionStart??f.value.length,akhir=f.selectionEnd??awal;
  f.value=f.value.slice(0,awal)+teks+f.value.slice(akhir);
  sedangEdit=true;data[aktif]=f.value;render();f.focus();
  const pos=awal+teks.length;try{f.setSelectionRange(pos,pos)}catch(e){}}
 function klikSel(a){
  if(rangeMode===1){rangeStart=pa(a);const q=pa(a);
   rentang={r1:q.r,r2:q.r,c1:q.c,c2:q.c};rangeMode=2;aktif=a;
   if($('ls-range')){$('ls-range').textContent='Ketuk sel akhir…';$('ls-range').classList.add('on')}
   render();pesan('Sel awal '+a+'. Sekarang ketuk sel akhir rentang.');return}
  if(rangeMode===2){const q=pa(a);
   rentang={r1:Math.min(rangeStart.r,q.r),r2:Math.max(rangeStart.r,q.r),
    c1:Math.min(rangeStart.c,q.c),c2:Math.max(rangeStart.c,q.c)};
   rangeMode=0;rangeStart=null;aktif=COLS[rentang.c1]+rentang.r1;
   if($('ls-range')){$('ls-range').textContent='▦ Pilih Rentang';$('ls-range').classList.remove('on')}
   render();pesan('Rentang '+$('addr').textContent+' terpilih. Terapkan Garis Tepi, Gabung & Tengah, Sisipkan Tabel, atau Sisipkan Grafik.');return}
  // Menyisipkan alamat hanya bila siswa benar-benar sedang mengetik rumus,
  // bukan sekadar kotak rumus sedang fokus setelah Enter/ketukan sebelumnya.
  if(sedangEdit&&f.value.trim()[0]==='='&&a!==aktif){sisipDiKursor(a);
   pesan('Alamat '+a+' disisipkan ke rumus. Ketik : lalu ketuk sel lain untuk rentang, atau Enter untuk selesai.');return}
  aktif=a;rentang=null;sedangEdit=false;render();f.focus();
 }
 // Fokus saja bukan mengedit: catat isi awal untuk Escape/Undo.
 f.addEventListener('focus',()=>{if(!sedangEdit){editAwal=data[aktif]||'';editSnapshot=false}});
 f.addEventListener('input',()=>{
  if(!editSnapshot&&f.value!==editAwal){pushUndo();editSnapshot=true}
  sedangEdit=true;data[aktif]=f.value;render()});
 f.addEventListener('keydown',e=>{
  if(e.key==='Escape'){e.preventDefault();
   // Escape membatalkan tulisan: isi sel kembali seperti sebelum diketik.
   if(editAwal)data[aktif]=editAwal;else delete data[aktif];
   sedangEdit=false;editSnapshot=false;tutupSemuaMenu();render();f.value=editAwal;f.focus();
   pesan('Tulisan dibatalkan, isi sel '+aktif+' kembali seperti semula.');return}
  if(e.key==='Enter'){let v=f.value.trim();
   if(v[0]==='='){const b=(v.match(/\(/g)||[]).length,t=(v.match(/\)/g)||[]).length;if(b>t)v+=')'.repeat(b-t)}
   data[aktif]=v;sedangEdit=false;editSnapshot=false;
   const q=pa(aktif);if(q.r<ROWS)aktif=COLS[q.c]+(q.r+1);rentang=null;render();f.focus()}});
 function tutupSemuaMenu(){
  document.querySelectorAll('.ls-ddmenu.open').forEach(x=>x.classList.remove('open'));
  const m=$('menu');if(m)m.style.display='none';
  const fm=$('ls-filter-menu');if(fm)fm.classList.remove('open');}
 function posisikanPanel(panel,tombol){
  // Panel fx/dropdown: fixed menempel tombol, dijepit ke layar HP dan
  // bisa digeser (scroll) di dalamnya, tidak meluber keluar layar.
  panel.style.position='fixed';panel.style.zIndex='60';
  const r=tombol.getBoundingClientRect();
  panel.style.top=(r.bottom+4)+'px';panel.style.left=r.left+'px';
  const pr=panel.getBoundingClientRect();
  if(pr.right>window.innerWidth-6)panel.style.left=Math.max(6,window.innerWidth-pr.width-6)+'px';
  if(pr.bottom>window.innerHeight-6)panel.style.top=Math.max(6,r.top-pr.height-4)+'px';}
 const tombolFungsi=x=>'<button type="button" data-f="'+x+'">'+x+'</button>';
 $('menu').innerHTML=FUNGSI.map(tombolFungsi).join('');
 if($('ls-func-menu'))$('ls-func-menu').innerHTML=FUNGSI.map(tombolFungsi).join('');
 $('fxbtn').onclick=e=>{e.stopPropagation();const m=$('menu');
  const buka=m.style.display!=='block';tutupSemuaMenu();
  if(buka){m.style.display='block';m.scrollTop=0;posisikanPanel(m,$('fxbtn'))}};
 function pilihFungsi(nama){
  // Chip fungsi soal: jawaban selalu mulai di sel target.
  if(adaSoal&&aktif!==root.dataset.target){aktif=root.dataset.target;rentang=null;sedangEdit=false;render()}
  if(!editSnapshot){editAwal=data[aktif]||'';pushUndo();editSnapshot=true}
  if(!f.value.trim())f.value='=';
  tutupSemuaMenu();sisipDiKursor(nama+'(');
  pesan('Fungsi '+nama+' dipilih. Ketuk sel awal, ketik :, ketuk sel akhir, lalu ) dan Enter.');}
 document.querySelectorAll('#menu button,#ls-func-menu button').forEach(b=>b.onclick=()=>pilihFungsi(b.dataset.f));
 if($('ls-chip'))$('ls-chip').onclick=()=>pilihFungsi($('ls-chip').dataset.f);
 function geser(rumus,dr,dc){dc=dc||0;if(!rumus||rumus.trim()[0]!=='=')return rumus;
  return rumus.split(/("[^"]*")/).map(bagian=>bagian.startsWith('"')?bagian:
   bagian.replace(/(?<![A-Za-z0-9_$])(\$?)([A-Z])(\$?)(\d+)(?!\()/gi,(m,d1,c,d2,r)=>{
    const nc=d1?c.toUpperCase():String.fromCharCode(c.toUpperCase().charCodeAt(0)+dc);
    const nr=d2?+r:+r+dr;
    return(nc<'A'||nc>'Z'||nr<1)?'#REF!':d1+nc+d2+nr})).join('')}
 let drag=null;
 document.addEventListener('pointerdown',e=>{if(e.target.id==='handle'){e.preventDefault();drag=aktif}});
 document.addEventListener('pointermove',e=>{
  if(!drag)return;
  const el=document.elementFromPoint(e.clientX,e.clientY),td=el&&el.closest?el.closest('td[data-a]'):null;
  if(!td)return;const a=pa(drag),b=pa(td.dataset.a);
  $('grid').querySelectorAll('td[data-a]').forEach(x=>{const q=pa(x.dataset.a);
   x.classList.toggle('pratinjau-isi',
    q.r>=Math.min(a.r,b.r)&&q.r<=Math.max(a.r,b.r)&&q.c>=Math.min(a.c,b.c)&&q.c<=Math.max(a.c,b.c)&&x.dataset.a!==drag)});});
 document.addEventListener('pointerup',e=>{if(!drag)return;
  const el=document.elementFromPoint(e.clientX,e.clientY),td=el&&el.closest?el.closest('td[data-a]'):null,dari=drag;drag=null;
  abaikanKlikSampai=Date.now()+500;
  if(td&&td.dataset.a!==dari){const a=pa(dari),b=pa(td.dataset.a);pushUndo();
   for(let r=Math.min(a.r,b.r);r<=Math.max(a.r,b.r);r++)for(let c=Math.min(a.c,b.c);c<=Math.max(a.c,b.c);c++){
    if(r===a.r&&c===a.c)continue;data[COLS[c]+r]=geser(data[dari]||'',r-a.r,c-a.c);
    if(formatSel[dari])formatSel[COLS[c]+r]={...formatSel[dari]}}
   aktif=td.dataset.a;rentang=null;sedangEdit=false;
   render();pesan('Isi '+dari+' disalin. Referensi relatif bergeser, $ tetap. Urungkan untuk membatalkan.');return}
  render()});

 // Ribbon hijau gaya Excel: tab + dropdown, drag rentang, Merge & Center,
 // format dasar, AutoSum, Filter, Insert Chart, Gridlines.
 document.querySelectorAll('[data-lstab]').forEach(b=>b.onclick=()=>{
  document.querySelectorAll('[data-lstab]').forEach(x=>x.classList.toggle('on',x===b));
  document.querySelectorAll('[data-lspanel]').forEach(x=>x.classList.toggle('on',x.dataset.lspanel===b.dataset.lstab));
  tutupSemuaMenu();});
 document.querySelectorAll('[data-lsdd]').forEach(b=>b.onclick=e=>{e.stopPropagation();
  const m=$(b.dataset.lsdd),buka=m.classList.contains('open');
  tutupSemuaMenu();
  if(!buka){m.classList.add('open');m.scrollTop=0;posisikanPanel(m,b)}});
 document.addEventListener('click',e=>{
  if(!e.target.closest('.ls-dd')&&!e.target.closest('#menu')&&e.target.id!=='fxbtn'
   &&!e.target.closest('#ls-filter-menu'))tutupSemuaMenu();});
 document.addEventListener('keydown',e=>{
  if(e.key==='Escape')tutupSemuaMenu();
  if((e.ctrlKey||e.metaKey)&&e.key.toLowerCase()==='z'){e.preventDefault();
   e.shiftKey?$('ls-redo')?.click():$('ls-undo')?.click()}
  if((e.ctrlKey||e.metaKey)&&e.key.toLowerCase()==='y'){e.preventDefault();$('ls-redo')?.click()}});
 // Pilihan di dropdown menutup panelnya setelah dipilih.
 document.querySelectorAll('.ls-ddmenu button').forEach(b=>
  b.addEventListener('click',()=>tutupSemuaMenu()));
 const selTerpilih=()=>{const out=[];
  if(rentang){for(let r=rentang.r1;r<=rentang.r2;r++)for(let c=rentang.c1;c<=rentang.c2;c++)out.push(COLS[c]+r)}
  else out.push(aktif);return out};
 const rentangAlamat=()=>rentang?COLS[rentang.c1]+rentang.r1+':'+COLS[rentang.c2]+rentang.r2:aktif;
 function terapkanFormat(ubah,teks){pushUndo();
  selTerpilih().forEach(a=>{formatSel[a]={...(formatSel[a]||{})};ubah(formatSel[a],a)});
  render();if(teks)pesan(teks+' diterapkan ke '+rentangAlamat()+'.')}
 // Undo/Redo + Copy/Paste (sama Latihan Bebas, aman: hanya isi grid soal ini).
 if($('ls-undo'))$('ls-undo').onclick=()=>{if(!undoStack.length)return;
  redoStack.push(snapshot());pulihkan(undoStack.pop());pesan('Urungkan selesai.')};
 if($('ls-redo'))$('ls-redo').onclick=()=>{if(!redoStack.length)return;
  undoStack.push(snapshot());pulihkan(redoStack.pop());pesan('Ulangi selesai.')};
 if($('ls-copy'))$('ls-copy').onclick=()=>{
  const rg=rentang?{...rentang}:{r1:pa(aktif).r,r2:pa(aktif).r,c1:pa(aktif).c,c2:pa(aktif).c};
  clipboard={rg,cells:{}};
  for(let r=rg.r1;r<=rg.r2;r++)for(let c=rg.c1;c<=rg.c2;c++){
   const a=COLS[c]+r;
   if(data[a]!==undefined||formatSel[a])
    clipboard.cells[(r-rg.r1)+','+(c-rg.c1)]={v:data[a],fmt:formatSel[a]?{...formatSel[a]}:null}}
  pesan('Salin '+COLS[rg.c1]+rg.r1+':'+COLS[rg.c2]+rg.r2+'. Ketuk sel tujuan lalu Tempel.');};
 if($('ls-paste'))$('ls-paste').onclick=()=>{
  if(!clipboard){pesan('Belum ada yang disalin. Pilih sel/rentang lalu Salin.');return}
  pushUndo();const tujuan=pa(aktif),dr=tujuan.r-clipboard.rg.r1,dc=tujuan.c-clipboard.rg.c1;
  let n=0;
  Object.entries(clipboard.cells).forEach(([k,isi])=>{const[rr,cc]=k.split(',').map(Number);
   const r=tujuan.r+rr,c=tujuan.c+cc;
   if(c>=26)return;
   while(ROWS<r)ROWS++;
   while(COLS.length<=c)COLS.push(String.fromCharCode(65+COLS.length));
   const a=COLS[c]+r;
   if(isi.v===undefined)delete data[a];else data[a]=geser(isi.v,dr,dc);
   if(isi.fmt)formatSel[a]={...isi.fmt};else delete formatSel[a];n++});
  sedangEdit=false;render();
  pesan('Tempel selesai, '+n+' sel. Referensi relatif bergeser, $ tetap.');};
 if($('ls-merge'))$('ls-merge').onclick=()=>{
  if(!rentang||(rentang.r1===rentang.r2&&rentang.c1===rentang.c2)){
   pesan('Seret dulu untuk memilih rentang, lalu Gabung & Tengah.');return}
  const tabrak=Object.values(merges).some(rg=>rentang.r1<=rg.r2&&rentang.r2>=rg.r1&&rentang.c1<=rg.c2&&rentang.c2>=rg.c1);
  if(tabrak){pesan('Rentang ini menimpa sel yang sudah digabung. Pisah Sel dulu.');return}
  pushUndo();merges[COLS[rentang.c1]+rentang.r1]={...rentang};
  aktif=COLS[rentang.c1]+rentang.r1;render();pesan('Sel digabung, isi sel kiri atas dipertahankan di tengah.');};
 if($('ls-unmerge'))$('ls-unmerge').onclick=()=>{
  const ada=Object.keys(merges).some(k=>{const rg=merges[k],q=pa(aktif);
   return q.c>=rg.c1&&q.c<=rg.c2&&q.r>=rg.r1&&q.r<=rg.r2});
  if(!ada){pesan('Sel ini tidak sedang digabung.');return}
  pushUndo();
  Object.keys(merges).forEach(k=>{const rg=merges[k],q=pa(aktif);
   if(q.c>=rg.c1&&q.c<=rg.c2&&q.r>=rg.r1&&q.r<=rg.r2)delete merges[k]});
  render();pesan('Pisah Sel selesai.');};
 // Bold/Italic/Underline: tampil di SEMUA sel terpilih (bukan sel aktif saja).
 [['ls-bold','bold','Tebal'],['ls-italic','italic','Miring'],['ls-underline','underline','Garis Bawah']]
 .forEach(([id,kunci,nama])=>{if($(id))$(id).onclick=()=>{
   const semua=selTerpilih().every(a=>(formatSel[a]||{})[kunci]);
   terapkanFormat(fs=>{if(semua)delete fs[kunci];else fs[kunci]=true},
    nama+(semua?' dimatikan':' dinyalakan'));}});
 document.querySelectorAll('[data-lsalign]').forEach(b=>b.onclick=()=>
  terapkanFormat(fs=>{fs.align=b.dataset.lsalign},'Alignment '+b.textContent.trim()));
 document.querySelectorAll('[data-lsfont]').forEach(b=>b.onclick=()=>
  terapkanFormat(fs=>{fs.font=b.dataset.lsfont},'Jenis huruf '+b.textContent.trim()));
 document.querySelectorAll('[data-lssize]').forEach(b=>b.onclick=()=>
  terapkanFormat(fs=>{fs.size=+b.dataset.lssize},'Ukuran huruf '+b.dataset.lssize));
 const WARNA_TEKS=['#000000','#b42318','#e07a1f','#f5b301','#217346','#0b7db8','#4361ee','#7a3ea1','#5b7488','#ffffff','#7f6000','#375623'];
 const WARNA_ISI=['#ffffff','#fff3cd','#fde2e2','#fbe4d5','#fff2cc','#e2efda','#d9edfb','#ddebf7','#e4dfec','#f2f2f2','#bfbfbf','#217346'];
 WARNA_TEKS.forEach(w=>{const b=document.createElement('button');b.type='button';
  b.style.background=w;b.title='Font Color '+w;b.setAttribute('aria-label','Font Color '+w);
  b.onclick=()=>{tutupSemuaMenu();terapkanFormat(fs=>{fs.color=w},'Warna Huruf')};
  $('ls-text-colors')?.appendChild(b)});
 WARNA_ISI.forEach(w=>{const b=document.createElement('button');b.type='button';
  b.style.background=w;b.title='Fill Color '+w;b.setAttribute('aria-label','Fill Color '+w);
  b.onclick=()=>{tutupSemuaMenu();terapkanFormat(fs=>{fs.bg=w},'Warna Isi')};
  $('ls-bg-colors')?.appendChild(b)});
 document.querySelectorAll('[data-lsborder]').forEach(b=>b.onclick=()=>{
  const gaya=b.dataset.lsborder,rg=rentang||{r1:pa(aktif).r,r2:pa(aktif).r,c1:pa(aktif).c,c2:pa(aktif).c};
  pushUndo();
  for(let r=rg.r1;r<=rg.r2;r++)for(let c=rg.c1;c<=rg.c2;c++){
   const a=COLS[c]+r;formatSel[a]={...(formatSel[a]||{})};
   if(gaya==='none')delete formatSel[a].border;
   else if(gaya==='all')formatSel[a].border='all';
   else if(gaya==='bottom'){if(r===rg.r2)formatSel[a].border='bottom';else delete formatSel[a].border}
   else if(gaya==='outside'){
    if(r===rg.r1||r===rg.r2||c===rg.c1||c===rg.c2)formatSel[a].border='all';
    else delete formatSel[a].border}}
  render();pesan('Garis Tepi diterapkan pada '+rentangAlamat()+'.');});
 document.querySelectorAll('[data-lsfmt]').forEach(b=>b.onclick=()=>
  terapkanFormat(fs=>{if(b.dataset.lsfmt==='general')delete fs.numFmt;else fs.numFmt=b.dataset.lsfmt},
   'Format Angka '+b.textContent.trim()));
 // Insert/Delete Rows & Columns: referensi rumus ikut bergeser.
 function geserRefStruktur(rumus,sumbu,di,delta){
  if(!rumus||rumus.trim()[0]!=='=')return rumus;
  const ses=(v,ujungAkhir,rentang)=>{ // delete di dalam rentang: menyusut, bukan #REF!
   if(delta>0)return v>=di?v+1:v;
   if(v>di)return v-1;
   if(v===di&&!rentang)return null;
   if(v===di&&ujungAkhir)return v-1;
   return v};
  return rumus.split(/("[^"]*")/).map(bagian=>bagian.startsWith('"')?bagian:
   bagian.replace(/(?<![A-Za-z0-9_$])(\$?)([A-Z])(\$?)(\d+)(?::(\$?)([A-Z])(\$?)(\d+))?(?!\()/gi,
   (m,d1,c,d2,r,d3,c2,d4,r2)=>{
    let ci=c.toUpperCase().charCodeAt(0)-65,ri=+r;
    if(c2!==undefined){let cj=c2.toUpperCase().charCodeAt(0)-65,rj=+r2;
     if(sumbu==='r'){ri=ses(ri,false,true);rj=ses(rj,true,true);if(rj<ri)return'#REF!'}
     else{ci=ses(ci,false,true);cj=ses(cj,true,true);if(cj<ci)return'#REF!'}
     if(ci<0||cj>25||ri<1)return'#REF!';
     return d1+String.fromCharCode(65+ci)+d2+ri+':'+d3+String.fromCharCode(65+cj)+d4+rj}
    if(sumbu==='r'){ri=ses(ri,false,false);if(ri===null)return'#REF!'}
    else{ci=ses(ci,false,false);if(ci===null)return'#REF!'}
    if(ci<0||ci>25||ri<1)return'#REF!';
    return d1+String.fromCharCode(65+ci)+d2+ri})).join('')}
 function sisipHapus(sumbu,delta){
  const q=pa(aktif),di=sumbu==='r'?q.r:q.c;
  if(delta<0&&(sumbu==='r'?ROWS:COLS.length)<=1){pesan('Tidak bisa menghapus yang terakhir.');return}
  if(delta>0&&sumbu==='c'&&COLS.length>=26){pesan('Kolom sudah paling banyak (Z).');return}
  const target=pa(root.dataset.target||'A1');
  if(adaSoal&&delta<0&&((sumbu==='r'&&di===target.r)||(sumbu==='c'&&di===target.c))){
   pesan('Baris/kolom sel target soal tidak bisa dihapus, nanti jawabanmu hilang.');return}
  pushUndo();
  const pindah=(r,c)=>{let nr=r,nc=c;
   if(sumbu==='r'&&(r>di||(delta>0&&r===di)))nr=r+delta;
   if(sumbu==='c'&&(c>di||(delta>0&&c===di)))nc=c+delta;
   return[nr,nc]};
  const dataBaru={},formatBaru={};
  const semuaSel=new Set([...Object.keys(data),...Object.keys(formatSel)]);
  semuaSel.forEach(a=>{const p=pa(a);
   if(delta<0&&((sumbu==='r'&&p.r===di)||(sumbu==='c'&&p.c===di)))return;
   const[nr,nc]=pindah(p.r,p.c),na=String.fromCharCode(65+nc)+nr;
   if(data[a]!==undefined)dataBaru[na]=geserRefStruktur(data[a],sumbu,di,delta);
   if(formatSel[a])formatBaru[na]={...formatSel[a]}});
  data=dataBaru;formatSel=formatBaru;
  const mergesBaru={};
  Object.entries(merges).forEach(([jangkar,rg])=>{
   const ses=(v,awal)=>delta>0?(v>=di?v+1:v):(v>di?v-1:v);
   let r1=rg.r1,r2=rg.r2,c1=rg.c1,c2=rg.c2;
   if(sumbu==='r'){r1=ses(r1);r2=ses(r2)}else{c1=ses(c1);c2=ses(c2)}
   if(r2<r1||c2<c1||(r1===r2&&c1===c2))return;
   mergesBaru[String.fromCharCode(65+c1)+r1]={r1,r2,c1,c2}});
  merges=mergesBaru;
  const sesIdx=v=>delta>0?(v>=di?v+1:v):(v>di?v-1:v);
  if(sumbu==='r'){ROWS+=delta;
   barisSembunyi=new Set([...barisSembunyi].filter(v=>!(delta<0&&v===di)).map(sesIdx))}
  else{if(delta>0)COLS.push(String.fromCharCode(65+COLS.length));else COLS.pop();
   kolomSembunyi=new Set([...kolomSembunyi].filter(v=>!(delta<0&&v===di)).map(sesIdx))}
  if(filterState){if(sumbu==='r'){filterState.r1=sesIdx(filterState.r1);filterState.r2=sesIdx(filterState.r2)}
   else{filterState.c1=sesIdx(filterState.c1);filterState.c2=sesIdx(filterState.c2);
    const cols={};Object.entries(filterState.cols).forEach(([c,v])=>{
     if(!(delta<0&&+c===di))cols[sesIdx(+c)]=v});filterState.cols=cols}
   terapkanFilter()}
  if(freeze){if(sumbu==='r')freeze.r=Math.max(0,sesIdx(freeze.r));
   else freeze.c=Math.max(0,sesIdx(freeze.c));
   if(!freeze.r&&!freeze.c)freeze=null}
  if(adaSoal){const[tr,tc]=pindah(target.r,target.c);
   root.dataset.target=String.fromCharCode(65+tc)+tr}
  const[ar,ac]=pindah(q.r,q.c);
  aktif=String.fromCharCode(65+Math.min(ac,COLS.length-1))+Math.min(ar,ROWS);
  rentang=null;sedangEdit=false;render();
  pesan((delta>0?'Sisipkan ':'Hapus ')+(sumbu==='r'?'Baris':'Kolom')+' selesai. Referensi rumus ikut bergeser.');}
 document.querySelectorAll('[data-lsinscell]').forEach(b=>b.onclick=()=>
  sisipHapus(b.dataset.lsinscell==='rows'?'r':'c',1));
 document.querySelectorAll('[data-lsdelcell]').forEach(b=>b.onclick=()=>
  sisipHapus(b.dataset.lsdelcell==='rows'?'r':'c',-1));
 // Insert Table: gaya tabel Excel pada rentang (judul hijau, baris belang).
 function rentangTerpakai(){let r1=1e9,r2=0,c1=1e9,c2=-1;
  Object.keys(data).forEach(a=>{if(!(data[a]||'').trim())return;const q=pa(a);
   r1=Math.min(r1,q.r);r2=Math.max(r2,q.r);c1=Math.min(c1,q.c);c2=Math.max(c2,q.c)});
  return c2<0?null:{r1,r2,c1,c2}}
 if($('ls-insert-table'))$('ls-insert-table').onclick=()=>{
  const rg=(rentang&&(rentang.r2>rentang.r1||rentang.c2>rentang.c1))?{...rentang}:rentangTerpakai();
  if(!rg||rg.r2<=rg.r1){pesan('Pilih rentang tabel minimal dua baris dulu (seret jari), lalu Sisipkan Tabel.');return}
  pushUndo();
  for(let r=rg.r1;r<=rg.r2;r++)for(let c=rg.c1;c<=rg.c2;c++){
   const a=COLS[c]+r;formatSel[a]={...(formatSel[a]||{}),
    table:r===rg.r1?'header':((r-rg.r1)%2===0?'band':undefined)};
   if(!formatSel[a].table)delete formatSel[a].table}
  rentang=rg;aktif=COLS[rg.c1]+rg.r1;render();
  pesan('Sisipkan Tabel selesai pada '+rentangAlamat()+': baris judul hijau, baris data belang.');};
 // Sort: hanya baris utuh (semua kolom) agar data sebaris tidak tercerai.
 function urutkan(arah){
  if(!rentang||rentang.r2<=rentang.r1||rentang.c1!==0||rentang.c2!==COLS.length-1){
   pesan('Sort butuh baris utuh: seret dari kolom '+COLS[0]+' sampai kolom '+COLS[COLS.length-1]+' untuk memilih baris-baris yang mau diurutkan, lalu Sort.');return}
  const tabrak=Object.values(merges).some(rg=>rentang.r1<=rg.r2&&rentang.r2>=rg.r1);
  if(tabrak){pesan('Sort tidak bisa pada baris yang ada sel gabungannya. Pisah Sel dulu.');return}
  const mulai=rentang.r1===1?2:rentang.r1;
  if(rentang.r2-mulai<1){pesan('Sort butuh minimal dua baris data di bawah judul.');return}
  const kolomKunci=pa(aktif).c;
  const baris=[];
  for(let r=mulai;r<=rentang.r2;r++){
   const sel=[];for(let c=0;c<COLS.length;c++){const a=COLS[c]+r;
    sel.push({v:data[a],fmt:formatSel[a]?{...formatSel[a]}:null})}
   let kunci;try{kunci=nilai(COLS[kolomKunci]+r)}catch(e){pesan(e.message);return}
   baris.push({r,sel,kunci})}
  pushUndo();
  const terurut=[...baris].sort((x,y)=>{
   const cmp=(typeof x.kunci==='number'&&typeof y.kunci==='number')
    ?x.kunci-y.kunci:String(x.kunci).localeCompare(String(y.kunci),'id',{numeric:true});
   return arah*cmp});
  const target=pa(root.dataset.target||'A1');let targetBaru=null;
  terurut.forEach((b,i)=>{const r=mulai+i;
   if(adaSoal&&b.r===target.r)targetBaru=r;
   b.sel.forEach((isi,c)=>{const a=COLS[c]+r;
    if(isi.v===undefined)delete data[a];else data[a]=isi.v;
    if(isi.fmt)formatSel[a]=isi.fmt;else delete formatSel[a]})});
  if(targetBaru)root.dataset.target=COLS[target.c]+targetBaru;
  render();
  pesan('Sort '+(arah>0?'A to Z':'Z to A')+' selesai menurut kolom '+COLS[kolomKunci]+', baris utuh ikut berpindah.');}
 if($('ls-sort-asc'))$('ls-sort-asc').onclick=()=>urutkan(1);
 if($('ls-sort-desc'))$('ls-sort-desc').onclick=()=>urutkan(-1);
 if($('ls-range'))$('ls-range').onclick=()=>{
  rangeMode=rangeMode?0:1;rangeStart=null;
  $('ls-range').textContent=rangeMode?'Ketuk sel awal…':'▦ Pilih Rentang';
  $('ls-range').classList.toggle('on',!!rangeMode);
  pesan(rangeMode?'Pilih Rentang: ketuk sel awal rentang.':'Pilih Rentang mati.');};
 // Filter gaya Latihan Bebas: tombol ⧩ di judul kolom + pilihan nilai.
 function terapkanFilter(){
  barisSembunyi=new Set();
  if(!filterState)return;
  for(let r=filterState.r1+1;r<=filterState.r2;r++){
   for(const c in filterState.cols){const boleh=filterState.cols[c];
    if(boleh&&!boleh.includes(tampil(COLS[+c]+r))){barisSembunyi.add(r);break}}}}
 function bukaMenuFilter(c,tombol){
  if(!filterState)return;
  const nilaiUnik=[];
  for(let r=filterState.r1+1;r<=filterState.r2;r++){const t=tampil(COLS[c]+r);
   if(!nilaiUnik.includes(t))nilaiUnik.push(t)}
  const boleh=filterState.cols[c]||null,menu=$('ls-filter-menu');
  menu.innerHTML='<b>Filter '+esc(tampil(COLS[c]+filterState.r1)||COLS[c])+'</b>'
   +nilaiUnik.map(v=>'<label><input type="checkbox" data-fval="'+esc(v)+'"'
     +(!boleh||boleh.includes(v)?' checked':'')+'>'+esc(v==='' ?'(kosong)':v)+'</label>').join('')
   +'<div class="ls-filter-aksi"><button type="button" class="utama" id="ls-filter-ok">OK</button>'
   +'<button type="button" id="ls-filter-bersih">Hapus Saringan</button></div>';
  menu.classList.add('open');posisikanPanel(menu,tombol);
  $('ls-filter-ok').onclick=()=>{pushUndo();
   const dipilih=[...menu.querySelectorAll('[data-fval]:checked')].map(x=>x.dataset.fval);
   if(dipilih.length===nilaiUnik.length)delete filterState.cols[c];
   else filterState.cols[c]=dipilih;
   tutupSemuaMenu();terapkanFilter();render();
   pesan('Filter kolom '+COLS[c]+' diterapkan. Baris yang tidak cocok disembunyikan.');};
  $('ls-filter-bersih').onclick=()=>{pushUndo();delete filterState.cols[c];
   tutupSemuaMenu();terapkanFilter();render();
   pesan('Hapus Saringan kolom '+COLS[c]+'.');};}
 if($('ls-filter'))$('ls-filter').onclick=()=>{
  if(filterState){pushUndo();filterState=null;terapkanFilter();render();
   pesan('Filter dimatikan, semua baris tampil lagi.');return}
  const rg=(rentang&&rentang.r2>rentang.r1)?{...rentang}:rentangTerpakai();
  if(!rg||rg.r2<=rg.r1){pesan('Pilih rentang tabel dengan judul dulu (seret jari), lalu Data > Filter.');return}
  pushUndo();filterState={...rg,cols:{}};terapkanFilter();render();
  pesan('Filter aktif pada '+COLS[rg.c1]+rg.r1+':'+COLS[rg.c2]+rg.r2+'. Ketuk tombol ⧩▾ di judul kolom untuk memilih nilai yang ditampilkan.');};
 if($('ls-clear-filter'))$('ls-clear-filter').onclick=()=>{
  if(!filterState){pesan('Filter belum aktif.');return}
  pushUndo();filterState.cols={};terapkanFilter();render();
  pesan('Hapus Saringan: semua baris tampil lagi.');};
 // View: Freeze Panes, Hide & Unhide, Gridlines.
 document.querySelectorAll('[data-lsfreeze]').forEach(b=>b.onclick=()=>{
  const mode=b.dataset.lsfreeze,q=pa(aktif);
  if(mode==='sel'&&q.r===1&&q.c===0){
   pesan('Bekukan Panel: ketuk sel di bawah-kanan judul dulu, misalnya B2, lalu Bekukan Panel.');return}
  pushUndo();
  if(mode==='off')freeze=null;
  else if(mode==='top')freeze={r:1,c:0};
  else if(mode==='first')freeze={r:0,c:1};
  else freeze={r:q.r-1,c:q.c};
  render();
  pesan(freeze?'Bekukan Panel aktif: baris/kolom judul tetap terlihat saat tabel digeser.'
   :'Unfreeze Panes: bekukan dimatikan.');});
 document.querySelectorAll('[data-lshide]').forEach(b=>b.onclick=()=>{
  const mode=b.dataset.lshide,target=pa(root.dataset.target||'A1');
  if(mode==='rows'||mode==='cols'){
   const rg=rentang||{r1:pa(aktif).r,r2:pa(aktif).r,c1:pa(aktif).c,c2:pa(aktif).c};
   if(adaSoal&&mode==='rows'&&target.r>=rg.r1&&target.r<=rg.r2){
    pesan('Baris sel target soal tidak bisa disembunyikan, nanti jawabanmu tidak terlihat.');return}
   if(adaSoal&&mode==='cols'&&target.c>=rg.c1&&target.c<=rg.c2){
    pesan('Kolom sel target soal tidak bisa disembunyikan, nanti jawabanmu tidak terlihat.');return}
   pushUndo();
   if(mode==='rows')for(let r=rg.r1;r<=rg.r2;r++)barisSembunyi.add(r);
   else for(let c=rg.c1;c<=rg.c2;c++)kolomSembunyi.add(c);
   render();pesan((mode==='rows'?'Sembunyikan Baris':'Sembunyikan Kolom')+' selesai. Tampilan > Sembunyi & Tampilkan untuk menampilkan lagi.');
   return}
  pushUndo();
  if(mode==='unrows'){barisSembunyi=new Set();if(filterState)terapkanFilter()}
  else kolomSembunyi=new Set();
  render();pesan(mode==='unrows'?'Tampilkan Baris: semua baris tampil lagi.'
   :'Tampilkan Kolom: semua kolom tampil lagi.');});
 if($('ls-gridlines'))$('ls-gridlines').onclick=()=>{
  const mati=$('grid').classList.toggle('tanpa-grid');
  $('ls-gridlines').classList.toggle('on',mati);
  pesan(mati?'Gridlines disembunyikan.':'Gridlines ditampilkan.');};
 document.querySelectorAll('[data-lsautosum]').forEach(b=>b.onclick=()=>{
  if(rentang&&(rentang.r2>rentang.r1||rentang.c2>rentang.c1)){
   // Tulis di bawah (rentang tegak) / kanan (rentang mendatar), bukan
   // di sel aktif di dalam rentang yang membuat rumus melingkar.
   const tegak=rentang.c1===rentang.c2;
   const tr=tegak?rentang.r2+1:rentang.r1,tc=tegak?rentang.c1:rentang.c2+1;
   while(ROWS<tr)ROWS++;
   while(COLS.length<=tc&&COLS.length<26)COLS.push(String.fromCharCode(65+COLS.length));
   const tujuan=COLS[tc]+tr;pushUndo();
   data[tujuan]='='+b.dataset.lsautosum+'('+COLS[rentang.c1]+rentang.r1+':'+COLS[rentang.c2]+rentang.r2+')';
   aktif=tujuan;rentang=null;sedangEdit=false;render();
   $('pesan').textContent='AutoSum '+b.dataset.lsautosum+' ditulis di '+tujuan+'.';
   return}
  if(!editSnapshot){editAwal=data[aktif]||'';pushUndo();editSnapshot=true}
  sedangEdit=true;
  f.value='='+b.dataset.lsautosum+'(';data[aktif]=f.value;render();f.focus();});
 document.querySelectorAll('[data-lschart]').forEach(b=>b.onclick=()=>{
  const items=[];
  selTerpilih().forEach(a=>{try{const v=nilai(a);if(typeof v==='number'){
   const p=pa(a);let label=a;
   if(p.c>0){const kiri=tampil(COLS[p.c-1]+p.r);if(kiri&&!/^-?[0-9.,%]+$/.test(kiri))label=kiri}
   items.push({label,v})}}catch(e){}});
  if(!items.length){$('pesan').textContent='Pilih rentang berisi angka dulu, lalu Sisipkan Grafik.';return}
  const kotak=$('ls-chart'),cv=$('ls-chart-canvas'),ctx=cv.getContext('2d');
  kotak.hidden=false;ctx.clearRect(0,0,cv.width,cv.height);
  const maks=Math.max(...items.map(x=>Math.abs(x.v)),1),warna=['#217346','#f2c94c','#2f80ed','#eb5757','#9b51e0','#f2994a'];
  ctx.font='14px Arial';ctx.fillStyle='#173d2a';
  if(b.dataset.lschart==='pie'){
   let sudut=-Math.PI/2;const total=items.reduce((a,x)=>a+Math.abs(x.v),0)||1;
   items.forEach((x,i)=>{const besar=Math.abs(x.v)/total*Math.PI*2;
    ctx.beginPath();ctx.moveTo(300,170);ctx.arc(300,170,140,sudut,sudut+besar);ctx.closePath();
    ctx.fillStyle=warna[i%warna.length];ctx.fill();sudut+=besar;
    ctx.fillStyle='#173d2a';ctx.fillText(x.label+' '+fmt(x.v),20,30+i*22)});}
  else if(b.dataset.lschart==='line'){
   ctx.strokeStyle='#217346';ctx.lineWidth=3;ctx.beginPath();
   items.forEach((x,i)=>{const px=50+i*(500/Math.max(1,items.length-1)),py=320-Math.abs(x.v)/maks*270;
    i?ctx.lineTo(px,py):ctx.moveTo(px,py)});ctx.stroke();
   items.forEach((x,i)=>{const px=50+i*(500/Math.max(1,items.length-1)),py=320-Math.abs(x.v)/maks*270;
    ctx.fillStyle='#f2c94c';ctx.beginPath();ctx.arc(px,py,6,0,7);ctx.fill();
    ctx.fillStyle='#173d2a';ctx.fillText(x.label,px-10,345)});}
  else{const lebar=Math.min(80,500/items.length);
   const vMax=Math.max(...items.map(x=>x.v),0),vMin=Math.min(...items.map(x=>x.v),0),span=(vMax-vMin)||1;
   const y0=320-270*(0-vMin)/span;
   ctx.strokeStyle='#5b7488';ctx.beginPath();ctx.moveTo(40,y0);ctx.lineTo(580,y0);ctx.stroke();
   items.forEach((x,i)=>{const tinggi=270*x.v/span;
    ctx.fillStyle=warna[i%warna.length];
    ctx.fillRect(50+i*(500/items.length),Math.min(y0,y0-tinggi),lebar*.7,Math.abs(tinggi));
    ctx.fillStyle='#173d2a';ctx.fillText(x.label,50+i*(500/items.length),345);
    ctx.fillText(fmt(x.v),50+i*(500/items.length),x.v>=0?y0-tinggi-8:y0-tinggi+18)});}
  kotak.scrollIntoView({block:'center'});});
 if($('ls-chart-close'))$('ls-chart-close').onclick=()=>{$('ls-chart').hidden=true};
 // Drag memilih rentang (sentuh/mouse) di grid soal.
 // Akar bug lama: pointermove memanggil render() yang mengganti td di
 // bawah jari, sehingga event click ketukan hilang dan rentang tertinggal.
 // Sekarang seretan hanya mengecat kelas di DOM; render sekali di akhir.
 // Ketukan satu sel (tanpa pindah sel) = pindah aktif, rentang lama hilang.
 let dragRentang=null,dragTimer=null;
 function selDariTitik(x,y){
  const el=document.elementFromPoint(x,y),td=el&&el.closest?el.closest('td[data-a]'):null;
  return td&&$('grid').contains(td)?pa(td.dataset.a):null}
 function catRentang(){
  $('grid').querySelectorAll('td[data-a]').forEach(td=>{const q=pa(td.dataset.a);
   td.classList.toggle('rentang',!!rentang&&q.c>=rentang.c1&&q.c<=rentang.c2&&q.r>=rentang.r1&&q.r<=rentang.r2)});
  if(rentang)$('addr').textContent=COLS[rentang.c1]+rentang.r1+':'+COLS[rentang.c2]+rentang.r2;}
 function geserOtomatis(){
  if(!dragRentang||!dragRentang.bergerak)return;
  const wrap=$('grid').parentElement,b=wrap.getBoundingClientRect(),M=24;
  let dx=0,dy=0;
  if(dragRentang.x>b.right-M)dx=9;else if(dragRentang.x<b.left+M)dx=-9;
  if(dragRentang.y>b.bottom-M)dy=9;else if(dragRentang.y<b.top+M)dy=-9;
  if(!dx&&!dy)return;
  wrap.scrollBy(dx,dy);
  const q=selDariTitik(dragRentang.x,dragRentang.y);
  if(q){dragRentang.akhir=q;
   rentang={r1:Math.min(dragRentang.awal.r,q.r),r2:Math.max(dragRentang.awal.r,q.r),
    c1:Math.min(dragRentang.awal.c,q.c),c2:Math.max(dragRentang.awal.c,q.c)};
   catRentang()}}
 $('grid').addEventListener('pointerdown',e=>{
  if(e.button!==undefined&&e.button>0)return;
  const td=e.target.closest('td[data-a]');
  if(!td||e.target.id==='handle'||e.target.closest('[data-filtercol]'))return;
  const q=pa(td.dataset.a);
  dragRentang={awal:q,akhir:q,bergerak:false,x:e.clientX,y:e.clientY};
  clearInterval(dragTimer);dragTimer=setInterval(geserOtomatis,60);});
 document.addEventListener('pointermove',e=>{
  if(!dragRentang||drag)return;
  dragRentang.x=e.clientX;dragRentang.y=e.clientY;
  const q=selDariTitik(e.clientX,e.clientY);
  if(!q)return;
  dragRentang.akhir=q;
  if(q.r!==dragRentang.awal.r||q.c!==dragRentang.awal.c)dragRentang.bergerak=true;
  if(dragRentang.bergerak){e.preventDefault();
   rentang={r1:Math.min(dragRentang.awal.r,q.r),r2:Math.max(dragRentang.awal.r,q.r),
    c1:Math.min(dragRentang.awal.c,q.c),c2:Math.max(dragRentang.awal.c,q.c)};
   catRentang();}});
 function akhirDragRentang(batal){
  if(!dragRentang)return;
  const d=dragRentang;dragRentang=null;
  clearInterval(dragTimer);dragTimer=null;
  abaikanKlikSampai=Date.now()+500;
  if(batal){render();return}
  if(!d.bergerak){
   // Ketukan/klik satu sel: aktif pindah ke sel itu, rentang lama hilang.
   klikSel(COLS[d.awal.c]+d.awal.r);return}
  aktif=COLS[rentang.c1]+rentang.r1;sedangEdit=false;render();
  pesan('Rentang '+$('addr').textContent+' terpilih. Terapkan Tebal, Garis Tepi, Gabung & Tengah, Sisipkan Tabel, atau Sisipkan Grafik.');}
 document.addEventListener('pointerup',()=>akhirDragRentang(false));
 document.addEventListener('pointercancel',()=>akhirDragRentang(true));
 $('grid').addEventListener('contextmenu',e=>{
  if(e.target.closest&&e.target.closest('td[data-a]'))e.preventDefault()});
 // Contoh Kantin/Kosongkan hanya Excel Mini bebas, bukan soal siswa.
 if($('contoh'))$('contoh').onclick=()=>{pushUndo();data={...contoh};formatSel={};merges={};filterState=null;barisSembunyi=new Set();kolomSembunyi=new Set();rentang=null;aktif='D2';sedangEdit=false;render()};
 if($('tambahbaris'))$('tambahbaris').onclick=()=>{pushUndo();ROWS++;render()};
 if($('tambahkolom'))$('tambahkolom').onclick=()=>{if(COLS.length<26){pushUndo();COLS.push(String.fromCharCode(65+COLS.length));render()}};
 if($('kosong'))$('kosong').onclick=()=>{pushUndo();data={};formatSel={};merges={};filterState=null;barisSembunyi=new Set();kolomSembunyi=new Set();freeze=null;rentang=null;aktif='A1';sedangEdit=false;render()};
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
  kotak.classList.remove('hidden');kotak.textContent='Petunjuk: '+petunjuk[dipakai];dipakai++;segarkanPetunjuk();};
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
