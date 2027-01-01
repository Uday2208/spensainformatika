/* SPENSA Mini Excel — interaksi sisi klien. Parser rumus sendiri, tanpa eval, tanpa library eksternal.
   Data awal dari backend (opsional) dibaca dari window.SPENSAMiniExcel yang disuntikkan Blade. */
"use strict";
const $=id=>document.getElementById(id);
/* CSP live style-src 'self' memblokir atribut style= dari innerHTML,
   jadi gaya dinamis disimpan di data-gaya lalu diterapkan lewat CSSOM. */
function applyGaya(root){root.querySelectorAll("[data-gaya]").forEach(el=>{el.style.cssText=el.dataset.gaya})}
const LS="spensaMiniExcelV1", LSP="spensaMiniExcelProgressV1";
const FUNCS=["SUM","AVERAGE","MAX","MIN","COUNT","COUNTA","IF","SUMIF","COUNTIF","AVERAGEIF","MEDIAN","LARGE","SMALL","AND","OR","NOT","VLOOKUP","INDEX","MATCH","SQRT","ABS","ROUND","POWER","MOD","INT","PRODUCT"];
const FONT_FAMILIES=["Calibri","Arial","Georgia","Times New Roman","Courier New","Verdana"];
let uid=1;
function newSheet(name){return{id:uid++,name:name||"Sheet1",rows:60,cols:10,cells:{},merges:{},hiddenRows:[],hiddenCols:[],filter:null,freeze:null}}
let wb={sheets:[newSheet()],active:0};
let sel={r:0,c:0}, range=null, rangeMode=0, rangeStart=null, editingFormula=false;
let dragStart=null, dragCur=null, dragging=false, suppressClickUntil=0, dragXY=null, dragScrollTimer=null;
let fillSrc=null, fillCur=null, fillXY=null, fillTimer=null, filling=false;
let undoStack=[],redoStack=[];
const colName=c=>{let s="";c++;while(c>0){let m=(c-1)%26;s=String.fromCharCode(65+m)+s;c=(c-m-1)/26}return s};
const addr=(r,c)=>colName(c)+(r+1);
const key=(r,c)=>r+","+c;
const sheet=()=>wb.sheets[wb.active];
function cell(r,c){return sheet().cells[key(r,c)]||null}
function ensure(r,c){const k=key(r,c);if(!sheet().cells[k])sheet().cells[k]={v:""};return sheet().cells[k]}
function coveredBy(r,c){for(const k in sheet().merges){const[a,b]=k.split(",").map(Number),m=sheet().merges[k];if(r>=a&&r<=m.r2&&c>=b&&c<=m.c2&&!(r===a&&c===b))return[a,b]}return null}
function snapshot(){return JSON.stringify(wb)}
function pushUndo(){undoStack.push(snapshot());if(undoStack.length>50)undoStack.shift();redoStack=[];syncUndo()}
function syncUndo(){$("undoBtn").disabled=!undoStack.length;$("redoBtn").disabled=!redoStack.length}
function restore(s){wb=JSON.parse(s);sel={r:0,c:0};range=null;render();save()}
$("undoBtn").onclick=()=>{if(!undoStack.length)return;redoStack.push(snapshot());restore(undoStack.pop());syncUndo();msg("Urungkan selesai.","good")};
$("redoBtn").onclick=()=>{if(!redoStack.length)return;undoStack.push(snapshot());restore(redoStack.pop());syncUndo();msg("Ulangi selesai.","good")};
document.addEventListener("keydown",e=>{if((e.ctrlKey||e.metaKey)&&e.key.toLowerCase()==="z"){e.preventDefault();e.shiftKey?$("redoBtn").click():$("undoBtn").click()}});
function msg(t,cls){const m=$("msg");m.textContent=t;m.className=cls||""}
function save(){try{localStorage.setItem(LS,JSON.stringify(wb));const d=new Date();$("saveStatus").textContent="Tersimpan "+String(d.getHours()).padStart(2,"0")+":"+String(d.getMinutes()).padStart(2,"0")+":"+String(d.getSeconds()).padStart(2,"0")}catch(e){$("saveStatus").textContent="Gagal menyimpan di perangkat ini"}}
function load(){try{const s=localStorage.getItem(LS);if(!s)return;const w=JSON.parse(s);
 if(!w||!Array.isArray(w.sheets)||!w.sheets.length)throw new Error("rusak");
 w.sheets.forEach(sh=>{if(!sh||typeof sh.rows!=="number"||typeof sh.cols!=="number"||!sh.cells)throw new Error("rusak");
  sh.merges=sh.merges||{};sh.hiddenRows=sh.hiddenRows||[];sh.hiddenCols=sh.hiddenCols||[];sh.name=sh.name||"Sheet1"});
 wb=w;wb.active=Math.min(Math.max(wb.active||0,0),wb.sheets.length-1);
 uid=Math.max(...wb.sheets.map(x=>x.id||0))+1}catch(e){wb={sheets:[newSheet()],active:0};try{localStorage.removeItem(LS)}catch(_){}}}
