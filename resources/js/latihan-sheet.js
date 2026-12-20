// Latihan Sheet baru: pola Excel Mini v8 (lebar otomatis, fx fungsi saja,
// klik sel sisip alamat, titik dua manual, drag titik hijau ke bawah).
const root=document.getElementById('latihan-sheet');
if(root){
 const tabelAwal=JSON.parse(root.dataset.tabel||'[]');
 let data={},aktif=root.dataset.target||'B4',sedangEdit=false,drag=null;
 const huruf=i=>String.fromCharCode(65+i);
 let cols=Math.max(...tabelAwal.map(r=>r.length),2),rows=tabelAwal.length;
 tabelAwal.forEach((r,ri)=>r.forEach((v,ci)=>{if(v!==''&&v!==null)data[huruf(ci)+(ri+1)]=String(v)}));
 const rumus=document.getElementById('ls-rumus'),alamat=document.getElementById('ls-alamat');
 const nilai=a=>{const raw=(data[a]||'').trim();if(!raw)return 0;const n=Number(raw.replace(/\./g,''));return isNaN(n)?raw:n};
 function tampil(a){const raw=(data[a]||'').trim();return raw.startsWith('=')?raw:raw}
 function render(){
  const ukur=document.createElement('canvas').getContext('2d');ukur.font='14px Arial';
  const lebar=[];for(let c=0;c<cols;c++){let m=40;for(let r=1;r<=rows;r++)m=Math.max(m,ukur.measureText(tampil(huruf(c)+r)).width);
   lebar.push(Math.min(260,Math.max(72,Math.ceil(m*1.15)+24)))}
  let h='<tr><th class="border bg-emerald-800 text-white p-1"></th>';
  for(let c=0;c<cols;c++)h+=`<th class="border bg-emerald-800 text-white p-1" style="width:${lebar[c]}px">${huruf(c)}</th>`;
  h+='</tr>';
  for(let r=1;r<=rows;r++){h+=`<tr><td class="border bg-emerald-50 text-center p-1">${r}</td>`;
   for(let c=0;c<cols;c++){const a=huruf(c)+r,target=a===root.dataset.target;
    h+=`<td data-a="${a}" class="border p-2 relative cursor-pointer ${target?'bg-yellow-100':''} ${a===aktif?'outline outline-2 outline-emerald-600':''}">${tampil(a).replace(/</g,'&lt;')}${a===aktif?'<span data-drag="1" class="absolute right-0 bottom-0 w-3 h-3 bg-emerald-600 cursor-ns-resize"></span>':''}</td>`}
   h+='</tr>'}
  document.getElementById('ls-grid').innerHTML=h;
  alamat.textContent=aktif;
  if(!sedangEdit)rumus.value=data[aktif]||'';
 }
 document.getElementById('ls-grid').addEventListener('pointerdown',e=>{
  const td=e.target.closest('td[data-a]');if(!td)return;
  if(e.target.dataset.drag){drag=aktif;return}
  const a=td.dataset.a;
  if(sedangEdit&&rumus.value.startsWith('=')&&a!==aktif){rumus.value+=a;rumus.focus();return}
  aktif=a;render();rumus.focus();
 });
 document.addEventListener('pointerup',e=>{
  if(!drag)return;const el=document.elementFromPoint(e.clientX,e.clientY);
  const td=el&&el.closest?el.closest('td[data-a]'):null;const dari=drag;drag=null;
  if(td){const c1=dari[0],r1=+dari.slice(1),c2=td.dataset.a[0],r2=+td.dataset.a.slice(1);
   if(c1===c2&&r2>r1)for(let r=r1+1;r<=r2;r++)data[c1+r]=(data[dari]||'').replace(/([A-Z])(\d+)/g,(m,c,n)=>c+(+n+(r-r1)));}
  render();
 });
 rumus.addEventListener('input',()=>{sedangEdit=true;data[aktif]=rumus.value});
 rumus.addEventListener('change',()=>{sedangEdit=false;render()});
 const menu=document.getElementById('ls-fx-menu');
 document.getElementById('ls-fx').onclick=()=>menu.classList.toggle('hidden');
 menu.querySelectorAll('.ls-fungsi').forEach(b=>b.onclick=()=>{
  rumus.value='='+b.dataset.fungsi+'(';sedangEdit=true;data[aktif]=rumus.value;
  menu.classList.add('hidden');rumus.focus();});
 document.getElementById('ls-tambah-baris').onclick=()=>{rows++;render()};
 document.getElementById('ls-tambah-kolom').onclick=()=>{cols++;render()};
 document.getElementById('ls-reset').onclick=()=>location.reload();
 const form=document.getElementById('ls-form');
 if(form)form.addEventListener('submit',()=>{document.getElementById('ls-rumus-kirim').value=data[root.dataset.target]||rumus.value});
 const petunjuk=JSON.parse(root.dataset.petunjuk||'[]');
 let dipakai=+(document.getElementById('ls-petunjuk-kirim')?.value||0);
 const tombol=document.getElementById('ls-petunjuk');
 function segarkanPetunjuk(){
  document.getElementById('ls-petunjuk-tanda').textContent='Petunjuk dipakai: '+dipakai;
  const kirim=document.getElementById('ls-petunjuk-kirim');if(kirim)kirim.value=dipakai;
  if(tombol){tombol.disabled=dipakai>=3;
   tombol.textContent=dipakai>=3?'Petunjuk Habis':(dipakai?'Petunjuk Berikutnya ('+(dipakai+1)+' dari 3)':'Minta Petunjuk');}
 }
 if(tombol)tombol.onclick=()=>{
  if(dipakai>=3)return;const kotak=document.getElementById('ls-petunjuk-kotak');
  kotak.classList.remove('hidden');kotak.textContent='💡 '+petunjuk[dipakai];dipakai++;segarkanPetunjuk();};
 segarkanPetunjuk();render();
}
