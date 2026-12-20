<?php
namespace App\Http\Controllers;
use App\Models\Kelas;
use App\Models\LatihanSheetHasil;
use App\Models\LatihanSheetSoal;
use App\Support\RumusSheet;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
class LatihanSheetController extends Controller {
 private function siap(): bool { return Schema::hasTable('latihan_sheet_soals'); }
 private function siswa(Request $r){ return $r->user()->siswa; }
 // SISWA
 public function siswaIndex(Request $r){
  $siswa=$this->siswa($r); $tingkat=[];
  foreach(['mudah'=>'Mudah','sedang'=>'Sedang','sulit'=>'Sulit'] as $k=>$label){
   $total=$this->siap()?LatihanSheetSoal::where('aktif',true)->where('tingkat',$k)->count():0;
   $selesai=0;$bintang=0;
   if($this->siap()&&$siswa){ $h=LatihanSheetHasil::where('siswa_id',$siswa->id)->where('benar',true)
     ->whereHas('soal',fn($q)=>$q->where('tingkat',$k))->get();
    $selesai=$h->count(); $bintang=$h->where('petunjuk_dipakai',0)->count(); }
   $tingkat[$k]=compact('label','total','selesai','bintang');
  }
  return view('siswa.latihan-sheet',compact('tingkat'));
 }
 public function siswaDaftar(Request $r,string $tingkat){
  abort_unless(in_array($tingkat,['mudah','sedang','sulit']),404);
  $siswa=$this->siswa($r);
  $soals=$this->siap()?LatihanSheetSoal::where('aktif',true)->where('tingkat',$tingkat)
    ->orderByRaw("CASE fungsi WHEN 'SUM' THEN 1 WHEN 'AVERAGE' THEN 2 WHEN 'MAX' THEN 3 WHEN 'MIN' THEN 4 WHEN 'COUNT' THEN 5 ELSE 6 END")->orderBy('urutan')->get():collect();
  $hasil=$siswa&&$this->siap()?LatihanSheetHasil::where('siswa_id',$siswa->id)->get()->keyBy('soal_id'):collect();
  return view('siswa.latihan-sheet-daftar',compact('tingkat','soals','hasil'));
 }
 public function siswaSoal(Request $r,int $id){
  $soal=LatihanSheetSoal::where('aktif',true)->findOrFail($id);
  $siswa=$this->siswa($r);
  $hasil=$siswa?LatihanSheetHasil::firstOrCreate(['siswa_id'=>$siswa->id,'soal_id'=>$soal->id],['mulai_at'=>now()]):null;
  $berikutnya=LatihanSheetSoal::where('aktif',true)->where('tingkat',$soal->tingkat)
    ->where(fn($q)=>$q->where('fungsi','>',$soal->fungsi)->orWhere(fn($q2)=>$q2->where('fungsi',$soal->fungsi)->where('urutan','>',$soal->urutan)))
    ->orderBy('fungsi')->orderBy('urutan')->first();
  return view('siswa.latihan-sheet-soal',compact('soal','hasil','berikutnya'));
 }
 public function siswaCek(Request $r,int $id){
  $data=$r->validate(['rumus'=>'required|string|max:255','petunjuk_dipakai'=>'nullable|integer|min:0|max:3']);
  $soal=LatihanSheetSoal::where('aktif',true)->findOrFail($id); $siswa=$this->siswa($r);
  $benar=RumusSheet::benar($data['rumus'],$soal);
  if($siswa){ $h=LatihanSheetHasil::firstOrCreate(['siswa_id'=>$siswa->id,'soal_id'=>$soal->id],['mulai_at'=>now()]);
   $h->percobaan++; $h->petunjuk_dipakai=max($h->petunjuk_dipakai,(int)($data['petunjuk_dipakai']??0));
   $h->rumus_siswa=$data['rumus']; if($benar){$h->benar=true;$h->selesai_at=now();} $h->save(); }
  return back()->with($benar?'success':'error',$benar
    ?((int)($data['petunjuk_dipakai']??0)>0?'Benar dengan petunjuk. Kerja bagus!':'Benar! Kerja bagus, tanpa petunjuk.')
    :'Hasilnya belum tepat, periksa rentang selnya.');
 }
 public function siswaBebas(){ return view('siswa.latihan-sheet-soal',['soal'=>null,'hasil'=>null,'berikutnya'=>null]); }
 // GURU
 public function guruIndex(Request $r){
  $tab=$r->query('tab','ringkasan');
  $soals=$this->siap()?LatihanSheetSoal::withCount(['hasils','hasils as benar_count'=>fn($q)=>$q->where('benar',true)])
    ->when($r->kelas,fn($q)=>$q->where('kelas',$r->kelas))->when($r->tingkat,fn($q)=>$q->where('tingkat',$r->tingkat))
    ->when($r->fungsi,fn($q)=>$q->where('fungsi',$r->fungsi))->orderBy('kelas')->orderBy('tingkat')->orderBy('fungsi')->orderBy('urutan')->get():collect();
  $hasils=$this->siap()?LatihanSheetHasil::with(['soal','siswa.user','siswa.kelas'])
    ->when($r->tingkat,fn($q)=>$q->whereHas('soal',fn($s)=>$s->where('tingkat',$r->tingkat)))
    ->when($r->fungsi,fn($q)=>$q->whereHas('soal',fn($s)=>$s->where('fungsi',$r->fungsi)))
    ->when($r->kelas_id,fn($q)=>$q->whereHas('siswa',fn($s)=>$s->where('kelas_id',$r->kelas_id)))
    ->when($r->tanggal,fn($q)=>$q->whereDate('updated_at',$r->tanggal))
    ->latest('updated_at')->paginate(50)->withQueryString():collect();
  $ringkasan=['total_soal'=>$soals->count(),
   'hari_ini'=>$this->siap()?LatihanSheetHasil::whereDate('updated_at',today())->distinct('siswa_id')->count('siswa_id'):0,
   'paling_salah'=>$soals->sortByDesc(fn($s)=>$s->hasils_count-$s->benar_count)->first()];
  $kelasList=Kelas::orderBy('nama_kelas')->get();
  return view('guru.latihan-sheet',compact('tab','soals','hasils','ringkasan','kelasList'));
 }
 public function guruStore(Request $r){
  $d=$r->validate(['judul'=>'required|string|max:255','kelas'=>'required|in:7,8,9','tingkat'=>'required|in:mudah,sedang,sulit',
   'fungsi'=>'required|string|max:20','cerita'=>'required|string','tabel'=>'nullable|string','tabel_sel'=>'nullable|array|max:20','tabel_sel.*'=>'array|max:10','tabel_sel.*.*'=>'nullable|string|max:255','sel_target'=>'required|string|max:10',
   'rumus_diharapkan'=>'required|string|max:255','pemeriksaan'=>'required|in:wajib_fungsi,bebas',
   'petunjuk1'=>'required|string','petunjuk2'=>'required|string','petunjuk3'=>'required|string']);
  $tabel=!empty($d['tabel_sel'])?array_map(fn($baris)=>array_map(function($sel){
     $sel=trim((string)$sel); return is_numeric($sel)?(str_contains($sel,'.')?(float)$sel:(int)$sel):$sel;},$baris),$d['tabel_sel'])
    :json_decode($d['tabel']??'',true);
  while(is_array($tabel)&&$tabel&&!array_filter(end($tabel),fn($sel)=>$sel!==''&&$sel!==null)) array_pop($tabel);
  if(!is_array($tabel)||count($tabel)<2) return back()->withErrors(['tabel'=>'Tabel data minimal dua baris.'])->withInput();
  unset($d['tabel_sel']);
  $d['tabel']=$tabel; $d['guru_id']=$r->user()->id; $d['urutan']=(int)LatihanSheetSoal::where('kelas',$d['kelas'])->where('tingkat',$d['tingkat'])->where('fungsi',$d['fungsi'])->max('urutan')+1;
  LatihanSheetSoal::create($d);
  return redirect()->route('guru.latihan-sheet',['tab'=>'kelola'])->with('success','Soal tersimpan.');
 }
 public function guruToggle(int $id){ $s=LatihanSheetSoal::findOrFail($id); $s->aktif=!$s->aktif; $s->save();
  return back()->with('success',$s->aktif?'Soal diaktifkan.':'Soal dinonaktifkan, riwayat hasil tetap utuh.'); }
 public function guruExport(){
  $rows=LatihanSheetHasil::with(['soal','siswa.user','siswa.kelas'])->latest('updated_at')->get();
  return response()->streamDownload(function()use($rows){ $o=fopen('php://output','w');
   fputcsv($o,['Nama','Kelas','Latihan','Tingkat','Benar','Percobaan','Petunjuk','Rumus Siswa','Selesai']);
   foreach($rows as $h) fputcsv($o,[$h->siswa?->user?->name,$h->siswa?->kelas?->nama_kelas,$h->soal?->judul,$h->soal?->tingkat,$h->benar?'Ya':'Tidak',$h->percobaan,$h->petunjuk_dipakai,$h->rumus_siswa,$h->selesai_at]);
   fclose($o); },'hasil-latihan-sheet.csv',['Content-Type'=>'text/csv']);
 }
}
