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
 const contoh={A1:'Menu',B1:'Penjualan (Rp)',C1:'Diskon',D1:'Harga',A2:'Nasi bungkus',B2:'120000',C2:'10%',A3:'Mie goreng',B3:'85000',C3:'10%',A4:'Es teh',B4:'40000',C4:'10%',A5:'Gorengan',B5:'55000',C5:'10%',A6:'Total penjualan'};
 const dataSoal={};
 tabelAwal.forEach((r,ri)=>r.forEach((v,ci)=>{if(v!==''&&v!==null)dataSoal[String.fromCharCode(65+ci)+(ri+1)]=String(v)}));
 const $=id=>document.getElementById(id),f=$('formula');
 function pa(a){const m=a.match(/^([A-Z])(\d+)$/);return{c:COLS.indexOf(m[1]),r:+m[2]}}
 function nilai(a,seen){seen=seen||new Set();if(seen.has(a))throw Error('Rumus berputar.');seen.add(a);const raw=(data[a]||'').trim();if(!raw)return 0;if(raw[0]==='=')return hitung(raw.slice(1),seen);if(/^-?[0-9.,]+%$/.test(raw))return Number(raw.slice(0,-1).replace(',','.'))/100;const t=raw.trim();const n=/^-?\d{1,3}(\.\d{3})+(,\d+)?$/.test(t)?Number(t.replace(/\./g,'').replace(',','.')):Number(t.replace(',','.'));return isNaN(n)?raw:n}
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
 function tampil(a){const raw=(data[a]||'').trim();if(!raw)return'';if(raw[0]!=='=')return raw;try{return fmt(nilai(a))}catch(e){return'⚠'}}
 function render(){
  const ukur=document.createElement('canvas').getContext('2d');ukur.font='14px Arial';
  const lebar=COLS.map(c=>{let m=ukur.measureText(c).width;for(let r=1;r<=ROWS;r++)m=Math.max(m,ukur.measureText(tampil(c+r)).width);return Math.min(260,Math.max(64,Math.ceil(m*1.2)+28))});
  let h='<colgroup><col>'+lebar.map(()=>'<col>').join('')+'</colgroup><tr><th></th>'+COLS.map(c=>'<th>'+c+'</th>').join('')+'</tr>';
  const tertutup=new Set();
  Object.entries(merges).forEach(([jangkar,rg])=>{for(let r=rg.r1;r<=rg.r2;r++)for(let c=rg.c1;c<=rg.c2;c++){const a=COLS[c]+r;if(a!==jangkar)tertutup.add(a)}});
  for(let r=1;r<=ROWS;r++){if(barisSembunyi.has(r))continue;h+='<tr><td class="rn">'+r+'</td>';for(const c of COLS){const a=c+r;if(tertutup.has(a))continue;const t=tampil(a);
   const ci=COLS.indexOf(c),dalamRentang=rentang&&ci>=rentang.c1&&ci<=rentang.c2&&r>=rentang.r1&&r<=rentang.r2;
   const rgMerge=merges[a],fmtSel=formatSel[a]||{};
   const gaya=(fmtSel.bold?'font-weight:700;':'')+(fmtSel.align?'text-align:'+fmtSel.align+';':(rgMerge?'text-align:center;':''));
   h+='<td data-a="'+a+'"'+(rgMerge?' colspan="'+(rgMerge.c2-rgMerge.c1+1)+'" rowspan="'+(rgMerge.r2-rgMerge.r1+1)+'"':'')+(gaya?' style="'+gaya+'"':'')+' class="'+(a===aktif?'aktif ':'')+(dalamRentang?'rentang ':'')+(adaSoal&&a===root.dataset.target?'target ':'')+(/^-?[0-9.,%]+$/.test(t)?'num':'')+'">'+t.replace(/</g,'&lt;')+(a===aktif?'<span class="handle" id="handle"></span>':'')+'</td>'}h+='</tr>'}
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
  aktif=a;rentang=null;sedangEdit=false;render();f.focus();
 }
 f.addEventListener('focus',()=>{sedangEdit=true});
 f.addEventListener('input',()=>{sedangEdit=true;data[aktif]=f.value;render()});
 f.addEventListener('keydown',e=>{if(e.key==='Enter'){let v=f.value.trim();
  if(v[0]==='='){const b=(v.match(/\(/g)||[]).length,t=(v.match(/\)/g)||[]).length;if(b>t)v+=')'.repeat(b-t)}
  data[aktif]=v;sedangEdit=false;const p=pa(aktif);if(p.r<ROWS)aktif=COLS[p.c]+(p.r+1);render();f.focus()}});
 $('menu').innerHTML=FUNGSI.map(x=>'<button type="button" data-f="'+x+'">'+x+'</button>').join('');
 $('fxbtn').onclick=()=>{const m=$('menu');m.style.display=m.style.display==='block'?'none':'block'};
 $('menu').querySelectorAll('button').forEach(b=>b.onclick=()=>{sedangEdit=true;if(!f.value.trim())f.value='=';f.value+=b.dataset.f+'(';data[aktif]=f.value;$('menu').style.display='none';render();f.focus()});
 function geser(rumus,dr,dc){dc=dc||0;if(!rumus||rumus.trim()[0]!=='=')return rumus;
  return rumus.split(/("[^"]*")/).map(bagian=>bagian.startsWith('"')?bagian:
   bagian.replace(/(?<![A-Za-z0-9_$])(\$?)([A-Z])(\$?)(\d+)(?!\()/gi,(m,d1,c,d2,r)=>{
    const nc=d1?c.toUpperCase():String.fromCharCode(c.toUpperCase().charCodeAt(0)+dc);
    const nr=d2?+r:+r+dr;
    return(nc<'A'||nc>'Z'||nr<1)?'#REF!':d1+nc+d2+nr})).join('')}
 let drag=null;
 document.addEventListener('pointerdown',e=>{if(e.target.id==='handle'){e.preventDefault();drag=aktif}});
 document.addEventListener('pointerup',e=>{if(!drag)return;const el=document.elementFromPoint(e.clientX,e.clientY),td=el&&el.closest?el.closest('td[data-a]'):null,dari=drag;drag=null;
  if(td){const a=pa(dari),b=pa(td.dataset.a);
   for(let r=Math.min(a.r,b.r);r<=Math.max(a.r,b.r);r++)for(let c=Math.min(a.c,b.c);c<=Math.max(a.c,b.c);c++){
    if(r===a.r&&c===a.c)continue;data[COLS[c]+r]=geser(data[dari]||'',r-a.r,c-a.c)}
   aktif=td.dataset.a;rentang=null;sedangEdit=false}render()});

 // Ribbon hijau gaya Excel: tab + dropdown, drag rentang, Merge & Center,
 // format dasar, AutoSum, Filter, Insert Chart, Gridlines.
 document.querySelectorAll('[data-lstab]').forEach(b=>b.onclick=()=>{
  document.querySelectorAll('[data-lstab]').forEach(x=>x.classList.toggle('on',x===b));
  document.querySelectorAll('[data-lspanel]').forEach(x=>x.classList.toggle('on',x.dataset.lspanel===b.dataset.lstab));});
 document.querySelectorAll('[data-lsdd]').forEach(b=>b.onclick=e=>{e.stopPropagation();
  const m=$(b.dataset.lsdd),buka=m.classList.contains('open');
  document.querySelectorAll('.ls-ddmenu.open').forEach(x=>x.classList.remove('open'));
  if(!buka)m.classList.add('open');});
 document.addEventListener('click',e=>{if(!e.target.closest('.ls-dd'))
  document.querySelectorAll('.ls-ddmenu.open').forEach(x=>x.classList.remove('open'));});
 const selTerpilih=()=>{const out=[];
  if(rentang){for(let r=rentang.r1;r<=rentang.r2;r++)for(let c=rentang.c1;c<=rentang.c2;c++)out.push(COLS[c]+r)}
  else out.push(aktif);return out};
 if($('ls-merge'))$('ls-merge').onclick=()=>{
  if(!rentang||(rentang.r1===rentang.r2&&rentang.c1===rentang.c2)){
   $('pesan').textContent='Seret dulu untuk memilih rentang, lalu Merge & Center.';return}
  const tabrak=Object.values(merges).some(rg=>rentang.r1<=rg.r2&&rentang.r2>=rg.r1&&rentang.c1<=rg.c2&&rentang.c2>=rg.c1);
  if(tabrak){$('pesan').textContent='Rentang ini menimpa sel yang sudah digabung. Unmerge Cells dulu.';return}
  merges[COLS[rentang.c1]+rentang.r1]={...rentang};aktif=COLS[rentang.c1]+rentang.r1;render();};
 if($('ls-unmerge'))$('ls-unmerge').onclick=()=>{
  Object.keys(merges).forEach(k=>{const rg=merges[k],p=pa(aktif);
   if(p.c>=rg.c1&&p.c<=rg.c2&&p.r>=rg.r1&&p.r<=rg.r2)delete merges[k]});render();};
 if($('ls-bold'))$('ls-bold').onclick=()=>{selTerpilih().forEach(a=>{
  formatSel[a]={...(formatSel[a]||{}),bold:!(formatSel[a]||{}).bold}});render();};
 document.querySelectorAll('[data-lsalign]').forEach(b=>b.onclick=()=>{
  selTerpilih().forEach(a=>{formatSel[a]={...(formatSel[a]||{}),align:b.dataset.lsalign}});render();});
 if($('ls-insert-fn'))$('ls-insert-fn').onclick=()=>$('fxbtn').click();
 document.querySelectorAll('[data-lsautosum]').forEach(b=>b.onclick=()=>{
  if(rentang&&(rentang.r2>rentang.r1||rentang.c2>rentang.c1)){
   // Tulis di bawah (rentang tegak) / kanan (rentang mendatar), bukan
   // di sel aktif di dalam rentang yang membuat rumus melingkar.
   const tegak=rentang.c1===rentang.c2;
   const tr=tegak?rentang.r2+1:rentang.r1,tc=tegak?rentang.c1:rentang.c2+1;
   while(ROWS<tr)ROWS++;
   while(COLS.length<=tc&&COLS.length<26)COLS.push(String.fromCharCode(65+COLS.length));
   const tujuan=COLS[tc]+tr;
   data[tujuan]='='+b.dataset.lsautosum+'('+COLS[rentang.c1]+rentang.r1+':'+COLS[rentang.c2]+rentang.r2+')';
   aktif=tujuan;rentang=null;sedangEdit=false;render();
   $('pesan').textContent='AutoSum '+b.dataset.lsautosum+' ditulis di '+tujuan+'.';
   return}
  sedangEdit=true;
  f.value='='+b.dataset.lsautosum+'(';data[aktif]=f.value;render();f.focus();});
 if($('ls-filter'))$('ls-filter').onclick=()=>{
  const p=pa(aktif),nilaiAktif=tampil(aktif);
  if(p.r<2){$('pesan').textContent='Filter: ketuk sel data di bawah judul kolom dulu, lalu Filter.';return}
  barisSembunyi=new Set();
  for(let r=2;r<=ROWS;r++)if(tampil(COLS[p.c]+r)!==nilaiAktif)barisSembunyi.add(r);
  $('pesan').textContent='Filter '+COLS[p.c]+': hanya baris "'+nilaiAktif+'" yang tampil. Clear Filter untuk semua.';
  render();};
 if($('ls-clear-filter'))$('ls-clear-filter').onclick=()=>{barisSembunyi=new Set();render();};
 if($('ls-gridlines'))$('ls-gridlines').onclick=()=>$('grid').classList.toggle('tanpa-grid');
 document.querySelectorAll('[data-lschart]').forEach(b=>b.onclick=()=>{
  const items=[];
  selTerpilih().forEach(a=>{try{const v=nilai(a);if(typeof v==='number'){
   const p=pa(a);let label=a;
   if(p.c>0){const kiri=tampil(COLS[p.c-1]+p.r);if(kiri&&!/^-?[0-9.,%]+$/.test(kiri))label=kiri}
   items.push({label,v})}}catch(e){}});
  if(!items.length){$('pesan').textContent='Pilih rentang berisi angka dulu, lalu Insert Chart.';return}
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
 let dragRentang=null;
 $('grid').addEventListener('pointerdown',e=>{
  const td=e.target.closest('td[data-a]');
  if(!td||e.target.id==='handle'||(sedangEdit&&f.value.trim()[0]==='='))return;
  dragRentang=pa(td.dataset.a);});
 document.addEventListener('pointermove',e=>{
  if(!dragRentang)return;
  const el=document.elementFromPoint(e.clientX,e.clientY),td=el&&el.closest?el.closest('td[data-a]'):null;
  if(!td)return;const b=pa(td.dataset.a);
  rentang={r1:Math.min(dragRentang.r,b.r),r2:Math.max(dragRentang.r,b.r),
   c1:Math.min(dragRentang.c,b.c),c2:Math.max(dragRentang.c,b.c)};
  aktif=COLS[rentang.c1]+rentang.r1;render();});
 document.addEventListener('pointerup',()=>{
  if(dragRentang&&rentang&&(rentang.r1!==rentang.r2||rentang.c1!==rentang.c2))
   $('addr').textContent=COLS[rentang.c1]+rentang.r1+':'+COLS[rentang.c2]+rentang.r2;
  dragRentang=null;});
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