/* ===== Mesin rumus: parser sendiri, tanpa eval ===== */
function tokenize(s){const t=[];let i=0;
 /* Pemisah Indonesia: bila ada ; di luar tanda kutip, koma adalah desimal
    dan ; pemisah argumen. Tanpa ;, koma pemisah argumen seperti biasa,
    kecuali rumus angka polos tanpa fungsi, mis. =1,5+1,5. */
 const noStr=s.replace(/"[^"]*"/g,"");
 const semi=noStr.includes(";");
 const decimalComma=semi||!/\(/.test(noStr);
 while(i<s.length){const ch=s[i];
 if(/\s/.test(ch)){i++;continue}
 if(/[0-9]/.test(ch)||(ch==="."&&/[0-9]/.test(s[i+1]||""))){let j=i;let seenDot=false;
  while(j<s.length&&/[0-9]/.test(s[j]))j++;
  if((s[j]==="."||(decimalComma&&s[j]===","))&&/[0-9]/.test(s[j+1]||"")){j++;while(j<s.length&&/[0-9]/.test(s[j]))j++}
  t.push({t:"num",v:parseFloat(s.slice(i,j).replace(",","."))});i=j;continue}
 if(ch==='"'){let j=s.indexOf('"',i+1);if(j<0)throw new Error("Tanda kutip belum ditutup");t.push({t:"str",v:s.slice(i+1,j)});i=j+1;continue}
 if(/[A-Za-z_$]/.test(ch)){let j=i;while(j<s.length&&/[A-Za-z0-9_$]/.test(s[j]))j++;const w=s.slice(i,j).toUpperCase();
   if(/^\$?[A-Z]+\$?[0-9]+$/.test(w)&&s[j]!=="("){const m=w.match(/^\$?([A-Z]+)\$?([0-9]+)$/);let c=0;for(const L of m[1])c=c*26+(L.charCodeAt(0)-64);t.push({t:"ref",r:+m[2]-1,c:c-1});}
   else t.push({t:"name",v:w});i=j;continue}
 const two=s.slice(i,i+2);if([">=","<=","<>"].includes(two)){t.push({t:"op",v:two});i+=2;continue}
 if("+-*/^%(),:<>=".includes(ch)||ch===";"){t.push({t:"op",v:ch});i++;continue}
 throw new Error("Tanda '"+ch+"' tidak dikenal");}
 t.push({t:"end"});return t}
function parseFormula(s){const toks=tokenize(s);let p=0;const peek=()=>toks[p],next=()=>toks[p++];
 function expect(v){if(peek().v!==v)throw new Error("Diharapkan '"+v+"'");next()}
 function expr(){return cmp()}
 function cmp(){let a=add();while([">","<",">=","<=","=","<>"].includes(peek().v)){const op=next().v;a={k:"bin",op,a,b:add()}}return a}
 function add(){let a=mul();while(peek().v==="+"||peek().v==="-"){const op=next().v;a={k:"bin",op,a,b:mul()}}return a}
 function mul(){let a=pow();while(peek().v==="*"||peek().v==="/"){const op=next().v;a={k:"bin",op,a,b:pow()}}return a}
 function pow(){let a=unary();if(peek().v==="^"){next();a={k:"bin",op:"^",a,b:pow()}}return a}
 function unary(){if(peek().v==="-"){next();return{k:"neg",a:unary()}}if(peek().v==="+"){next();return unary()}return postfix()}
 function postfix(){let a=primary();while(peek().v==="%"){next();a={k:"pct",a}}return a}
 function primary(){const tk=next();
  if(tk.t==="num")return{k:"num",v:tk.v};
  if(tk.t==="str")return{k:"str",v:tk.v};
  if(tk.t==="ref"){if(peek().v===":"){next();const e=next();if(e.t!=="ref")throw new Error("Rentang harus seperti B2:B6");return{k:"range",r1:Math.min(tk.r,e.r),c1:Math.min(tk.c,e.c),r2:Math.max(tk.r,e.r),c2:Math.max(tk.c,e.c)}}return{k:"ref",r:tk.r,c:tk.c}}
  if(tk.t==="name"){if(tk.v==="TRUE")return{k:"bool",v:true};if(tk.v==="FALSE")return{k:"bool",v:false};
   expect("(");const args=[];if(peek().v!==")"){args.push(expr());while(peek().v===","||peek().v===";"){next();args.push(expr())}}expect(")");return{k:"call",name:tk.v,args}}
  if(tk.v==="("){const a=expr();expect(")");return a}
  throw new Error("Rumus belum lengkap")}
 const ast=expr();if(peek().t!=="end")throw new Error("Ada sisa tanda di akhir rumus");return ast}
function rawVal(r,c,seen){const cl=cell(r,c);if(!cl||cl.v===""||cl.v==null)return null;
 const v=String(cl.v);
 if(v.startsWith("=")){seen=seen||new Set();const k=key(r,c);
  /* Penjaga melingkar di sini (bukan hanya di ref) agar =SUM(A1:A3) di A1
     berhenti dengan pesan ramah, bukan Maximum call stack. */
  if(seen.has(k))throw new Error("Rumus melingkar: sel "+addr(r,c)+" ikut menghitung dirinya sendiri. Ubah rumusnya agar tidak menunjuk sel itu.");
  seen.add(k);try{return evalAst(parseFormula(v.slice(1)),seen)}finally{seen.delete(k)}}
 if(/^-?[0-9]+([.,][0-9]+)?%?$/.test(v.trim())){let n=parseFloat(v.replace(",","."));if(v.trim().endsWith("%"))n/=100;return n}
 return v}
function num(x){if(x==null||x==="")return 0;if(typeof x==="boolean")return x?1:0;const n=Number(x);if(isNaN(n))throw new Error("Ada teks di tempat angka");return n}
function flat(x,seen){if(x&&x.__range){const out=[];for(let r=x.r1;r<=x.r2;r++)for(let c=x.c1;c<=x.c2;c++)out.push(rawVal(r,c,seen));return out}return[x]}
function critMatch(v,crit){
 if(v===null||v==="")return crit===""||crit===null;
 if(typeof crit==="string"){
  const m=crit.match(/^(>=|<=|<>|>|<|=)(.*)$/);
  if(m){const op=m[1],rest=m[2];const rn=Number(rest);
   const a=(typeof v==="number"&&rest.trim()!==""&&!isNaN(rn))?v:String(v).toLowerCase();
   const b=(typeof v==="number"&&rest.trim()!==""&&!isNaN(rn))?rn:rest.toLowerCase();
   return op===">"?a>b:op==="<"?a<b:op===">="?a>=b:op==="<="?a<=b:op==="="?a===b:a!==b}
  if(/[*?]/.test(crit)){const rx=new RegExp("^"+crit.replace(/[.+^${}()|[\]\\]/g,"\\$&").replace(/\*/g,".*").replace(/\?/g,".")+"$","i");
   return rx.test(String(v))}
  const cn=Number(crit);
  if(typeof v==="number"&&crit.trim()!==""&&!isNaN(cn))return v===cn;
  return String(v).toLowerCase()===crit.toLowerCase()}
 if(typeof crit==="boolean")return v===crit;
 return typeof v==="number"&&v===crit}
function rangeVals(x,seen){if(x&&x.__range){const out=[];
  for(let r=x.r1;r<=x.r2;r++){const row=[];for(let c=x.c1;c<=x.c2;c++)row.push(rawVal(r,c,seen));out.push(row)}return out}
 return[[x]]}
function eqVal(a,b){if(typeof a==="number"&&typeof b==="number")return a===b;
 if(a===null||b===null)return a===b;
 return String(a).toLowerCase()===String(b).toLowerCase()}
function evalAst(a,seen){seen=seen||new Set();
 switch(a.k){
  case"num":return a.v;case"str":return a.v;case"bool":return a.v;
  case"ref":{const k=key(a.r,a.c);if(seen.has(k))throw new Error("Rumus melingkar: sel "+addr(a.r,a.c)+" ikut menghitung dirinya sendiri. Ubah rumusnya agar tidak menunjuk sel itu.");seen.add(k);const v=rawVal(a.r,a.c,seen);seen.delete(k);return v}
  case"range":return{__range:1,r1:a.r1,c1:a.c1,r2:a.r2,c2:a.c2};
  case"neg":return -num(evalAst(a.a,seen));
  case"pct":return num(evalAst(a.a,seen))/100;
  case"bin":{const x=evalAst(a.a,seen),y=evalAst(a.b,seen);
   if([">","<",">=","<=","=","<>"].includes(a.op)){const xn=typeof x==="string"?x:num(x),yn=typeof y==="string"?y:num(y);
    return a.op===">"?xn>yn:a.op==="<"?xn<yn:a.op===">="?xn>=yn:a.op==="<="?xn<=yn:a.op==="="?xn===yn:xn!==yn}
   const xn=num(x),yn=num(y);
   if(a.op==="+")return xn+yn;if(a.op==="-")return xn-yn;if(a.op==="*")return xn*yn;
   if(a.op==="/"){if(yn===0)throw new Error("Tidak bisa dibagi nol");return xn/yn}
   if(a.op==="^")return Math.pow(xn,yn);break}
  case"call":{const name=a.name;
   if(name==="IF"){if(a.args.length<2)throw new Error("IF butuh syarat dan hasil");const cond=evalAst(a.args[0],seen);
     return cond?evalAst(a.args[1],seen):(a.args[2]?evalAst(a.args[2],seen):false)}
   if(name==="AND"||name==="OR"||name==="NOT"){
     let vs=[];for(const arg of a.args)vs=vs.concat(flat(evalAst(arg,seen),seen));
     vs=vs.filter(v=>typeof v==="boolean"||typeof v==="number");
     if(!vs.length)throw new Error(name+" butuh syarat benar/salah");
     if(name==="NOT"){if(vs.length!==1)throw new Error("NOT butuh satu syarat");return !vs[0]}
     return name==="AND"?vs.every(v=>!!v):vs.some(v=>!!v)}
   if(name==="SUMIF"||name==="COUNTIF"||name==="AVERAGEIF"){
     if(a.args.length<2)throw new Error(name+" butuh rentang dan kriteria");
     const critRows=rangeVals(evalAst(a.args[0],seen),seen);
     const crit=evalAst(a.args[1],seen);
     const sumRows=a.args[2]?rangeVals(evalAst(a.args[2],seen),seen):critRows;
     let total=0,count=0,numCount=0;
     critRows.forEach((row,i)=>row.forEach((v,j)=>{if(critMatch(v,crit)){
       count++;const sv=sumRows[i]&&sumRows[i][j];
       if(typeof sv==="number"){total+=sv;numCount++}}}));
     if(name==="COUNTIF")return count;
     if(name==="SUMIF")return total;
     if(!numCount)throw new Error("AVERAGEIF: tidak ada data yang cocok");
     return total/numCount}
   if(name==="MEDIAN"){
     let vs=[];for(const arg of a.args)vs=vs.concat(flat(evalAst(arg,seen),seen));
     vs=vs.filter(v=>typeof v==="number").sort((x,y)=>x-y);
     if(!vs.length)throw new Error("MEDIAN butuh angka");
     const mid=Math.floor(vs.length/2);
     return vs.length%2?vs[mid]:(vs[mid-1]+vs[mid])/2}
   if(name==="LARGE"||name==="SMALL"){
     if(a.args.length!==2)throw new Error(name+" butuh rentang dan urutan k");
     const vs=flat(evalAst(a.args[0],seen),seen).filter(v=>typeof v==="number")
       .sort((x,y)=>name==="LARGE"?y-x:x-y);
     const k=Math.floor(num(evalAst(a.args[1],seen)));
     if(k<1||k>vs.length)throw new Error(name+": urutan k di luar jumlah data");
     return vs[k-1]}
   if(name==="VLOOKUP"){
     if(a.args.length<3)throw new Error("VLOOKUP butuh nilai dicari, tabel, dan nomor kolom");
     const look=evalAst(a.args[0],seen);
     const table=rangeVals(evalAst(a.args[1],seen),seen);
     const colIdx=Math.floor(num(evalAst(a.args[2],seen)));
     const exact=a.args[3]===undefined?false:evalAst(a.args[3],seen);
     if(colIdx<1||colIdx>(table[0]?table[0].length:0))throw new Error("VLOOKUP: nomor kolom di luar tabel");
     if(exact===false||exact===0){
       for(const row of table)if(eqVal(row[0],look))return row[colIdx-1]===undefined?null:row[colIdx-1];
       throw new Error("N/A — "+look+" tidak ditemukan di kolom pertama tabel")}
     let best=null;
     for(const row of table){if(typeof row[0]==="number"&&typeof look==="number"&&row[0]<=look)best=row}
     if(!best)throw new Error("N/A — "+look+" tidak ditemukan di kolom pertama tabel");
     return best[colIdx-1]}
   if(name==="INDEX"){
     if(a.args.length<2)throw new Error("INDEX butuh rentang dan nomor baris");
     const rows=rangeVals(evalAst(a.args[0],seen),seen);
     const ri=Math.floor(num(evalAst(a.args[1],seen)));
     const ci=a.args[2]?Math.floor(num(evalAst(a.args[2],seen))):1;
     if(ri<1||ri>rows.length||ci<1||ci>(rows[0]?rows[0].length:0))throw new Error("INDEX: posisi di luar rentang");
     return rows[ri-1][ci-1]}
   if(name==="MATCH"){
     if(a.args.length<2)throw new Error("MATCH butuh nilai dicari dan rentang");
     const look=evalAst(a.args[0],seen);
     const vs=flat(evalAst(a.args[1],seen),seen);
     const exact=a.args[2]===undefined?1:evalAst(a.args[2],seen);
     if(exact===0||exact===false){const i=vs.findIndex(v=>eqVal(v,look));
       if(i<0)throw new Error("N/A — "+look+" tidak ditemukan");return i+1}
     let best=-1;vs.forEach((v,i)=>{if(typeof v==="number"&&typeof look==="number"&&v<=look)best=i});
     if(best<0)throw new Error("N/A — "+look+" tidak ditemukan");return best+1}
   if(!FUNCS.includes(name))throw new Error("Function "+name+" belum didukung. Pakai: "+FUNCS.join(", "));
   let vals=[];for(const arg of a.args)vals=vals.concat(flat(evalAst(arg,seen),seen));
   const nums=vals.filter(v=>typeof v==="number");
   if(name==="SUM")return nums.reduce((s,v)=>s+v,0);
   if(name==="AVERAGE"){if(!nums.length)throw new Error("Tidak ada angka untuk dirata-rata");return nums.reduce((s,v)=>s+v,0)/nums.length}
   if(name==="MAX")return nums.length?Math.max(...nums):0;
   if(name==="MIN")return nums.length?Math.min(...nums):0;
   if(name==="COUNT")return nums.length;
   if(name==="COUNTA")return vals.filter(v=>v!==null&&v!=="").length;
   if(name==="PRODUCT"){if(!nums.length)throw new Error("PRODUCT butuh angka");return nums.reduce((s,v)=>s*v,1)}
   const one=()=>{if(vals.length!==1||typeof vals[0]!=="number")throw new Error(name+" butuh satu angka");return vals[0]};
   if(name==="SQRT"){const x=one();if(x<0)throw new Error("SQRT tidak bisa untuk angka negatif");return Math.sqrt(x)}
   if(name==="ABS")return Math.abs(one());
   if(name==="INT")return Math.floor(one());
   if(name==="ROUND"){if(vals.length<1||vals.length>2||typeof vals[0]!=="number")throw new Error("ROUND butuh angka dan jumlah desimal");
     const d=vals.length===2?num(vals[1]):0,f=Math.pow(10,d);return Math.round(vals[0]*f)/f}
   if(name==="POWER"){if(vals.length!==2)throw new Error("POWER butuh dua angka: POWER(angka;pangkat)");return Math.pow(num(vals[0]),num(vals[1]))}
   if(name==="MOD"){if(vals.length!==2)throw new Error("MOD butuh dua angka: MOD(angka;pembagi)");
     const y=num(vals[1]);if(y===0)throw new Error("MOD tidak bisa dibagi nol");const x=num(vals[0]);return x-y*Math.floor(x/y)}
  }}
 throw new Error("Rumus tidak bisa dihitung")}
function displayVal(r,c){const cl=cell(r,c);if(!cl||cl.v===""||cl.v==null)return{text:""};
 try{const v=rawVal(r,c,new Set());
  if(v==null)return{text:""};
  if(typeof v==="boolean")return{text:v?"TRUE":"FALSE"};
  if(typeof v==="number"){const fmt=cl.fmt||"general";let text;
   if(fmt==="number")text=v.toLocaleString("id-ID",{minimumFractionDigits:2,maximumFractionDigits:2});
   else if(fmt==="currency")text="Rp"+Math.round(v).toLocaleString("id-ID");
   else if(fmt==="percentage")text=(Math.round(v*10000)/100).toString().replace(".",",")+"%";
   else if(fmt==="date"){const d=new Date(Date.UTC(1899,11,30)+Math.round(v)*864e5);
     text=String(d.getUTCDate()).padStart(2,"0")+"/"+String(d.getUTCMonth()+1).padStart(2,"0")+"/"+d.getUTCFullYear()}
   else text=String(Math.round(v*1e10)/1e10);
   return{text,num:v}}
  return{text:String(v)}}
 catch(e){const m=(e instanceof RangeError||/call stack/i.test(e.message||""))
   ?"Rumus melingkar: sel ini ikut menghitung dirinya sendiri. Ubah rumusnya agar tidak menunjuk sel itu.":e.message;
  return{text:"#"+m,err:m}}}

/* ===== Grid ===== */
function inRange(r,c){return range&&r>=range.r1&&r<=range.r2&&c>=range.c1&&c<=range.c2}
function rowFilteredOut(r){const f=sheet().filter;if(!f||r<=f.r1||r>f.r2)return false;
 for(const c in f.cols){const allowed=f.cols[c];if(!allowed)continue;
  if(!allowed.includes(displayVal(r,+c).text))return true}
 return false}
function render(){
 const sh=sheet(),g=$("grid");
 const hiddenRows=new Set(sh.hiddenRows||[]),hiddenCols=new Set(sh.hiddenCols||[]);
 const frz=sh.freeze||null;
 let h="<col data-w='38'>";
 for(let c=0;c<sh.cols;c++)h+="<col data-w='84'>";
 h+="<tr><th class='rowh'></th>";
 for(let c=0;c<sh.cols;c++){if(hiddenCols.has(c)){h+="<th data-gaya='display:none'></th>";continue}
  h+="<th"+(frz&&c<frz.c?" data-gaya='position:sticky;left:"+(38+c*84)+"px;z-index:4'":"")+">"+colName(c)+"</th>"}h+="</tr>";
 for(let r=0;r<sh.rows;r++){
  if(hiddenRows.has(r)||rowFilteredOut(r))continue;
  h+="<tr><th class='rowh'"+(frz&&r<frz.r?" data-gaya='top:"+(34+r*34)+"px;z-index:5'":"")+">"+(r+1)+"</th>";
  for(let c=0;c<sh.cols;c++){if(hiddenCols.has(c))continue;
   const cov=coveredBy(r,c);if(cov)continue;
   const cl=cell(r,c),m=sh.merges[key(r,c)],d=displayVal(r,c);
   let st="";if(cl){if(cl.bold)st+="font-weight:800;";if(cl.italic)st+="font-style:italic;";
    if(cl.underline)st+="text-decoration:underline;";
    if(cl.fontSize)st+="font-size:"+Math.min(28,Math.max(8,+cl.fontSize||14))+"px;";
    if(cl.fontFamily&&FONT_FAMILIES.includes(cl.fontFamily))st+='font-family:"'+cl.fontFamily+'",sans-serif;';
    st+="text-align:"+((["left","center","right"].includes(cl.align)?cl.align:(d.num!==undefined?"right":"left")))+";";
    if(/^#[0-9a-fA-F]{6}$/.test(cl.color||""))st+="color:"+cl.color+";";
    if(/^#[0-9a-fA-F]{6}$/.test(cl.bg||""))st+="background:"+cl.bg+";";
    if(cl.borders){for(const sd of["top","right","bottom","left"])
      if(cl.borders[sd])st+="border-"+sd+":2px solid #323130;"}
    else if(cl.border==="bottom")st+="border-bottom:2px solid #323130;";
     else if(cl.border)st+="border:2px solid #323130;"}
   const isFrz=frz&&(r<frz.r||c<frz.c);
   if(isFrz){if(r<frz.r)st+="top:"+(34+r*34)+"px;";if(c<frz.c)st+="left:"+(38+c*84)+"px;"}
   const cls=[r===sel.r&&c===sel.c?"sel":"",inRange(r,c)?"inrange":"",d.err?"err":"",isFrz?"frz":""].join(" ");
   const fbtn=(sh.filter&&r===sh.filter.r1&&c>=sh.filter.c1&&c<=sh.filter.c2)
     ?"<button class='fbtn' data-filtercol='"+c+"' title='Saring'>⧩▾</button>":"";
   h+="<td data-r='"+r+"' data-c='"+c+"' class='"+cls+"' data-gaya='"+st+"'"+(m?" colspan='"+(m.c2-c+1)+"' rowspan='"+(m.r2-r+1)+"'":"")+">"+escapeHtml(d.text)+fbtn+"</td>"}
  h+="</tr>"}
 g.innerHTML=h;
 /* CSP live style-src 'self' memblokir atribut style= dari innerHTML,
    jadi format sel diterapkan lewat CSSOM sesudah render. */
 applyGaya(g);
 g.querySelectorAll("col[data-w]").forEach(el=>{el.style.width=el.dataset.w+"px"});
 g.querySelectorAll("td").forEach(td=>{
  td.addEventListener("click",()=>{if(Date.now()<suppressClickUntil)return;onCellTap(+td.dataset.r,+td.dataset.c)});
 });
 g.querySelectorAll("[data-filtercol]").forEach(b=>{
  b.addEventListener("pointerdown",e=>e.stopPropagation());
  b.addEventListener("click",e=>{e.stopPropagation();openFilterMenu(+b.dataset.filtercol,b)});
 });
 renderTabs();syncBar();positionHandle();
}

/* ===== Seret jari/mouse memilih rentang (Pointer Events) =====
   Sel memakai touch-action:none, jadi seretan jari memilih rentang,
   bukan menggeser halaman/grid. Selama seret, kelas highlight diubah
   langsung di DOM tanpa render() ulang agar seretan tidak putus. */
function cellFromPoint(x,y){
 const el=document.elementFromPoint(x,y);
 const td=el&&el.closest?el.closest("td"):null;
 if(!td||!$("grid").contains(td))return null;
 let r=+td.dataset.r,c=+td.dataset.c;
 const m=sheet().merges[key(r,c)];
 if(m){const b=td.getBoundingClientRect();
  c=Math.min(m.c2,c+Math.floor((x-b.left)/b.width*(m.c2-c+1)));
  r=Math.min(m.r2,r+Math.floor((y-b.top)/b.height*(m.r2-r+1)));}
 return{r,c};
}
function paintRange(){
 $("grid").querySelectorAll("td").forEach(td=>{
  const r=+td.dataset.r,c=+td.dataset.c;
  td.classList.toggle("inrange",!!inRange(r,c));
  td.classList.toggle("sel",!!range&&r===range.r1&&c===range.c1);
 });
 if(range)$("addr").textContent=addr(range.r1,range.c1)+":"+addr(range.r2,range.c2);
}
const gridWrap=$("gridWrap");
gridWrap.addEventListener("pointerdown",e=>{
 if(e.button!==undefined&&e.button>0)return;
 if(e.target.closest&&e.target.closest("[data-filtercol]"))return;
 if(editingFormula)return; /* saat menulis rumus, ketuk sel menyisipkan alamat */
 const cell=cellFromPoint(e.clientX,e.clientY);if(!cell)return;
 dragStart=cell;dragCur=cell;dragging=false;dragXY={x:e.clientX,y:e.clientY};
 try{gridWrap.setPointerCapture(e.pointerId)}catch(_){}
 clearInterval(dragScrollTimer);dragScrollTimer=setInterval(autoScrollDrag,60);
});
function autoScrollDrag(){
 if(!dragStart||!dragging||!dragXY)return;
 const b=gridWrap.getBoundingClientRect(),M=24;let dx=0,dy=0;
 /* tepi yang benar-benar terlihat: dasar grid bisa tertutup formula bar */
 const fb=document.querySelector(".formulaBar").getBoundingClientRect();
 const visBottom=Math.min(b.bottom,window.innerHeight,fb.top> b.top?fb.top:b.bottom);
 const visTop=Math.max(b.top,0);
 if(dragXY.y>visBottom-M)dy=9;else if(dragXY.y<visTop+M)dy=-9;
 if(dragXY.x>b.right-M)dx=9;else if(dragXY.x<b.left+M)dx=-9;
 if(!dx&&!dy)return;
 gridWrap.scrollBy(dx,dy);
 const cell=cellFromPoint(dragXY.x,Math.min(Math.max(dragXY.y,visTop+4),visBottom-4));
 if(cell){dragCur=cell;range=normRange(dragStart,dragCur);paintRange();
  msg("Rentang "+addr(range.r1,range.c1)+":"+addr(range.r2,range.c2)+" — lepas jari, lalu Beranda > Gabung & Tengah / Garis Tepi.");}
}
gridWrap.addEventListener("pointermove",e=>{
 if(!dragStart)return;
 dragXY={x:e.clientX,y:e.clientY};
 const cell=cellFromPoint(e.clientX,e.clientY);
 if(cell)dragCur=cell;
 if(dragCur.r!==dragStart.r||dragCur.c!==dragStart.c)dragging=true;
 if(dragging){e.preventDefault();range=normRange(dragStart,dragCur);paintRange();
  msg("Rentang "+addr(range.r1,range.c1)+":"+addr(range.r2,range.c2)+" — lepas jari, lalu Beranda > Gabung & Tengah / Garis Tepi.");}
});
function endDrag(e){
 if(!dragStart)return;
 const wasDragging=dragging,start=dragStart;
 clearInterval(dragScrollTimer);dragScrollTimer=null;dragXY=null;
 dragStart=null;dragCur=null;dragging=false;
 if(e&&e.type==="pointercancel")return;
 if(!wasDragging||(range&&range.r1===range.r2&&range.c1===range.c2)){
  /* Satu klik/ketuk: pindah sel aktif dan hapus rentang lama.
     Ditangani di pointerup karena setPointerCapture di gridWrap membuat
     event click ter-retarget ke gridWrap (tidak sampai ke td), untuk
     mouse maupun sentuh. Click susulan ditekan agar tidak dobel. */
  suppressClickUntil=Date.now()+500;
  onCellTap(start.r,start.c);return}
 suppressClickUntil=Date.now()+500;
 rangeMode=0;rangeStart=null;
 $("rangeBtn").textContent="Pilih Rentang";$("rangeBtn").classList.remove("on");
 sel={r:range.r1,c:range.c1};render();
 $("addr").textContent=addr(range.r1,range.c1)+":"+addr(range.r2,range.c2);
 msg("Rentang "+addr(range.r1,range.c1)+":"+addr(range.r2,range.c2)+" terpilih. Sekarang tekan Gabung & Tengah, Garis Tepi, atau Sisipkan Grafik.","good");
}
gridWrap.addEventListener("pointerup",endDrag);
gridWrap.addEventListener("pointercancel",endDrag);
gridWrap.addEventListener("contextmenu",e=>{if(e.target.closest&&e.target.closest("td"))e.preventDefault()});

/* ===== Fill handle: seret titik pojok kanan bawah untuk menyalin isi/rumus =====
   Seret dari badan sel = memilih rentang (merge/border).
   Seret dari titik kuning = menyalin isi, referensi relatif bergeser, $ tetap. */
function sourceRect(){return range?{...range}:{r1:sel.r,c1:sel.c,r2:sel.r,c2:sel.c}}
function positionHandle(){
 const h=$("fillHandle");if(!h)return;
 if(editingFormula||rangeMode){h.style.display="none";return}
 const src=sourceRect();
 const td=$("grid").querySelector("td[data-r='"+src.r2+"'][data-c='"+src.c2+"']")
       ||$("grid").querySelector("td[data-r='"+src.r1+"'][data-c='"+src.c1+"']");
 if(!td){h.style.display="none";return}
 /* sel ter-merge: td jangkar membentang sampai pojok rentang */
 h.style.left=(td.offsetLeft+td.offsetWidth)+"px";
 h.style.top=(td.offsetTop+td.offsetHeight)+"px";
 h.style.display="block";
}
window.addEventListener("resize",positionHandle);
function shiftFormula(v,dr,dc){
 if(!String(v).startsWith("="))return v;
 /* jangan ubah teks di dalam tanda kutip */
 return String(v).split(/("[^"]*")/).map(part=>{
  if(part.startsWith('"'))return part;
  return part.replace(/(?<![A-Za-z0-9_$])(\$?)([A-Za-z]{1,3})(\$?)([0-9]+)(?!\()/g,(m,dcAbs,letters,drAbs,row)=>{
   let c=0;for(const L of letters.toUpperCase())c=c*26+(L.charCodeAt(0)-64);c--;
   let r=+row-1;
   if(!dcAbs)c+=dc;
   if(!drAbs)r+=dr;
   if(c<0||r<0)return"#REF!";
   return dcAbs+colName(c)+drAbs+(r+1);
  });
 }).join("");
}
function fillTargetRect(){
 if(!fillSrc||!fillCur)return null;
 return{r1:Math.min(fillSrc.r1,fillCur.r),c1:Math.min(fillSrc.c1,fillCur.c),
        r2:Math.max(fillSrc.r2,fillCur.r),c2:Math.max(fillSrc.c2,fillCur.c)};
}
function paintFill(){
 const t=fillTargetRect();let n=0;
 $("grid").querySelectorAll("td").forEach(td=>{
  const r=+td.dataset.r,c=+td.dataset.c;
  const inT=t&&r>=t.r1&&r<=t.r2&&c>=t.c1&&c<=t.c2;
  const inS=fillSrc&&r>=fillSrc.r1&&r<=fillSrc.r2&&c>=fillSrc.c1&&c<=fillSrc.c2;
  td.classList.toggle("fillpreview",!!(inT&&!inS));
  if(inT&&!inS)n++;
 });
 if(t)msg(n?("Salin "+addr(fillSrc.r1,fillSrc.c1)+(fillSrc.r2>fillSrc.r1||fillSrc.c2>fillSrc.c1?":"+addr(fillSrc.r2,fillSrc.c2):"")+" ke "+n+" sel ("+addr(t.r1,t.c1)+":"+addr(t.r2,t.c2)+") — lepas jari untuk menyalin.")
           :"Seret titik kuning ke sel tujuan untuk menyalin isi/rumus.");
 return n;
}
function applyFill(){
 const t=fillTargetRect();if(!t||!fillSrc)return 0;
 const sh=sheet(),srcH=fillSrc.r2-fillSrc.r1+1,srcW=fillSrc.c2-fillSrc.c1+1;
 let n=0;
 for(let r=t.r1;r<=t.r2;r++)for(let c=t.c1;c<=t.c2;c++){
  if(r>=fillSrc.r1&&r<=fillSrc.r2&&c>=fillSrc.c1&&c<=fillSrc.c2)continue;
  if(coveredBy(r,c)||sh.merges[key(r,c)])continue; /* jangan timpa gabungan */
  const sr=fillSrc.r1+(((r-fillSrc.r1)%srcH)+srcH)%srcH;
  const sc=fillSrc.c1+(((c-fillSrc.c1)%srcW)+srcW)%srcW;
  const from=cell(sr,sc);
  if(!from||from.v===""||from.v==null){delete sh.cells[key(r,c)]}
  else{const copy=JSON.parse(JSON.stringify(from));copy.v=shiftFormula(from.v,r-sr,c-sc);sh.cells[key(r,c)]=copy}
  n++;
 }
 return n;
}
const fillHandle=$("fillHandle");
fillHandle.addEventListener("pointerdown",e=>{
 if(e.button!==undefined&&e.button>0)return;
 e.preventDefault();e.stopPropagation();
 if(editingFormula)return;
 fillSrc=sourceRect();fillCur={r:fillSrc.r2,c:fillSrc.c2};filling=false;
 fillXY={x:e.clientX,y:e.clientY};
 try{fillHandle.setPointerCapture(e.pointerId)}catch(_){}
 fillHandle.style.pointerEvents="none"; /* agar elementFromPoint menemukan sel di bawah jari */
 clearInterval(fillTimer);fillTimer=setInterval(autoScrollFill,60);
 msg("Seret titik kuning ke bawah/kanan untuk menyalin isi "+addr(fillSrc.r1,fillSrc.c1)+". Rumus relatif ikut bergeser.");
});
function updateFillFromPoint(x,y){
 const cell=cellFromPoint(x,y);if(!cell)return;
 /* arah dominan seperti Excel: kunci ke sumbu yang lebih jauh dari sumber */
 const dr=cell.r<fillSrc.r1?fillSrc.r1-cell.r:cell.r>fillSrc.r2?cell.r-fillSrc.r2:0;
 const dc=cell.c<fillSrc.c1?fillSrc.c1-cell.c:cell.c>fillSrc.c2?cell.c-fillSrc.c2:0;
 if(dr===0&&dc===0)fillCur={r:fillSrc.r2,c:fillSrc.c2};
 else if(dr>=dc)fillCur={r:cell.r,c:fillSrc.c2};
 else fillCur={r:fillSrc.r2,c:cell.c};
 if(fillCur.r!==fillSrc.r2||fillCur.c!==fillSrc.c2)filling=true;
 paintFill();
}
function autoScrollFill(){
 if(!fillSrc||!filling||!fillXY)return;
 const b=gridWrap.getBoundingClientRect(),M=24;let dx=0,dy=0;
 const fb=document.querySelector(".formulaBar").getBoundingClientRect();
 const visBottom=Math.min(b.bottom,window.innerHeight,fb.top>b.top?fb.top:b.bottom);
 const visTop=Math.max(b.top,0);
 if(fillXY.y>visBottom-M)dy=9;else if(fillXY.y<visTop+M)dy=-9;
 if(fillXY.x>b.right-M)dx=9;else if(fillXY.x<b.left+M)dx=-9;
 if(!dx&&!dy)return;
 gridWrap.scrollBy(dx,dy);
 updateFillFromPoint(fillXY.x,Math.min(Math.max(fillXY.y,visTop+4),visBottom-4));
}
fillHandle.addEventListener("pointermove",e=>{
 if(!fillSrc)return;
 e.preventDefault();
 fillXY={x:e.clientX,y:e.clientY};
 updateFillFromPoint(e.clientX,e.clientY);
});
function endFill(e){
 if(!fillSrc)return;
 const wasFilling=filling,src=fillSrc,t=fillTargetRect();
 clearInterval(fillTimer);fillTimer=null;fillXY=null;
 fillHandle.style.pointerEvents="";
 fillSrc=null;fillCur=null;filling=false;
 suppressClickUntil=Date.now()+500;
 if(!wasFilling||!t){render();msg("Titik kuning: sentuh lalu seret ke sel tujuan untuk menyalin isi/rumus.");return}
 pushUndo();
 fillSrc=src;fillCur={r:t.r2===src.r2&&t.r1<src.r1?t.r1:t.r2,c:t.c2===src.c2&&t.c1<src.c1?t.c1:t.c2};
 const n=applyFill();fillSrc=null;fillCur=null;
 range=t;sel={r:src.r1,c:src.c1};render();save();
 $("addr").textContent=addr(t.r1,t.c1)+":"+addr(t.r2,t.c2);
 msg("Isi "+addr(src.r1,src.c1)+" disalin ke "+n+" sel. Referensi relatif bergeser, $ tetap. Urungkan untuk membatalkan.","good");
}
fillHandle.addEventListener("pointerup",endFill);
fillHandle.addEventListener("pointercancel",endFill);
function escapeHtml(s){return String(s).replace(/[&<>"']/g,ch=>({"&":"&amp;","<":"&lt;",">":"&gt;",'"':"&quot;","'":"&#39;"}[ch]))}
function normRange(a,b){return{r1:Math.min(a.r,b.r),c1:Math.min(a.c,b.c),r2:Math.max(a.r,b.r),c2:Math.max(a.c,b.c)}}
function syncBar(){const cl=cell(sel.r,sel.c);$("addr").textContent=range?addr(range.r1,range.c1)+":"+addr(range.r2,range.c2):addr(sel.r,sel.c);
 $("boldBtn").classList.toggle("on",!!(cl&&cl.bold));
 $("italicBtn").classList.toggle("on",!!(cl&&cl.italic));
 $("underlineBtn").classList.toggle("on",!!(cl&&cl.underline));
 $("fontFamilyLabel").textContent=(cl&&cl.fontFamily)||"Calibri";
 $("fontSizeLabel").textContent=(cl&&cl.fontSize)||14;
 if(document.activeElement!==$("fxInput")||!editingFormula)$("fxInput").value=cl?cl.v:"";
 const d=displayVal(sel.r,sel.c);
 if(d.err)msg("Rumus di "+addr(sel.r,sel.c)+" bermasalah: "+d.err+". Perbaiki di kotak rumus lalu Enter.","bad");
}
function onCellTap(r,c){
 if(rangeMode===1){rangeStart={r,c};range={r1:r,c1:c,r2:r,c2:c};rangeMode=2;$("rangeBtn").textContent="Ketuk sel akhir…";$("rangeBtn").classList.add("on");sel={r,c};render();msg("Sel awal "+addr(r,c)+". Sekarang ketuk sel akhir rentang.");return}
 if(rangeMode===2){range=normRange(rangeStart,{r,c});rangeMode=0;$("rangeBtn").textContent="Pilih Rentang";$("rangeBtn").classList.remove("on");sel={r:range.r1,c:range.c1};render();msg("Rentang "+addr(range.r1,range.c1)+":"+addr(range.r2,range.c2)+" terpilih. Terapkan Garis Tepi, Gabung & Tengah, atau Sisipkan Grafik.","good");return}
 if(editingFormula){insertAtCursor(addr(r,c));msg("Alamat "+addr(r,c)+" disisipkan ke rumus. Ketik : lalu ketuk sel lain untuk rentang, atau Enter untuk selesai.");return}
 sel={r,c};range=null;render();
}
function insertAtCursor(txt){const inp=$("fxInput");const s=inp.selectionStart??inp.value.length,e=inp.selectionEnd??s;
 inp.value=inp.value.slice(0,s)+txt+inp.value.slice(e);inp.focus();const p=s+txt.length;inp.setSelectionRange(p,p);editingFormula=inp.value.startsWith("=")}
$("fxInput").addEventListener("input",e=>{editingFormula=e.target.value.startsWith("=")});
$("fxInput").addEventListener("keydown",e=>{
 if(e.key==="Enter"){e.preventDefault();commit(true)}
 else if(e.key==="Escape"){e.preventDefault();cancelEdit()}});
function cancelEdit(){const cl=cell(sel.r,sel.c);
 $("fxInput").value=cl?cl.v:"";editingFormula=false;closeFxPanel();
 render();$("fxInput").blur();
 msg("Dibatalkan. Isi "+addr(sel.r,sel.c)+" kembali seperti semula: "+((cl&&cl.v)||"(kosong)")+".")}
$("enterBtn").onclick=()=>commit(true);
function commit(move){const v=$("fxInput").value;pushUndo();ensure(sel.r,sel.c).v=v;editingFormula=false;
 const d=displayVal(sel.r,sel.c);
 if(move&&sel.r<sheet().rows-1)sel={r:sel.r+1,c:sel.c};
 range=null;render();save();
 if(d.err)msg("Rumus tersimpan tapi bermasalah: "+d.err,"bad");
 else msg("Sel "+addr(sel.r,sel.c)+" aktif. Isi tersimpan otomatis.","good");}
$("addRowBtn").onclick=()=>{pushUndo();sheet().rows+=5;render();save();msg("Rows ditambah, sekarang "+sheet().rows+" rows.","good")};
$("addColBtn").onclick=()=>{pushUndo();sheet().cols+=2;render();save();msg("Columns ditambah, sekarang "+sheet().cols+" columns.","good")};
$("rangeBtn").onclick=()=>{rangeMode=rangeMode?0:1;rangeStart=null;$("rangeBtn").textContent=rangeMode?"Ketuk sel awal…":"Pilih Rentang";$("rangeBtn").classList.toggle("on",!!rangeMode);
 msg(rangeMode?"Pilih Rentang: ketuk sel awal rentang.":"Pilih Rentang mati.")};
/* Panel fx: terbuka di dalam formula bar di bawah grid (tidak menutup grid),
   daftar fungsi bisa digeser (SUM paling atas, PRODUCT paling bawah),
   klik fungsi menyisipkan lalu panel tutup. Kepala panel bisa diseret
   (mouse/sentuh) untuk memindahkan panel ke mana saja. */
const fxMenu=$("fxMenu"),fxList=$("fxList");
function closeFxPanel(){fxMenu.classList.remove("open");document.querySelector(".formulaBar").classList.remove("fx-open")}
function fillFuncMenu(menu,close){menu.innerHTML=FUNCS.map(f=>"<button data-f='"+f+"'>"+f+"</button>").join("")+"<div class=\"funcHint\">Scroll \u25be</div>";
 menu.querySelectorAll("button").forEach(b=>b.onclick=()=>{close();
  if(!$("fxInput").value.startsWith("="))$("fxInput").value="=";
  insertAtCursor(b.dataset.f+"(");msg("Function "+b.dataset.f+" dipilih. Ketuk sel awal, ketik :, ketuk sel akhir, lalu ) dan Enter.")})}
fillFuncMenu(fxList,closeFxPanel);
fillFuncMenu($("funcMenu"),()=>$("funcMenu").classList.remove("open"));
$("fxBtn").onclick=e=>{e.stopPropagation();
 const open=!fxMenu.classList.contains("open");
 if(open){fxMenu.classList.remove("floating");fxMenu.style.left="";fxMenu.style.top="";fxMenu.style.width="";
  fxMenu.classList.add("open");document.querySelector(".formulaBar").classList.add("fx-open");fxList.scrollTop=0;
  fxMenu.scrollIntoView({block:"nearest"})}
 else closeFxPanel()};
$("fxClose").onclick=e=>{e.stopPropagation();closeFxPanel()};
document.addEventListener("click",e=>{
 if(fxMenu.classList.contains("open")&&!fxMenu.contains(e.target)&&e.target!==$("fxBtn")&&!$("fxBtn").contains(e.target))closeFxPanel()});
/* Seret panel dari kepalanya */
(function(){const head=$("fxHead");let drag=null;
 head.addEventListener("pointerdown",e=>{
  if(e.target.closest("#fxClose"))return;
  if(e.button!==undefined&&e.button>0)return;
  const r=fxMenu.getBoundingClientRect();
  fxMenu.classList.add("floating");
  fxMenu.style.width=r.width+"px";fxMenu.style.left=r.left+"px";fxMenu.style.top=r.top+"px";
  drag={dx:e.clientX-r.left,dy:e.clientY-r.top};
  try{head.setPointerCapture(e.pointerId)}catch(_){}
  e.preventDefault()});
 head.addEventListener("pointermove",e=>{if(!drag)return;
  const w=fxMenu.offsetWidth,h=fxMenu.offsetHeight;
  fxMenu.style.left=Math.min(Math.max(4,e.clientX-drag.dx),Math.max(4,window.innerWidth-w-4))+"px";
  fxMenu.style.top=Math.min(Math.max(4,e.clientY-drag.dy),Math.max(4,window.innerHeight-Math.min(h,120)-4))+"px"});
 const end=()=>{drag=null};
 head.addEventListener("pointerup",end);head.addEventListener("pointercancel",end)})();
document.querySelectorAll("[data-ins]").forEach(b=>b.onclick=()=>insertAtCursor(b.dataset.ins));
/* format */
function applyToRange(fn){pushUndo();const rg=range||{r1:sel.r,c1:sel.c,r2:sel.r,c2:sel.c};
 for(let r=rg.r1;r<=rg.r2;r++)for(let c=rg.c1;c<=rg.c2;c++){
  if(coveredBy(r,c))continue;fn(ensure(r,c),r,c)}
 render();save()}
/* Toggle seragam: rentang campuran -> klik pertama menyalakan SEMUA sel,
   klik berikutnya mematikan semua. (Toggle per sel membuat judul yang
   sudah tebal justru mati saat rentang di-Bold.) */
function toggleFormat(prop){const rg=range||{r1:sel.r,c1:sel.c,r2:sel.r,c2:sel.c};
 let all=true;
 for(let r=rg.r1;r<=rg.r2;r++)for(let c=rg.c1;c<=rg.c2;c++){
  if(coveredBy(r,c))continue;const cl=cell(r,c);if(!cl||!cl[prop])all=false}
 applyToRange(cl=>{if(all)delete cl[prop];else cl[prop]=true})}
$("boldBtn").onclick=()=>toggleFormat("bold");
$("italicBtn").onclick=()=>toggleFormat("italic");
$("underlineBtn").onclick=()=>toggleFormat("underline");
document.querySelectorAll("[data-fontfamily]").forEach(b=>b.onclick=()=>{
 applyToRange(cl=>cl.fontFamily=b.dataset.fontfamily);
 msg("Jenis huruf "+b.dataset.fontfamily+" diterapkan pada sel terpilih.","good")});
document.querySelectorAll("[data-fontsize]").forEach(b=>b.onclick=()=>{
 applyToRange(cl=>cl.fontSize=+b.dataset.fontsize);
 msg("Ukuran huruf "+b.dataset.fontsize+" diterapkan pada sel terpilih.","good")});
document.querySelectorAll("[data-align]").forEach(b=>b.onclick=()=>applyToRange(cl=>cl.align=b.dataset.align));
const COLORS=["#000000","#b42318","#e07a1f","#f5b301","#217346","#0b7db8","#4361ee","#7a3ea1","#5b7488","#ffffff","#7f6000","#375623"];
const BGS=["#ffffff","#fff3cd","#fde2e2","#fbe4d5","#fff2cc","#e2efda","#d9edfb","#ddebf7","#e4dfec","#f2f2f2","#bfbfbf","#217346"];
COLORS.forEach(col=>{const b=document.createElement("button");b.className="";b.style.background=col;b.title="Font Color "+col;b.onclick=()=>applyToRange(cl=>cl.color=col);$("textColors").appendChild(b)});
BGS.forEach(col=>{const b=document.createElement("button");b.className="";b.style.background=col;b.title="Fill Color "+col;b.onclick=()=>applyToRange(cl=>cl.bg=col);$("bgColors").appendChild(b)});
document.querySelectorAll("[data-border]").forEach(b=>b.onclick=()=>{
 const style=b.dataset.border,rg=range||{r1:sel.r,c1:sel.c,r2:sel.r,c2:sel.c};
 pushUndo();
 for(let r=rg.r1;r<=rg.r2;r++)for(let c=rg.c1;c<=rg.c2;c++){
  if(coveredBy(r,c))continue;const cl=ensure(r,c);delete cl.border;
  if(style==="none")delete cl.borders;
  else if(style==="all")cl.borders={top:1,right:1,bottom:1,left:1};
  else if(style==="bottom"){if(r===rg.r2)cl.borders={bottom:1};else delete cl.borders}
  else if(style==="outside"){const bd={};
   if(r===rg.r1)bd.top=1;if(r===rg.r2)bd.bottom=1;
   if(c===rg.c1)bd.left=1;if(c===rg.c2)bd.right=1;cl.borders=bd}}
 render();save();msg("Garis Tepi diterapkan pada rentang terpilih.","good")});
$("mergeBtn").onclick=()=>{if(!range||(range.r1===range.r2&&range.c1===range.c2)){msg("Pilih rentang lebih dari satu sel dulu: seret jari dari sel awal ke sel akhir, atau Data > Pilih Rentang.","bad");return}
 for(const k in sheet().merges){const[a,b]=k.split(",").map(Number),m=sheet().merges[k];
  if(range.r1<=m.r2&&range.r2>=a&&range.c1<=m.c2&&range.c2>=b){msg("Rentang ini menimpa sel yang sudah digabung. Pisah Sel dulu, baru gabung lagi.","bad");return}}
 pushUndo();sheet().merges[key(range.r1,range.c1)]={r2:range.r2,c2:range.c2};
 ensure(range.r1,range.c1).align="center";sel={r:range.r1,c:range.c1};render();save();msg("Sel digabung, isi sel kiri atas dipertahankan di tengah.","good")};
$("splitBtn").onclick=()=>{const k=key(sel.r,sel.c);const cov=coveredBy(sel.r,sel.c);
 const target=sheet().merges[k]?k:(cov?key(cov[0],cov[1]):null);
 if(!target){msg("Sel ini tidak sedang digabung.","bad");return}
 pushUndo();delete sheet().merges[target];render();save();msg("Pisah Sel selesai.","good")};
/* Dialog konfirmasi dalam halaman (pengganti dialog bawaan browser) */
let confirmAction=null;
function openConfirm(title,text,okLabel,action){
 $("confirmTitle").textContent=title;$("confirmText").textContent=text;
 $("confirmOk").textContent=okLabel||"Hapus";confirmAction=action;
 $("confirmModal").classList.add("open");$("confirmCancel").focus()}
function closeConfirm(){$("confirmModal").classList.remove("open");confirmAction=null}
$("confirmCancel").onclick=closeConfirm;
$("confirmOk").onclick=()=>{const a=confirmAction;closeConfirm();if(a)a()};
$("confirmModal").addEventListener("click",e=>{if(e.target===$("confirmModal"))closeConfirm()});
document.addEventListener("keydown",e=>{
 if(e.key==="Escape"&&$("confirmModal").classList.contains("open"))closeConfirm()});
function deleteActiveSheet(){
 if(wb.sheets.length<=1){msg("Lembar terakhir tidak bisa dihapus.","bad");return}
 const name=sheet().name;
 openConfirm("Hapus lembar?","Lembar '"+name+"' beserta isinya akan dihapus. Tindakan ini bisa dibatalkan dengan Urungkan.","Hapus Lembar",()=>{
  pushUndo();wb.sheets.splice(wb.active,1);wb.active=0;sel={r:0,c:0};range=null;render();save();
  msg("Lembar '"+name+"' dihapus. Urungkan untuk mengembalikan.","good")})}
/* sheet tabs */
function renderTabs(){const t=$("sheetTabs");t.innerHTML="";
 wb.sheets.forEach((s,i)=>{const b=document.createElement("button");b.textContent=s.name;b.className=i===wb.active?"on":"";
  b.onclick=()=>{wb.active=i;sel={r:0,c:0};range=null;render();save()};
  b.ondblclick=()=>{const n=prompt("Nama lembar:",s.name);if(n){pushUndo();s.name=n.slice(0,24);render();save()}};
  t.appendChild(b)});
 const add=document.createElement("button");add.textContent="+ Sisipkan Lembar";add.onclick=()=>{pushUndo();wb.sheets.push(newSheet("Sheet"+(wb.sheets.length+1)));wb.active=wb.sheets.length-1;sel={r:0,c:0};render();save()};t.appendChild(add);
 if(wb.sheets.length>1){const del=document.createElement("button");del.textContent="Hapus Lembar";del.onclick=deleteActiveSheet;t.appendChild(del)}
 const hint=document.createElement("small");hint.textContent="Double-click sheet name to rename.";t.appendChild(hint);
}
$("newBtn").onclick=()=>openConfirm("Buku kerja baru?","Pekerjaan sekarang diganti buku kerja kosong (bisa diurungkan).","Buku Kerja Baru",()=>{
 pushUndo();wb={sheets:[newSheet()],active:0};sel={r:0,c:0};range=null;render();save();msg("Buku kerja kosong siap diisi.","good")});
function loadExample(){pushUndo();const sh=newSheet("Nilai Siswa");wb={sheets:[sh],active:0};
 const data=[["Nama","Nilai","Keterangan"],["Andi",80,""],["Budi",65,""],["Citra",92,""],["Dewi",74,""],["Eko",88,""],
 ["Jumlah","=SUM(B2:B6)",""],["Rata-rata","=AVERAGE(B2:B6)",""],["Tertinggi","=MAX(B2:B6)",""],["Terendah","=MIN(B2:B6)",""]];
 data.forEach((row,r)=>row.forEach((v,c)=>{if(v!=="")sh.cells[key(r,c)]={v:String(v),bold:r===0,bg:r===0?"#d9edfb":undefined}}));
 for(let r=1;r<=5;r++)sh.cells[key(r,2)]={v:'=IF(B'+(r+1)+'>=75,"Lulus","Belum")'};
 sel={r:0,c:0};range=null;render();save();
 msg("Contoh nilai lima siswa dimuat. Ketuk sel B7 sampai B10 untuk melihat rumusnya di kotak rumus.","good")}
$("exampleBtn").onclick=loadExample;
/* ===== Grafik canvas sendiri ===== */
function chartData(){const rg=range||{r1:sel.r,c1:sel.c,r2:sel.r,c2:sel.c};const items=[];
 for(let r=rg.r1;r<=rg.r2;r++)for(let c=rg.c1;c<=rg.c2;c++){const d=displayVal(r,c);
  if(d.num!==undefined){let label=addr(r,c);
   if(c>0){const left=displayVal(r,c-1);if(left.text&&left.num===undefined)label=left.text}
   items.push({label,value:d.num})}}
 return items}
function drawChart(type){const items=chartData();
 if(items.length<2){msg("Pilih rentang berisi minimal dua angka dulu, lalu Sisipkan > Sisipkan Grafik.","bad");return}
 $("chartTitle").textContent=type==="bar"?"Column Chart":type==="line"?"Line Chart":"Pie Chart";
 $("chartModal").classList.add("open");
 const cv=$("chartCanvas"),ctx=cv.getContext("2d");ctx.clearRect(0,0,600,400);
 const palette=["#0b7db8","#f5b301","#137a4a","#b42318","#7a3ea1","#e07a1f","#2a9d8f","#4361ee"];
 ctx.font="14px system-ui";ctx.fillStyle="#16324a";
 if(type==="bar"){const max=Math.max(...items.map(i=>i.value),0),min=Math.min(...items.map(i=>i.value),0),span=(max-min)||1,bw=Math.min(70,520/items.length);
  const y0=340-300*(0-min)/span;
  ctx.strokeStyle="#c9d8e6";ctx.beginPath();ctx.moveTo(50,20);ctx.lineTo(50,340);ctx.lineTo(580,340);ctx.stroke();
  ctx.strokeStyle="#5b7488";ctx.beginPath();ctx.moveTo(50,y0);ctx.lineTo(580,y0);ctx.stroke();
  items.forEach((it,i)=>{const h=300*it.value/span,x=60+i*(520/items.length);
   ctx.fillStyle=palette[i%palette.length];ctx.fillRect(x,Math.min(y0,y0-h),bw*0.7,Math.abs(h));
   ctx.fillStyle="#16324a";ctx.textAlign="center";ctx.fillText(String(it.value),x+bw*0.35,it.value>=0?y0-h-8:y0-h+16);
   ctx.fillText(it.label.slice(0,10),x+bw*0.35,362)});
 }else if(type==="line"){const max=Math.max(...items.map(i=>i.value)),min=Math.min(...items.map(i=>i.value));
  const span=(max-min)||1;
  ctx.strokeStyle="#c9d8e6";ctx.beginPath();ctx.moveTo(50,20);ctx.lineTo(50,340);ctx.lineTo(580,340);ctx.stroke();
  const px=i=>60+i*(500/Math.max(items.length-1,1)),py=v=>340-300*(v-min)/span;
  ctx.strokeStyle="#217346";ctx.lineWidth=3;ctx.beginPath();
  items.forEach((it,i)=>{i?ctx.lineTo(px(i),py(it.value)):ctx.moveTo(px(i),py(it.value))});ctx.stroke();
  ctx.lineWidth=1;
  items.forEach((it,i)=>{ctx.fillStyle=palette[i%palette.length];
   ctx.beginPath();ctx.arc(px(i),py(it.value),6,0,Math.PI*2);ctx.fill();
   ctx.fillStyle="#16324a";ctx.textAlign="center";
   ctx.fillText(String(it.value),px(i),py(it.value)-12);
   ctx.fillText(it.label.slice(0,10),px(i),362)});
 }else{const total=items.reduce((s,i)=>s+Math.max(i.value,0),0)||1;let a=-Math.PI/2;
  items.forEach((it,i)=>{const sweep=Math.max(it.value,0)/total*Math.PI*2;
   ctx.fillStyle=palette[i%palette.length];ctx.beginPath();ctx.moveTo(200,200);
   ctx.arc(200,200,150,a,a+sweep);ctx.closePath();ctx.fill();a+=sweep;
   ctx.fillRect(390,60+i*30,16,16);ctx.fillStyle="#16324a";ctx.textAlign="left";
   ctx.fillText(it.label.slice(0,12)+" ("+it.value+")",414,73+i*30)});
 }
 msg("Chart dibuat dari "+items.length+" angka pada rentang terpilih.","good")}
$("chartBarBtn").onclick=()=>drawChart("bar");
$("chartPieBtn").onclick=()=>drawChart("pie");
$("chartLineBtn").onclick=()=>drawChart("line");
$("chartClose").onclick=()=>$("chartModal").classList.remove("open");
/* ===== Mode Belajar: bab Kelas 7 dan Kelas 8 ===== */
const CHAPTERS=[
{t:"Mengenal Microsoft Excel dan Aplikasi Spreadsheet",goal:"Menyebutkan kegunaan spreadsheet dan contohnya.",body:"Spreadsheet adalah aplikasi untuk mengolah data berbentuk tabel: nilai siswa, uang saku, jadwal, dan stok barang. Microsoft Excel, Google Sheets, dan SPENSA Mini Excel adalah contohnya. Keunggulannya, perhitungan dilakukan otomatis dengan rumus.",ex:"Tabel nilai lima siswa dihitung jumlah dan rata-ratanya tanpa kalkulator.",setup:"example",q:"Spreadsheet paling tepat dipakai untuk…",opts:["Mengolah data tabel dan hitungan","Menggambar poster","Memutar video"],a:0},
{t:"Mengenal Buku Kerja dan Lembar Kerja",goal:"Membedakan buku kerja dan lembar kerja.",body:"Buku kerja adalah satu berkas lembar sebar. Di dalamnya ada satu atau beberapa lembar kerja, yaitu lembar tabelnya. Seperti buku tulis: buku kerja itu bukunya, lembar kerja itu halaman-halamannya.",ex:"Di bawah grid ada tab Sheet1. Tombol + Sisipkan Lembar menambah halaman baru.",setup:"blank",q:"Satu berkas spreadsheet yang berisi beberapa lembar disebut…",opts:["Lembar kerja","Buku kerja","Sel"],a:1},
{t:"Mengenal Sel, Baris, Kolom, dan Rentang",goal:"Menyebutkan alamat sel dan rentang.",body:"Kolom berjalan tegak diberi huruf A, B, C. Baris mendatar diberi nomor 1, 2, 3. Pertemuannya disebut sel, alamatnya seperti B3. Kumpulan sel disebut rentang, ditulis B2:B6.",ex:"Ketuk beberapa sel dan lihat alamatnya di kotak rumus di kiri.",setup:"example",q:"Alamat sel di kolom C baris 4 adalah…",opts:["4C","C4","C-4"],a:1},
{t:"Memasukkan dan Mengedit Data",goal:"Mengisi dan mengubah isi sel.",body:"Ketuk sel, ketik isinya di kotak rumus di bawah, lalu tekan Enter. Untuk mengubah, ketuk selnya lagi dan ketik isi baru. Angka yang rata kanan berarti dikenali sebagai angka.",ex:"Coba isi nama dan nilai temanmu pada lembar contoh.",setup:"example",q:"Setelah mengetik isi sel, tombol untuk menyelesaikan adalah…",opts:["Enter","Escape","Spasi"],a:0},
{t:"Mengenal Operator Matematika",goal:"Memakai + − × ÷ dan pangkat dalam rumus.",body:"Rumus selalu diawali tanda =. Operator: + tambah, − kurang, * kali, / bagi, ^ pangkat, % persen. Kurung dikerjakan lebih dulu, seperti matematika.",ex:"=10+5*2 hasilnya 20, sedangkan =(10+5)*2 hasilnya 30.",setup:"ops",q:"Hasil rumus =8/2+3 adalah…",opts:["7","11","1,6"],a:0},
{t:"Menggunakan Rumus SUM dan AVERAGE",goal:"Menjumlah dan merata-rata data dengan rumus.",body:"SUM menjumlahkan semua angka pada rentang. AVERAGE menghitung rata-ratanya. Tulis =SUM(B2:B6) lalu Enter. Saat menulis rumus, ketuk sel untuk menyisipkan alamatnya.",ex:"Pada contoh nilai, B7 berisi =SUM(B2:B6) dan B8 berisi =AVERAGE(B2:B6).",setup:"example",q:"Rumus rata-rata nilai B2 sampai B6 adalah…",opts:["=SUM(B2:B6)","=AVERAGE(B2:B6)","=MAX(B2:B6)"],a:1},
{t:"Menggunakan MAX, MIN, COUNT, dan COUNTA",goal:"Mencari terbesar, terkecil, dan menghitung data.",body:"MAX mencari nilai terbesar, MIN terkecil. COUNT menghitung sel berisi angka, COUNTA menghitung semua sel yang tidak kosong termasuk teks.",ex:"=MAX(B2:B6) menunjukkan nilai tertinggi lima siswa.",setup:"example",q:"Fungsi untuk menghitung sel yang berisi angka adalah…",opts:["COUNTA","COUNT","MIN"],a:1},
{t:"Menggunakan Rumus IF",goal:"Membuat keterangan berdasarkan syarat.",body:"IF memilih hasil berdasarkan syarat: =IF(syarat; hasil jika benar; hasil jika salah) — di aplikasi ini pemisahnya koma. Contoh =IF(B2>=75,\"Lulus\",\"Belum\"). Teks hasil ditulis di dalam tanda kutip.",ex:"Kolom Keterangan pada contoh memakai IF untuk tiap siswa.",setup:"example",q:"Pada =IF(B2>=75,\"Lulus\",\"Belum\"), jika B2 berisi 80 hasilnya…",opts:["Belum","Lulus","80"],a:1},
{t:"Membuat Tabel dan Mengatur Format",goal:"Memformat tabel agar rapi dan mudah dibaca.",body:"Judul tabel dibuat tebal dan diberi warna latar. Seret jari dari sel awal ke sel akhir (atau Data > Pilih Rentang) untuk memilih rentang, lalu Garis Tepi untuk garis tabel dan Gabung & Tengah untuk judul besar.",ex:"Pilih A1:C1 lalu tekan Garis Tepi > Semua Garis Tepi. Coba juga warna latar judul.",setup:"example",q:"Untuk memberi garis pada rentang terpilih, tombolnya adalah…",opts:["Garis Tepi","Urungkan","Sisipkan Grafik"],a:0},
{t:"Membuat Grafik",goal:"Membuat grafik batang dan lingkaran dari data.",body:"Grafik membantu membaca data dengan cepat. Pilih rentang angka dengan menyeret jari (atau Data > Pilih Rentang), lalu tekan Sisipkan > Sisipkan Grafik > Batang atau Lingkaran. Jika data berubah, grafik ikut berubah saat dibuka lagi.",ex:"Pilih B2:B6 pada contoh nilai, lalu buat grafik batang.",setup:"example",q:"Sebelum membuat grafik, langkah pertama adalah…",opts:["Menghapus data","Memilih rentang data angka","Menutup aplikasi"],a:1},
{t:"Praktik Pengolahan Data",goal:"Mengolah data nilai lengkap dengan beberapa rumus.",body:"Gabungkan semua yang sudah dipelajari: buat tabel lima siswa, hitung jumlah, rata-rata, tertinggi, terendah, dan keterangan lulus dengan IF. Inilah tugas yang sering diberikan guru.",ex:"Lembar contoh adalah hasil akhir praktik ini. Coba ubah satu nilai dan amati semua hasil ikut berubah.",setup:"example",q:"Jika satu nilai siswa diubah, hasil rumus SUM akan…",opts:["Tetap, harus dihitung ulang manual","Ikut berubah otomatis","Hilang"],a:1},
{t:"Evaluasi Akhir",goal:"Menguji pemahaman seluruh materi.",body:"Jawab pertanyaan evaluasi ini, lalu buat tabel data uang saku seminggu dan hitung total serta rata-ratanya sendiri di Lembar Kerja. Jika berhasil tanpa melihat contoh, kamu sudah menguasai dasar spreadsheet.",ex:"Buat tabel Senin sampai Jumat, isi uang saku, lalu pakai SUM dan AVERAGE.",setup:"blank",q:"Rumus yang benar untuk menjumlah B2 sampai B8 adalah…",opts:["SUM(B2:B8)","=SUM(B2:B8)","=JUMLAH(B2:B8)"],a:1},
{t:"SUMIF, COUNTIF, dan AVERAGEIF",grade:8,goal:"Menghitung data yang memenuhi kriteria.",body:"Kelas 8 datanya lebih banyak, jadi kita menghitung yang cocok saja. COUNTIF menghitung berapa data yang memenuhi kriteria, SUMIF menjumlahkannya, AVERAGEIF merata-ratakannya. Kriteria bisa teks seperti \"Lulus\", angka, atau perbandingan seperti \">=75\".",ex:"Pada contoh data kelas 8, hitung berapa siswa nilainya 75 ke atas dan berapa rata-rata nilai mereka.",setup:"k8",q:"Rumus menghitung siswa dengan nilai 75 ke atas pada C2:C13 adalah…",opts:["=COUNTIF(C2:C13,\">=75\")","=SUM(C2:C13)","=COUNT(C2:C13)"],a:0},
{t:"MEDIAN, LARGE, dan SMALL",grade:8,goal:"Mencari nilai tengah dan peringkat nilai.",body:"MEDIAN adalah nilai tengah setelah data diurutkan. LARGE mencari nilai terbesar ke-k, SMALL terkecil ke-k. Contoh LARGE(C2:C13,2) berarti nilai tertinggi kedua.",ex:"Cari median nilai kelas dan nilai tertinggi kedua pada contoh data kelas 8.",setup:"k8",q:"Nilai tertinggi ke-3 dari C2:C13 dicari dengan…",opts:["=MAX(C2:C13,3)","=LARGE(C2:C13,3)","=MEDIAN(C2:C13)"],a:1},
{t:"Logika AND, OR, dan NOT",grade:8,goal:"Menggabungkan syarat di dalam IF.",body:"AND benar jika semua syarat benar. OR benar jika salah satu syarat benar. NOT membalik benar menjadi salah. Ketiganya sering dipakai di dalam IF, misalnya lulus jika nilai cukup DAN kehadiran cukup.",ex:"=IF(AND(C2>=75,D2>=80),\"Lulus\",\"Belum\") memeriksa nilai dan kehadiran sekaligus.",setup:"k8",q:"Syarat AND menghasilkan benar jika…",opts:["Salah satu syarat benar","Semua syarat benar","Tidak ada syarat benar"],a:1},
{t:"VLOOKUP, INDEX, dan MATCH",grade:8,goal:"Mencari data dari tabel lain secara otomatis.",body:"VLOOKUP mencari nilai di kolom pertama tabel, lalu mengambil data dari kolom lain pada baris yang sama. Angka terakhir 0 atau FALSE berarti harus sama persis. Jika tidak ketemu, hasilnya #N/A. INDEX mengambil data pada posisi baris-kolom, MATCH mencari posisi suatu nilai.",ex:"Cari nama siswa dari NIS-nya pada tabel contoh, lalu coba NIS yang tidak ada dan amati #N/A.",setup:"k8lookup",q:"Pada VLOOKUP, angka 0 di akhir berarti…",opts:["Hasilnya nol","Pencarian harus sama persis","Kolom ke-0"],a:1},
{t:"Saring dan Urut Data",grade:8,goal:"Menyaring dan mengurutkan data yang banyak.",body:"Penyaringan menyembunyikan baris yang tidak cocok tanpa menghapus data. Pilih tabelnya, tekan Data > Saring, lalu ketuk tombol saring di kepala kolom dan pilih nilai yang mau ditampilkan. Hapus Saringan menampilkan semuanya lagi. Urut mengurutkan A ke Z atau sebaliknya.",ex:"Saring contoh data kelas 8 agar hanya kelas tertentu yang tampil, lalu Hapus Saringan.",setup:"k8",q:"Penyaringan pada lembar sebar berfungsi untuk…",opts:["Menghapus data yang tidak cocok","Menampilkan baris yang cocok saja","Mengubah warna tabel"],a:1},
{t:"Grafik Garis dan Bekukan Panel",grade:8,goal:"Membaca perubahan data dari waktu ke waktu.",body:"Grafik garis cocok untuk data yang berubah menurut waktu, misalnya suhu atau penjualan tiap hari. Pilih datanya lalu Sisipkan > Sisipkan Grafik > Line. Bekukan Panel membekukan baris dan kolom judul agar tetap terlihat saat menggulir data yang panjang: ketuk sel di bawah-kanan judul, lalu Tampilan > Bekukan Panel.",ex:"Buat grafik garis suhu seminggu pada contoh, lalu bekukan baris judulnya.",setup:"k8chart",q:"Grafik yang paling cocok untuk suhu tiap hari selama seminggu adalah…",opts:["Grafik garis","Grafik lingkaran","Tidak perlu grafik"],a:0}
];

/* ===== Gambar pembahasan Learn (SVG inline, offline) ===== */
const FC={g:"#217346",gd:"#185c37",gl:"#e2efda",sky:"#d9edfb",gold:"#f5b301",goldl:"#fff2cc",ink:"#16324a",mut:"#2f4f68",line:"#b9cdbd",red:"#b42318",redl:"#fde8e5"};
function esc(t){return String(t).replace(/&/g,"&amp;").replace(/</g,"&lt;")}
function tx(x,y,t,size,fill,bold,anchor){return "<text x='"+x+"' y='"+y+"' font-size='"+(size||13)+"' fill='"+(fill||FC.ink)+"' "+(bold?"font-weight='700' ":"")+"text-anchor='"+(anchor||"middle")+"' font-family='system-ui,sans-serif'>"+esc(t)+"</text>"}
function rc(x,y,w,h,fill,stroke,rx){return "<rect x='"+x+"' y='"+y+"' width='"+w+"' height='"+h+"' rx='"+(rx||4)+"' fill='"+(fill||"#fff")+"' stroke='"+(stroke||FC.line)+"'/>"}
function arw(x1,y1,x2,y2,color){return "<line x1='"+x1+"' y1='"+y1+"' x2='"+x2+"' y2='"+y2+"' stroke='"+(color||FC.g)+"' stroke-width='2.5' marker-end='url(#ah)'/>"}
/* tabel mini: rows array, hl {"r,c":fill}, colW array */
function tbl(x,y,colW,rowH,rows,hl,fs){let o="",cx;rows.forEach((row,r)=>{cx=x;row.forEach((v,c)=>{const w=colW[c];
 const fill=(hl&&hl[r+","+c])||(r===0?FC.sky:(r%2?"#f4faf5":"#e9f4ec"));
 o+=rc(cx,y+r*rowH,w,rowH,fill,FC.line,0)+tx(cx+w/2,y+r*rowH+rowH/2+4.5,v,fs||12.5,FC.ink,r===0);
 cx+=w})});return o}
function figWrap(h,inner,cap){return "<figure class='fig'><svg viewBox='0 0 360 "+h+"' role='img' aria-label='"+esc(cap)+"'>"+
 "<defs><marker id='ah' markerWidth='8' markerHeight='8' refX='7' refY='3' orient='auto'><path d='M0,0 L8,3 L0,6 Z' fill='"+FC.g+"'/></marker></defs>"+
 rc(1,1,358,h-2,"#fbfefc",FC.line,10)+inner+"</svg><figcaption>"+cap+"</figcaption></figure>"}
const NILAI=[["Nama","Nilai"],["Andi","80"],["Budi","65"],["Citra","92"],["Dewi","74"],["Eko","88"]];
const K8=[["Nama","Kelas","Nilai"],["Andi","8A","80"],["Budi","8A","65"],["Citra","8B","92"],["Dewi","8B","74"],["Eko","8A","88"],["Fani","8C","70"]];
function chapFigure(i){
 switch(i){
 case 0:return figWrap(214,tbl(30,18,[110,80],26,NILAI.concat([["Jumlah","399"]]),{"6,0":FC.gl,"6,1":FC.gl})+
   arw(225,80,262,80)+rc(266,52,80,56,FC.gl,FC.g,10)+tx(306,76,"=SUM(...)",13,FC.gd,1)+tx(306,96,"399",17,FC.gd,1),
   "<b>Gambar:</b> data nilai tersusun dalam tabel, lalu spreadsheet menghitung jumlahnya otomatis. Data yang sama akan kamu buka saat praktik.");
 case 1:return figWrap(190,rc(45,25,190,140,"#f4faf5",FC.g,8)+rc(60,40,160,110,FC.gl,FC.line,6)+
   tbl(72,52,[70,66],24,[["Nama","Nilai"],["Andi","80"],["Budi","65"]],null,12)+
   rc(60,150,52,20,FC.g,FC.g,4)+tx(86,164,"Sheet1",12,"#fff",1)+rc(116,150,52,20,FC.sky,FC.line,4)+tx(142,164,"Sheet2",12,FC.ink)+
   arw(245,60,278,60)+tx(312,52,"Buku kerja",13,FC.gd,1)+tx(312,70,"= 1 berkas",12)+arw(245,130,278,130)+tx(312,122,"Lembar kerja",13,FC.gd,1)+tx(312,140,"= 1 lembar",12),
   "<b>Gambar:</b> buku kerja itu bukunya, lembar kerja itu halamannya. Tab Sheet1 dan Sheet2 ada di bawah tabel.");
 case 2:{const rows=[["Sel","A","B","C"],["1","Nama","Nilai","Ket."],["2","Andi","80","Lulus"],["3","Budi","65","Belum"],["4","Citra","92","90"]];
  return figWrap(200,tbl(35,16,[34,72,72,72],30,rows,{"4,3":FC.goldl,"2,2":FC.gl,"3,2":FC.gl,"4,2":FC.gl})+
   rc(35+34+144,16+120,72,30,"none",FC.gold,0)+
   tx(35+34+180,172,"C4",14,FC.gd,1)+tx(35+34+72,172,"rentang B2:B4",12.5,FC.gd,1),
   "<b>Gambar:</b> sel kuning di kolom C baris 4 alamatnya <b>C4</b>. Sel hijau B2 sampai B4 disebut rentang, ditulis <b>B2:B4</b>.")}
 case 3:return figWrap(196,tbl(35,16,[110,80],26,[["Nama","Nilai"],["Andi","80"],["Budi","65"]],{"2,1":FC.goldl})+
   rc(35+110,16+52,80,26,"none",FC.g,0)+
   arw(150,112,150,132)+rc(35,138,215,34,"#f4faf5",FC.line,8)+tx(52,160,"fx",13,FC.gd,1)+tx(140,160,"65",14)+
   rc(258,138,72,34,FC.g,FC.g,8)+tx(294,160,"Enter ↵",14,"#fff",1),
   "<b>Gambar:</b> ketuk sel B3, ketik <b>65</b> di kotak rumus di bawah, lalu tekan <b>Enter</b>. Isi sel langsung terpasang.");
 case 4:return figWrap(190,rc(25,30,140,44,FC.goldl,FC.gold,10)+tx(95,58,"=(10+5)*2",17,FC.ink,1)+
   arw(170,52,205,52)+rc(210,30,120,44,FC.gl,FC.g,10)+tx(270,58,"30",19,FC.gd,1)+
   tx(95,105,"kurung dulu: 10+5 = 15",13)+tx(95,128,"lalu 15 × 2 = 30",13)+
   tx(270,105,"tanpa kurung",13,FC.mut)+tx(270,128,"=10+5*2 → 20",13,FC.mut),
   "<b>Gambar:</b> rumus diawali tanda <b>=</b>. Bagian dalam kurung dihitung lebih dulu, sama seperti matematika.");
 case 5:{const hl={};for(let r=1;r<=5;r++)hl[r+",1"]=FC.goldl;hl["6,0"]=FC.gl;hl["6,1"]=FC.gl;hl["7,0"]=FC.sky;hl["7,1"]=FC.sky;
  const rows=NILAI.concat([["Jumlah","399"],["Rata-rata","79,8"]]);
  return figWrap(232,tbl(35,14,[110,80],25,rows,hl)+
   "<path d='M232,45 h12 v112 h-12' fill='none' stroke='"+FC.gold+"' stroke-width='3'/>"+
   tx(288,72,"B2:B6",14,FC.gd,1)+arw(246,120,246,164)+tx(300,150,"=SUM(B2:B6)",12,FC.gd,1)+tx(300,196,"=AVERAGE(B2:B6)",11,FC.gd,1),
   "<b>Gambar:</b> rentang kuning <b>B2:B6</b> dijumlah SUM menjadi <b>399</b> dan dirata-rata AVERAGE menjadi <b>79,8</b>.")}
 case 6:return figWrap(214,tbl(30,14,[100,70],25,NILAI,{"3,1":FC.gl,"2,1":FC.redl})+
   rc(222,22,118,38,FC.gl,FC.g,9)+tx(281,46,"MAX = 92",14,FC.gd,1)+
   rc(222,68,118,38,FC.redl,FC.red,9)+tx(281,92,"MIN = 65",14,FC.red,1)+
   rc(222,114,118,38,FC.sky,FC.line,9)+tx(281,138,"COUNT = 5",14,FC.ink,1)+
   rc(222,160,118,38,FC.goldl,FC.gold,9)+tx(281,184,"COUNTA = 10",13.5,FC.ink,1),
   "<b>Gambar:</b> nilai tertinggi <b>92</b> (Citra), terendah <b>65</b> (Budi). COUNT menghitung 5 angka, COUNTA menghitung semua sel terisi.");
 case 7:return figWrap(206,rc(20,26,110,42,FC.goldl,FC.gold,10)+tx(75,52,"Nilai 80",15,FC.ink,1)+
   arw(132,47,168,47)+"<polygon points='225,18 282,47 225,76 168,47' fill='"+FC.sky+"' stroke='"+FC.g+"'/>"+tx(225,44,"80 ≥ 75 ?",13,FC.gd,1)+tx(225,62,"benar",11,FC.gd)+
   arw(282,47,306,47)+rc(288,26,62,42,FC.gl,FC.g,10)+tx(319,52,"Lulus",14,FC.gd,1)+
   rc(20,116,110,42,FC.redl,FC.red,10)+tx(75,142,"Nilai 65",15,FC.ink,1)+arw(132,137,168,137)+
   "<polygon points='225,108 282,137 225,166 168,137' fill='"+FC.sky+"' stroke='"+FC.g+"'/>"+tx(225,134,"65 ≥ 75 ?",13,FC.gd,1)+tx(225,152,"salah",11,FC.red)+
   arw(282,137,306,137)+rc(288,116,62,42,FC.redl,FC.red,10)+tx(319,142,"Belum",14,FC.red,1)+
   tx(180,192,'=IF(B2>=75,"Lulus","Belum")',13,FC.gd,1),
   "<b>Gambar:</b> IF memeriksa syarat. Nilai 80 memenuhi syarat jadi <b>Lulus</b>, nilai 65 tidak jadi <b>Belum</b>.");
 case 8:{const rows=[["Nilai Siswa","",""],["Nama","Nilai","Keterangan"],["Andi","80","Lulus"],["Budi","65","Belum"],["Citra","92","Lulus"]];
  let o=rc(35,14,255,28,FC.g,FC.g,0)+tx(162,33,"Nilai Siswa",14,"#fff",1);
  o+=tbl(35,42,[95,70,90],27,rows.slice(1),{"0,0":FC.sky,"0,1":FC.sky,"0,2":FC.sky,"2,2":FC.redl,"1,2":FC.gl,"3,2":FC.gl});
  return figWrap(196,o+tx(180,182,"judul menyatu (Gabung & Tengah) + garis tepi + warna",12,FC.gd,1),
   "<b>Gambar:</b> tabel rapi: judul menyatu di tengah, kepala tabel berwarna, garis tepi jelas, keterangan Lulus/Belum mudah dibaca.")}
 case 9:{let o="";const vals=[80,65,92,74,88],names=["Andi","Budi","Citra","Dewi","Eko"],cols=[FC.g,"#7fb069",FC.gold,"#4d96ff",FC.gd];
  vals.forEach((v,i)=>{const h=v*1.15,x=30+i*42;o+=rc(x,160-h,30,h,cols[i],cols[i],3)+tx(x+15,152-h,v,12,FC.ink,1)+tx(x+15,176,names[i],11.5)});
  o+="<line x1='22' y1='160' x2='245' y2='160' stroke='"+FC.mut+"' stroke-width='2'/>";
  o+="<circle cx='300' cy='88' r='52' fill='"+FC.g+"'/>"+
     "<path d='M300,88 L300,36 A52,52 0 0 1 348,108 Z' fill='"+FC.gold+"'/>"+
     "<path d='M300,88 L348,108 A52,52 0 0 1 268,130 Z' fill='#4d96ff'/>";
  return figWrap(196,o,"<b>Gambar:</b> grafik batang membandingkan nilai tiap siswa, grafik lingkaran menunjukkan bagian dari keseluruhan. Datanya dari tabel nilai yang sama.")}
 case 10:{const hl={};hl["6,0"]=FC.gl;hl["6,1"]=FC.gl;hl["7,0"]=FC.sky;hl["7,1"]=FC.sky;
  const rows=[["Nama","Nilai","Ket."],["Andi","80","Lulus"],["Budi","65","Belum"],["Citra","92","Lulus"],["Dewi","74","Belum"],["Eko","88","Lulus"],["Jumlah","399","✓"],["Rata-rata","79,8","✓"]];
  return figWrap(232,tbl(28,14,[95,70,70],25,rows,hl)+
   tx(297,60,"SUM",13,FC.gd,1)+tx(297,84,"AVERAGE",12,FC.gd,1)+tx(297,108,"MAX 92",13,FC.gd,1)+tx(297,132,"MIN 65",13,FC.red,1)+tx(297,156,"IF Lulus",13,FC.gd,1)+
   arw(240,100,262,100),
   "<b>Gambar:</b> hasil akhir praktik: tabel nilai lengkap dengan jumlah, rata-rata, tertinggi, terendah, dan keterangan IF. Ubah satu nilai, semua hasil ikut berubah.")}
 case 11:{const rows=[["Hari","Uang saku"],["Senin","10000"],["Selasa","10000"],["Rabu","15000"],["Kamis","10000"],["Jumat","5000"],["Total","50000"],["Rata-rata","10000"]];
  const hl={"6,0":FC.gl,"6,1":FC.gl,"7,0":FC.sky,"7,1":FC.sky};
  return figWrap(232,tbl(55,14,[105,105],25,rows,hl)+arw(275,90,300,90)+tx(322,72,"SUM",13,FC.gd,1)+tx(322,96,"AVERAGE",11,FC.gd,1),
   "<b>Gambar:</b> contoh evaluasi: uang saku Senin–Jumat, totalnya <b>50000</b> dengan SUM dan rata-ratanya <b>10000</b> dengan AVERAGE. Nanti kamu buat tabelmu sendiri.")}
 case 12:{const hl={};[1,3,5].forEach(r=>hl[r+",2"]=FC.gl);
  return figWrap(216,tbl(25,14,[95,65,70],25,K8,hl)+
   rc(248,30,92,52,FC.gl,FC.g,10)+tx(294,52,"≥ 75",15,FC.gd,1)+tx(294,72,"yang cocok",12.5)+
   arw(232,80,252,80)+tx(180,202,'=COUNTIF(C2:C13,">=75") → 7 siswa',12.5,FC.gd,1),
   "<b>Gambar:</b> hanya nilai <b>75 ke atas</b> yang dihitung. Pada data 12 siswa saat praktik, hasilnya <b>7 siswa</b>. SUMIF menjumlah yang cocok, AVERAGEIF merata-ratakannya.")}
 case 13:return figWrap(200,tx(180,30,"Nilai diurutkan: 60  65  68  70  74  77  80  83  88  90  92  95",13,FC.ink,1)+
   rc(150,44,62,34,FC.goldl,FC.gold,9)+tx(181,66,"MEDIAN",12,FC.gd,1)+arw(181,80,181,96)+tx(181,112,"78,5",16,FC.gd,1)+
   rc(35,128,130,42,FC.gl,FC.g,10)+tx(100,146,"LARGE ke-2",12.5,FC.gd,1)+tx(100,164,"92",15,FC.gd,1)+
   rc(195,128,130,42,FC.redl,FC.red,10)+tx(260,146,"SMALL ke-1",12.5,FC.red,1)+tx(260,164,"60",15,FC.red,1),
   "<b>Gambar:</b> MEDIAN nilai tengahnya <b>78,5</b>. LARGE mencari terbesar ke-k (ke-2 = 92), SMALL terkecil ke-k (ke-1 = 60).");
 case 14:return figWrap(210,rc(20,24,128,40,FC.sky,FC.line,10)+tx(84,49,"Nilai ≥ 75 ✓",13.5,FC.ink,1)+
   rc(20,74,128,40,FC.sky,FC.line,10)+tx(84,99,"Hadir ≥ 80 ✓",13.5,FC.ink,1)+
   arw(152,44,188,64)+arw(152,94,188,74)+rc(192,44,62,50,FC.g,FC.g,10)+tx(223,74,"AND",15,"#fff",1)+
   arw(258,69,288,69)+rc(290,48,58,42,FC.gl,FC.g,10)+tx(319,74,"Lulus",14,FC.gd,1)+
   tx(180,140,"AND: semua syarat harus benar",13,FC.gd,1)+tx(180,164,"OR: salah satu benar sudah cukup",13)+tx(180,188,"NOT: membalik benar ↔ salah",13),
   "<b>Gambar:</b> AND memeriksa nilai <b>dan</b> kehadiran sekaligus. Dua-duanya benar, hasilnya Lulus.");
 case 15:return figWrap(214,rc(18,70,92,44,FC.goldl,FC.gold,10)+tx(64,90,"Cari NIS",12.5)+tx(64,106,"1003",16,FC.ink,1)+
   arw(114,92,150,92)+tbl(154,20,[62,82],26,[["NIS","Nama"],["1001","Andi"],["1002","Budi"],["1003","Citra"],["1004","Dewi"]],{"3,0":FC.goldl,"3,1":FC.gl})+
   arw(300,118,322,118)+tx(322,104,"Citra",13,FC.gd,1)+
   tx(180,196,"=VLOOKUP(1003, F2:G13, 2, 0) → Citra",12.5,FC.gd,1),
   "<b>Gambar:</b> VLOOKUP mencari NIS <b>1003</b> di kolom pertama, lalu mengambil nama pada baris yang sama: <b>Citra</b>.");
 case 16:{const rows=[["Nama","Kelas"],["Andi","8A"],["Budi","8A"],["Citra","8B"],["Eko","8A"],["Fani","8C"]];
  let o=tbl(45,16,[100,80],26,rows,{"1,1":FC.gl,"2,1":FC.gl,"4,1":FC.gl});
  o+="<rect x='45' y='16' width='180' height='156' fill='none' stroke='"+FC.line+"'/>"+
     "<polygon points='205,22 221,22 216,32 216,38 210,38 210,32' fill='"+FC.g+"'/>"+
     tx(268,52,"Filter: 8A",14,FC.gd,1)+arw(228,60,240,60)+
     tx(268,92,"Citra & Fani",12.5,FC.mut)+tx(268,112,"disembunyikan,",12.5,FC.mut)+tx(268,132,"bukan dihapus",12.5,FC.mut);
  return figWrap(196,o,"<b>Gambar:</b> filter kelas <b>8A</b> menampilkan Andi, Budi, dan Eko saja. Baris lain disembunyikan, datanya tetap ada.")}
 case 17:{const pts=[[45,120],[90,92],[135,106],[180,64],[225,78],[270,50],[315,92]];
  let o="<line x1='35' y1='150' x2='335' y2='150' stroke='"+FC.mut+"' stroke-width='2'/>";
  o+="<polyline points='"+pts.map(p=>p.join(",")).join(" ")+"' fill='none' stroke='"+FC.g+"' stroke-width='3'/>";
  const days=["Sen","Sel","Rab","Kam","Jum","Sab","Min"],vals=[29,31,30,33,32,34,31];
  pts.forEach((p,i)=>{o+="<circle cx='"+p[0]+"' cy='"+p[1]+"' r='5' fill='"+FC.gold+"' stroke='"+FC.gd+"'/>"+tx(p[0],p[1]-12,vals[i]+"°",12.5,FC.ink,1)+tx(p[0],170,days[i],12.5,FC.mut)});
  return figWrap(196,o+tx(180,190,"suhu naik-turun tiap hari terlihat jelas",12.5,FC.gd,1),
   "<b>Gambar:</b> grafik garis suhu Senin–Minggu (29° sampai 34°). Cocok untuk data yang berubah menurut waktu.")}
 }
 return "";
}

let progress={done:{},points:0};
try{const p=localStorage.getItem(LSP);if(p)progress=JSON.parse(p)}catch(e){}
function saveProgress(){try{localStorage.setItem(LSP,JSON.stringify(progress))}catch(e){}
 /* TITIK INTEGRASI EDI (nonaktif): kirim progres ke backend Laravel.
    Aktifkan setelah route POST dibuat, contoh:
    if(window.SPENSAMiniExcel && window.SPENSAMiniExcel.saveProgressUrl){
      fetch(window.SPENSAMiniExcel.saveProgressUrl,{method:'POST',
        headers:{'Content-Type':'application/json','X-CSRF-TOKEN':document.querySelector('meta[name=csrf-token]').content},
        body:JSON.stringify(progress)}).catch(function(){});
    } */}
let openChap=-1;
function renderLearn(){const v=$("learnView");const doneCount=Object.keys(progress.done).length;
 let h="<div class='card'><b>Progres belajarmu</b><p><small>"+doneCount+" dari "+CHAPTERS.length+" bab selesai • "+progress.points+" poin</small></p><div class='progress'><i data-gaya='width:"+(doneCount/CHAPTERS.length*100)+"%'></i></div></div>";
 let lastGrade=0;
 CHAPTERS.forEach((ch,i)=>{const done=progress.done[i];const grade=ch.grade||7;
  if(grade!==lastGrade){lastGrade=grade;h+="<div class='gradeHead'>Kelas "+grade+"</div>"}
  h+="<div class='card'><button class='chap "+(done?"done":"")+"' data-chap='"+i+"'><span class='num'>"+(done?"✓":i+1)+"</span><span><b>Bab "+(i+1)+". "+ch.t+"</b> <small>(Kelas "+grade+")</small><br><small>"+ch.goal+"</small></span></button>";
  if(openChap===i){h+="<div data-gaya='margin-top:10px'>"+chapFigure(i)+"<p><b>Tujuan:</b> "+ch.goal+"</p><p>"+ch.body+"</p><p><b>Contoh:</b> "+ch.ex+"</p><p><small>Lihat gambarnya, baca keterangannya, lalu praktik langsung dengan data yang sama:</small></p>"+
   "<button class='primary' data-try='"+i+"' data-gaya='width:100%'>▶ Coba di Lembar Kerja</button>"+
   "<div class='quiz'><p><b>Latihan singkat:</b> "+ch.q+"</p>"+
   ch.opts.map((o,j)=>"<button data-quiz='"+i+":"+j+"'>"+o+"</button>").join("")+
   "<p id='quizMsg"+i+"'><small>"+(done?"Bab ini sudah selesai. Kamu boleh mengulang latihannya.":"Jawab dengan benar untuk menyelesaikan bab ini dan mendapat 10 poin.")+"</small></p></div></div>"}
  h+="</div>"});
 v.innerHTML=h;applyGaya(v);
 v.querySelectorAll("[data-chap]").forEach(b=>b.onclick=()=>{openChap=openChap===+b.dataset.chap?-1:+b.dataset.chap;renderLearn()});
 v.querySelectorAll("[data-try]").forEach(b=>b.onclick=()=>tryChapter(+b.dataset.try));
 v.querySelectorAll("[data-quiz]").forEach(b=>b.onclick=()=>{const[i,j]=b.dataset.quiz.split(":").map(Number);answerQuiz(i,j)});
}
function answerQuiz(i,j){const m=$("quizMsg"+i);
 if(j===CHAPTERS[i].a){if(!progress.done[i]){progress.done[i]=1;progress.points+=10;saveProgress()}
  m.innerHTML="<b data-gaya='color:var(--ok)'>Benar! Bab "+(i+1)+" selesai, +10 poin.</b>";applyGaya(m);setTimeout(renderLearn,900)}
 else{m.innerHTML="<b data-gaya='color:var(--bad)'>Belum tepat. Baca lagi penjelasannya di atas, lalu coba lagi.</b>";applyGaya(m)}}
function tryChapter(i){showMode("excel");const kind=CHAPTERS[i].setup;
 if(kind==="example")loadExample();
 else if(kind==="ops"){pushUndo();const sh=newSheet("Operator");wb={sheets:[sh],active:0};
  [["Rumus","Hasil"],["=10+5*2",""],["=(10+5)*2",""],["=8/2+3",""],["=2^3",""],["=50%*200",""]].forEach((row,r)=>row.forEach((v,c)=>{if(v)sh.cells[key(r,c)]={v,bold:r===0}}));
  for(let r=1;r<=5;r++)sh.cells[key(r,1)]={v:"="+["10+5*2","(10+5)*2","8/2+3","2^3","50%*200"][r-1]};
  sel={r:1,c:1};range=null;render();save();msg("Contoh operator dimuat. Ketuk sel kolom B untuk melihat rumusnya.","good")}
 else if(kind==="k8"||kind==="k8lookup"||kind==="k8chart"){pushUndo();
  if(kind==="k8chart"){const sh=newSheet("Suhu");wb={sheets:[sh],active:0};
   [["Hari","Suhu"],["Senin",29],["Selasa",31],["Rabu",30],["Kamis",33],["Jumat",32],["Sabtu",34],["Minggu",31]]
   .forEach((row,r)=>row.forEach((v,c)=>{sh.cells[key(r,c)]={v:String(v),bold:r===0,bg:r===0?"#d9edfb":undefined}}));
   sel={r:1,c:1};range={r1:1,c1:1,r2:7,c2:1};render();save();
   msg("Contoh suhu seminggu dimuat, rentang B2:B8 sudah terpilih. Tekan Sisipkan > Sisipkan Grafik > Line.","good")}
  else{const sh=newSheet("Data Kelas 8");wb={sheets:[sh],active:0};
   const head=["Nama","Kelas","Nilai","Kehadiran"];
   const rows=[["Andi","8A",80,90],["Budi","8A",65,75],["Citra","8B",92,98],["Dewi","8B",74,85],
    ["Eko","8A",88,95],["Fani","8C",70,80],["Gilang","8C",95,100],["Hana","8B",60,70],
    ["Irfan","8A",77,88],["Joko","8C",83,92],["Kirana","8B",90,97],["Lutfi","8A",68,78]];
   head.forEach((v,c)=>{sh.cells[key(0,c)]={v,bold:true,bg:"#d9edfb"}});
   rows.forEach((row,r)=>row.forEach((v,c)=>{sh.cells[key(r+1,c)]={v:String(v)}}));
   if(kind==="k8lookup"){
    sh.cells[key(0,5)]={v:"NIS",bold:true,bg:"#fff2cc"};sh.cells[key(0,6)]={v:"Nama",bold:true,bg:"#fff2cc"};
    rows.forEach((row,r)=>{sh.cells[key(r+1,5)]={v:String(1001+r)};sh.cells[key(r+1,6)]={v:row[0]}});
    sh.cells[key(14,0)]={v:"Cari NIS"};sh.cells[key(14,1)]={v:"1003"};
    sh.cells[key(14,2)]={v:"=VLOOKUP(B15,F2:G13,2,0)"};
    sel={r:14,c:2};range=null;render();save();
    msg("Contoh VLOOKUP dimuat: sel C15 mencari NIS di B15 pada tabel F2:G13. Ubah B15 jadi 9999 untuk melihat #N/A.","good")}
   else{sel={r:0,c:0};range={r1:0,c1:0,r2:12,c2:3};render();save();
    msg("Contoh data kelas 8 dimuat (12 siswa), tabel A1:D13 terpilih. Coba COUNTIF/SUMIF/AVERAGEIF, MEDIAN, LARGE, atau Data > Saring.","good")}}}
 else{pushUndo();wb={sheets:[newSheet()],active:0};sel={r:0,c:0};range=null;render();save();msg("Lembar kosong untuk bab "+(i+1)+". Ikuti contoh pada materi.","good")}}
function showMode(m){$("excelView").classList.toggle("hidden",m!=="excel");$("learnView").classList.toggle("hidden",m!=="learn");
 $("modeExcelBtn").classList.toggle("on",m==="excel");$("modeLearnBtn").classList.toggle("on",m==="learn");
 if(m==="learn")renderLearn()}
$("modeExcelBtn").onclick=()=>showMode("excel");
$("modeLearnBtn").onclick=()=>showMode("learn");

/* ===== Ribbon tabs & dropdown ===== */
document.querySelectorAll(".rtabs button").forEach(b=>b.onclick=()=>{
 document.querySelectorAll(".rtabs button").forEach(x=>x.classList.toggle("on",x===b));
 document.querySelectorAll(".rpanel").forEach(p=>p.classList.toggle("on",p.dataset.panel===b.dataset.tab));
 closeDropdowns()});
function closeDropdowns(except){document.querySelectorAll(".ddmenu.open").forEach(m=>{if(m!==except)m.classList.remove("open")})}
document.querySelectorAll("[data-dd]").forEach(b=>b.onclick=e=>{e.stopPropagation();
 const m=$(b.dataset.dd),was=m.classList.contains("open");closeDropdowns();
 if(!was){m.classList.add("open");m.scrollTop=0;
  const r=b.getBoundingClientRect();
  m.style.top=(r.bottom+4)+"px";m.style.left=r.left+"px";
  const mr=m.getBoundingClientRect();
  if(mr.right>window.innerWidth-6)m.style.left=Math.max(6,window.innerWidth-mr.width-6)+"px";
  if(mr.bottom>window.innerHeight-6)m.style.top=Math.max(6,r.top-mr.height-4)+"px"}});
document.addEventListener("click",e=>{if(!e.target.closest(".dd"))closeDropdowns()});
document.querySelectorAll(".ddmenu button").forEach(b=>b.addEventListener("click",()=>closeDropdowns()));
/* AutoSum */
document.querySelectorAll("[data-autosum]").forEach(b=>b.onclick=()=>{
 const f=b.dataset.autosum,rg=range;
 if(rg&&(rg.r2>rg.r1||rg.c2>rg.c1)){
  const target=rg.c2===rg.c1?{r:rg.r2+1,c:rg.c1}:{r:rg.r1,c:rg.c2+1};
  if(target.r>=sheet().rows)sheet().rows=target.r+1;
  if(target.c>=sheet().cols)sheet().cols=target.c+1;
  pushUndo();ensure(target.r,target.c).v="="+f+"("+addr(rg.r1,rg.c1)+":"+addr(rg.r2,rg.c2)+")";
  sel=target;range=null;render();save();
  msg("AutoSum "+f+" ditulis di "+addr(target.r,target.c)+".","good")}
 else{$("fxInput").value="="+f+"(";editingFormula=true;$("fxInput").focus();
  msg("AutoSum "+f+": ketuk sel awal, ketik :, ketuk sel akhir, lalu ) dan Enter.")}});
/* Number Format */
const FMT_LABEL={general:"General",number:"Number",currency:"Currency",percentage:"Percentage",date:"Date"};
document.querySelectorAll("[data-fmt]").forEach(b=>b.onclick=()=>{
 applyToRange(cl=>{if(b.dataset.fmt==="general")delete cl.fmt;else cl.fmt=b.dataset.fmt});
 $("numFmtLabel").textContent=FMT_LABEL[b.dataset.fmt];
 msg("Number Format: "+FMT_LABEL[b.dataset.fmt]+" diterapkan.","good")});
/* Copy / Paste internal */
let clipboard=null;
$("copyBtn").onclick=()=>{const rg=range||{r1:sel.r,c1:sel.c,r2:sel.r,c2:sel.c};clipboard={rg,cells:{}};
 for(let r=rg.r1;r<=rg.r2;r++)for(let c=rg.c1;c<=rg.c2;c++){const cl=cell(r,c);
  if(cl)clipboard.cells[key(r-rg.r1,c-rg.c1)]=JSON.parse(JSON.stringify(cl))}
 msg("Salin "+addr(rg.r1,rg.c1)+":"+addr(rg.r2,rg.c2)+". Ketuk sel tujuan lalu Tempel.","good")};
$("pasteBtn").onclick=()=>{if(!clipboard){msg("Belum ada yang disalin. Pilih sel/rentang lalu Salin.","bad");return}
 pushUndo();const dr=sel.r-clipboard.rg.r1,dc=sel.c-clipboard.rg.c1;let n=0;
 for(const k in clipboard.cells){const[a,b]=k.split(",").map(Number),r=sel.r+a,c=sel.c+b;
  if(coveredBy(r,c)||sheet().merges[key(r,c)])continue;
  if(r>=sheet().rows)sheet().rows=r+1;if(c>=sheet().cols)sheet().cols=c+1;
  const copy=JSON.parse(JSON.stringify(clipboard.cells[k]));
  copy.v=shiftFormula(copy.v,dr,dc);sheet().cells[key(r,c)]=copy;n++}
 render();save();msg("Tempel selesai, "+n+" sel. Referensi relatif bergeser, $ tetap.","good")};
/* Insert / Delete Rows & Columns (referensi rumus ikut bergeser) */
function shiftRefs(v,axis,at,delta){if(!String(v).startsWith("="))return v;
 const adj=(r,c,isEnd,isRange)=>{ /* delete di dalam rentang: rentang menyusut, bukan #REF! */
  let v=axis==="r"?r:c;
  if(delta>0){if(v>=at)v++}
  else if(v>at)v--;
  else if(v===at&&!isRange)return null;
  else if(v===at&&isEnd)v--;
  return v};
 return String(v).split(/("[^"]*")/).map(part=>part.startsWith('"')?part:
  part.replace(/(?<![A-Za-z0-9_$])(\$?)([A-Za-z]{1,3})(\$?)([0-9]+)(?::(\$?)([A-Za-z]{1,3})(\$?)([0-9]+))?(?!\()/g,
  (m,ca,letters,ra,row,ca2,letters2,ra2,row2)=>{
   const colOf=L=>{let c=0;for(const ch of L.toUpperCase())c=c*26+(ch.charCodeAt(0)-64);return c-1};
   let c=colOf(letters),r=+row-1;
   if(letters2!==undefined){let c2=colOf(letters2),r2=+row2-1;
    if(axis==="r"){const a=adj(r,c,false,true),b=adj(r2,c2,true,true);r=a;r2=b;if(r2<r)return"#REF!"}
    else{const a=adj(r,c,false,true),b=adj(r2,c2,true,true);c=a;c2=b;if(c2<c)return"#REF!"}
    return ca+colName(c)+ra+(r+1)+":"+ca2+colName(c2)+ra2+(r2+1)}
   if(axis==="r"){const a=adj(r,c,false);if(a===null)return"#REF!";r=a}
   else{const a=adj(r,c,false);if(a===null)return"#REF!";c=a}
   if(c<0||r<0)return"#REF!";
   return ca+colName(c)+ra+(r+1)})).join("")}
function insertDelete(axis,delta){const sh=sheet(),at=axis==="r"?sel.r:sel.c;
 if(delta<0&&(axis==="r"?sh.rows:sh.cols)<=1){msg("Tidak bisa menghapus yang terakhir.","bad");return}
 pushUndo();const cells={},merges={};
 for(const k in sh.cells){const[r,c]=k.split(",").map(Number);
  if(delta<0&&((axis==="r"&&r===at)||(axis==="c"&&c===at)))continue;
  let nr=r,nc=c;
  if(axis==="r"&&(r>at||(delta>0&&r===at)))nr=r+delta;
  if(axis==="c"&&(c>at||(delta>0&&c===at)))nc=c+delta;
  const cl=JSON.parse(JSON.stringify(sh.cells[k]));cl.v=shiftRefs(cl.v,axis,at,delta);
  cells[key(nr,nc)]=cl}
 for(const k in sh.merges){const[r,c]=k.split(",").map(Number),m=sh.merges[k];
  if(delta<0&&axis==="r"&&at>=r&&at<=m.r2&&m.r2===r)continue;
  if(delta<0&&axis==="c"&&at>=c&&at<=m.c2&&m.c2===c)continue;
  const adj=(v,isStart)=>{if(delta>0)return v>=at?v+1:v;return v>at?v-1:v};
  let nr=r,nc=c,nr2=m.r2,nc2=m.c2;
  if(axis==="r"){nr=adj(r);nr2=adj(m.r2)}else{nc=adj(c);nc2=adj(m.c2)}
  if(nr2<nr||nc2<nc)continue;
  merges[key(nr,nc)]={r2:nr2,c2:nc2}}
 sh.cells=cells;sh.merges=merges;
 if(axis==="r")sh.rows+=delta;else sh.cols+=delta;
 const adjIdx=v=>delta>0?(v>=at?v+1:v):(v>at?v-1:v);
 if(axis==="r"){sh.hiddenRows=(sh.hiddenRows||[]).filter(v=>!(delta<0&&v===at)).map(adjIdx)}
 else{sh.hiddenCols=(sh.hiddenCols||[]).filter(v=>!(delta<0&&v===at)).map(adjIdx)}
 if(sh.filter){if(axis==="r"){sh.filter.r1=adjIdx(sh.filter.r1);sh.filter.r2=adjIdx(sh.filter.r2)}
  else{sh.filter.c1=adjIdx(sh.filter.c1);sh.filter.c2=adjIdx(sh.filter.c2);
   const cols={};for(const c in sh.filter.cols){if(delta<0&&+c===at)continue;cols[adjIdx(+c)]=sh.filter.cols[c]}sh.filter.cols=cols}}
 if(sh.table){if(axis==="r"){sh.table.r1=adjIdx(sh.table.r1);sh.table.r2=adjIdx(sh.table.r2)}
  else{sh.table.c1=adjIdx(sh.table.c1);sh.table.c2=adjIdx(sh.table.c2)}}
 if(sh.freeze){if(axis==="r")sh.freeze.r=Math.max(0,adjIdx(sh.freeze.r));else sh.freeze.c=Math.max(0,adjIdx(sh.freeze.c));
  if(!sh.freeze.r&&!sh.freeze.c)sh.freeze=null}
 sel={r:Math.min(sel.r,sh.rows-1),c:Math.min(sel.c,sh.cols-1)};
 range=null;render();save();
 msg((delta>0?"Insert ":"Delete ")+(axis==="r"?"Rows":"Columns")+" di "+(axis==="r"?"row "+(at+1):"column "+colName(at))+" selesai.","good")}
document.querySelectorAll("[data-inscell]").forEach(b=>b.onclick=()=>{
 if(b.dataset.inscell==="sheet"){$("insertSheetBtn").click()}
 else insertDelete(b.dataset.inscell==="rows"?"r":"c",1)});
document.querySelectorAll("[data-delcell]").forEach(b=>b.onclick=()=>{
 if(b.dataset.delcell==="sheet")deleteActiveSheet()
 else insertDelete(b.dataset.delcell==="rows"?"r":"c",-1)});
$("insertSheetBtn").onclick=()=>{pushUndo();wb.sheets.push(newSheet("Sheet"+(wb.sheets.length+1)));wb.active=wb.sheets.length-1;sel={r:0,c:0};range=null;render();save();msg("Sisipkan Lembar selesai.","good")};
/* Sort A to Z / Z to A: baris diurutkan UTUH semua kolom sheet,
   kunci urutan kolom pertama rentang terpilih (atau kolom sel aktif di
   dalam rentang). Memilih satu kolom saja tidak lagi memisahkan nama
   dari nilainya. Sel kosong selalu di bawah. */
function sortRange(dir){const rg=range;
 if(!rg||rg.r2<=rg.r1){msg("Pilih rentang minimal dua baris dulu (seret jari), lalu Sort.","bad");return}
 const sh=sheet();
 for(const k in sh.merges){const[a,b]=k.split(",").map(Number),m=sh.merges[k];
  if(rg.r1<=m.r2&&rg.r2>=a){msg("Sort tidak bisa pada rows yang ada sel gabungannya. Pisah Sel dulu.","bad");return}}
 const keyCol=(sel.c>=rg.c1&&sel.c<=rg.c2)?sel.c:rg.c1;
 pushUndo();const rows=[];
 for(let r=rg.r1;r<=rg.r2;r++){const row=[];
  for(let c=0;c<sh.cols;c++)row.push(sh.cells[key(r,c)]?JSON.parse(JSON.stringify(sh.cells[key(r,c)])):null);
  const d=displayVal(r,keyCol);
  row._k=d.err?"":(d.num!==undefined?d.num:d.text);
  row._empty=d.text==="";
  rows.push(row)}
 rows.sort((a,b)=>{
  if(a._empty&&b._empty)return 0;
  if(a._empty)return 1;if(b._empty)return -1;
  const x=a._k,y=b._k;
  const cmp=(typeof x==="number"&&typeof y==="number")?x-y
    :(typeof x==="number"?-1:typeof y==="number"?1:String(x).localeCompare(String(y),"id",{numeric:true}));
  return dir*cmp});
 rows.forEach((row,i)=>{const r=rg.r1+i;
  for(let c=0;c<sh.cols;c++){const cl=row[c];
   if(cl)sh.cells[key(r,c)]=cl;else delete sh.cells[key(r,c)]}});
 sel={r:rg.r1,c:keyCol};render();save();
 msg("Urut "+(dir>0?"A ke Z":"Z ke A")+" selesai: baris "+(rg.r1+1)+"-"+(rg.r2+1)+" diurutkan utuh semua kolom berdasarkan kolom "+colName(keyCol)+".","good")}
$("sortAscBtn").onclick=()=>sortRange(1);
$("sortDescBtn").onclick=()=>sortRange(-1);
/* 9 Insert Table: rentang terpilih menjadi tabel berjudul —
   baris pertama judul (tebal, putih di atas hijau, tengah), baris isi
   belang-belang, Garis Tepi semua, tombol saring di judul. Judul kosong
   diisi nama kolomnya. Tanpa rentang, tabel data yang ada dipakai. */
$("insertTableBtn").onclick=()=>{
 const sh=sheet();
 let rg=(range&&(range.r2>range.r1||range.c2>range.c1))?{...range}:usedRange();
 if(!rg||rg.r2<=rg.r1){msg("Pilih rentang tabel minimal dua baris dulu (seret jari dari judul sampai data terakhir), lalu Sisipkan > Sisipkan Tabel.","bad");return}
 for(const k in sh.merges){const[a,b]=k.split(",").map(Number),m=sh.merges[k];
  if(rg.r1<=m.r2&&rg.r2>=a&&rg.c1<=m.c2&&rg.c2>=b){msg("Sisipkan Tabel tidak bisa pada rentang yang ada sel gabungannya. Pisah Sel dulu.","bad");return}}
 pushUndo();
 for(let c=rg.c1;c<=rg.c2;c++){const cl=ensure(rg.r1,c);
  if(!cl.v)cl.v="Kolom "+colName(c);
  cl.bold=true;cl.color="#ffffff";cl.bg="#217346";cl.align="center";
  cl.borders={top:1,right:1,bottom:1,left:1};delete cl.border}
 for(let r=rg.r1+1;r<=rg.r2;r++)for(let c=rg.c1;c<=rg.c2;c++){
  if(coveredBy(r,c))continue;const cl=ensure(r,c);
  cl.bg=(r-rg.r1)%2?"#e2efda":"#ffffff";
  if(cl.color==="#ffffff")delete cl.color;
  cl.borders={top:1,right:1,bottom:1,left:1};delete cl.border}
 sh.table={...rg};
 sh.filter={...rg,cols:{}};
 range={...rg};sel={r:rg.r1,c:rg.c1};render();save();
 msg("Sisipkan Tabel selesai: "+addr(rg.r1,rg.c1)+":"+addr(rg.r2,rg.c2)+" menjadi tabel berjudul. Ketuk tombol \u29e9\u25be di judul untuk menyaring, Data > Hapus Saringan untuk menampilkan semua.","good")};
/* Data: Filter */
function usedRange(){const sh=sheet();let r2=0,c2=0,found=false;
 for(const k in sh.cells){const[r,c]=k.split(",").map(Number);
  if(sh.cells[k].v!==""&&sh.cells[k].v!=null){found=true;r2=Math.max(r2,r);c2=Math.max(c2,c)}}
 return found?{r1:0,c1:0,r2,c2}:null}
$("filterBtn").onclick=()=>{const sh=sheet();
 if(sh.filter){sh.filter=null;render();save();msg("Filter dimatikan, semua rows tampil lagi.","good");return}
 const rg=(range&&range.r2>range.r1)?{...range}:usedRange();
 if(!rg||rg.r2<=rg.r1){msg("Pilih rentang tabel dengan header dulu (seret jari), lalu Data > Filter.","bad");return}
 pushUndo();sh.filter={...rg,cols:{}};render();save();
 msg("Filter aktif pada "+addr(rg.r1,rg.c1)+":"+addr(rg.r2,rg.c2)+". Ketuk tombol ⧩▾ di header kolom untuk memilih nilai yang ditampilkan.","good")};
$("clearFilterBtn").onclick=()=>{const sh=sheet();
 if(!sh.filter){msg("Filter belum aktif.","bad");return}
 pushUndo();sh.filter.cols={};render();save();msg("Hapus Saringan: semua baris tampil lagi.","good")};
let filterCol=null;
function openFilterMenu(c,btn){const sh=sheet(),f=sh.filter;if(!f)return;
 filterCol=c;
 const vals=[];for(let r=f.r1+1;r<=f.r2;r++){const t=displayVal(r,c).text;
  if(!vals.includes(t))vals.push(t)}
 const allowed=f.cols[c]||null;
 const menu=$("filterMenu");
 menu.innerHTML="<b>Filter "+escapeHtml(displayVal(f.r1,c).text||colName(c))+"</b>"+
  vals.map(v=>"<label><input type='checkbox' data-fval='"+escapeHtml(v)+"'"+(!allowed||allowed.includes(v)?" checked":"")+">"+escapeHtml(v===""?"(kosong)":v)+"</label>").join("")+
  "<div data-gaya='display:flex;gap:6px;margin-top:8px'><button class='primary' id='filterOk' data-gaya='flex:1'>OK</button>"+
  "<button id='filterClearCol' data-gaya='flex:1'>Hapus Saringan</button></div>";
 applyGaya(menu);menu.classList.add("open");
 const r=btn.getBoundingClientRect();
 menu.style.top=Math.min(r.bottom+4,window.innerHeight-menu.offsetHeight-6)+"px";
 menu.style.left=Math.max(6,Math.min(r.left,window.innerWidth-menu.offsetWidth-6))+"px";
 $("filterOk").onclick=()=>{pushUndo();
  const checked=[...menu.querySelectorAll("[data-fval]:checked")].map(x=>x.dataset.fval);
  if(checked.length===vals.length)delete f.cols[c];else f.cols[c]=checked;
  menu.classList.remove("open");render();save();
  msg("Filter kolom "+colName(c)+" diterapkan. Rows yang tidak cocok disembunyikan.","good")};
 $("filterClearCol").onclick=()=>{pushUndo();delete f.cols[c];
  menu.classList.remove("open");render();save();msg("Hapus Saringan kolom "+colName(c)+".","good")}}
document.addEventListener("click",e=>{const m=$("filterMenu");
 if(m.classList.contains("open")&&!m.contains(e.target)&&!e.target.closest("[data-filtercol]"))m.classList.remove("open")});
/* View: Freeze Panes, Hide & Unhide, Gridlines */
document.querySelectorAll("[data-freeze]").forEach(b=>b.onclick=()=>{const sh=sheet(),mode=b.dataset.freeze;
 pushUndo();
 if(mode==="off")sh.freeze=null;
 else if(mode==="top")sh.freeze={r:1,c:0};
 else if(mode==="first")sh.freeze={r:0,c:1};
 else if(sel.r===0&&sel.c===0){msg("Bekukan Panel: ketuk sel di bawah-kanan judul dulu, misalnya B2, lalu Bekukan Panel.","bad");return}
 else sh.freeze={r:sel.r,c:sel.c};
 $("freezeBtn").classList.toggle("on",!!sh.freeze);
 render();save();
 msg(sh.freeze?("Bekukan Panel aktif di "+addr(sh.freeze.r,sh.freeze.c)+": baris di atas dan kolom di kiri sel itu tetap terlihat saat menggulir.")
              :"Unfreeze Panes: bekukan dimatikan.","good")});
document.querySelectorAll("[data-hide]").forEach(b=>b.onclick=()=>{const sh=sheet(),mode=b.dataset.hide;
 sh.hiddenRows=sh.hiddenRows||[];sh.hiddenCols=sh.hiddenCols||[];
 pushUndo();
 if(mode==="rows"){const rg=range||{r1:sel.r,r2:sel.r};
  for(let r=rg.r1;r<=rg.r2;r++)if(!sh.hiddenRows.includes(r))sh.hiddenRows.push(r);
  msg("Sembunyikan Baris selesai. Tampilan > Sembunyi & Tampilkan > Tampilkan Baris untuk menampilkan lagi.","good")}
 else if(mode==="cols"){const rg=range||{c1:sel.c,c2:sel.c};
  for(let c=rg.c1;c<=rg.c2;c++)if(!sh.hiddenCols.includes(c))sh.hiddenCols.push(c);
  msg("Sembunyikan Kolom selesai. Tampilan > Sembunyi & Tampilkan > Tampilkan Kolom untuk menampilkan lagi.","good")}
 else if(mode==="unrows"){sh.hiddenRows=[];msg("Tampilkan Baris: semua baris tampil lagi.","good")}
 else{sh.hiddenCols=[];msg("Tampilkan Kolom: semua kolom tampil lagi.","good")}
 render();save()});
$("gridlinesBtn").onclick=()=>{const off=gridWrap.classList.toggle("nogrid");
 $("gridlinesBtn").classList.toggle("on",off);
 msg(off?"Gridlines disembunyikan.":"Gridlines ditampilkan.","good")};
/* mulai */
load();render();syncUndo();
if(!localStorage.getItem(LS))loadExample();
if(document.body.dataset.mode==="learn")showMode("learn");
