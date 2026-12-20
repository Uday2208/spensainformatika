<?php
namespace App\Support;
/** Evaluator rumus sheet sederhana: SUM AVERAGE MAX MIN COUNT IF, rentang, perbandingan. */
class RumusSheet {
 public static function nilai(string $rumus, array $tabel): mixed {
  $rumus=trim($rumus); if(!str_starts_with($rumus,'=')) throw new \InvalidArgumentException('Rumus diawali =');
  return self::expr(substr($rumus,1),$tabel);
 }
 private static function sel(string $a,array $t): mixed {
  if(!preg_match('/^([A-Z]+)(\d+)$/i',$a,$m)) return null;
  $c=0; foreach(str_split(strtoupper($m[1])) as $ch) $c=$c*26+(ord($ch)-64);
  return $t[(int)$m[2]-1][$c-1] ?? null;
 }
 private static function expr(string $e,array $t): mixed {
  $e=trim($e);
  if(preg_match('/^(SUM|AVERAGE|MAX|MIN|COUNT|IF)\((.*)\)$/is',$e,$m)){
   $fn=strtoupper($m[1]); $args=self::pisah($m[2]);
   if($fn==='IF'){ if(count($args)!==3) throw new \InvalidArgumentException('IF butuh 3 bagian');
    $v=self::expr($args[self::expr($args[0],$t)?1:2],$t); return $v; }
   $vals=[];
   foreach($args as $a){ $a=trim($a);
    if(preg_match('/^([A-Z]+\d+):([A-Z]+\d+)$/i',$a,$r)){
     preg_match('/^([A-Z]+)(\d+)$/i',$r[1],$x); preg_match('/^([A-Z]+)(\d+)$/i',$r[2],$y);
     $c1=ord(strtoupper($x[1]))-65;$c2=ord(strtoupper($y[1]))-65;
     for($c=min($c1,$c2);$c<=max($c1,$c2);$c++)for($row=min((int)$x[2],(int)$y[2]);$row<=max((int)$x[2],(int)$y[2]);$row++){
      $v=$t[$row-1][$c]??null; if(is_numeric($v))$vals[]=(float)$v; }
    } else { $v=self::expr($a,$t); if(is_numeric($v))$vals[]=(float)$v; }
   }
   if(!$vals && $fn!=='COUNT') throw new \InvalidArgumentException('Rentang kosong');
   return match($fn){'SUM'=>array_sum($vals),'AVERAGE'=>array_sum($vals)/count($vals),'MAX'=>max($vals),'MIN'=>min($vals),'COUNT'=>count($vals)};
  }
  if(preg_match('/^"([^"]*)"$/',$e,$m)) return $m[1];
  if(preg_match('/^(.+?)(>=|<=|<>|>|<|=)(.+)$/',$e,$m) && !preg_match('/^[A-Z]+\d+$/i',$e)){
   $l=self::expr($m[1],$t);$r=self::expr($m[3],$t);
   return match($m[2]){'>'=>$l>$r,'<'=>$l<$r,'>='=>$l>=$r,'<='=>$l<=$r,'<>'=>$l!=$r,'='=>$l==$r};
  }
  if(preg_match('/^[A-Z]+\d+$/i',$e)){ $v=self::sel($e,$t); return is_numeric($v)?(float)$v:$v; }
  if(is_numeric(str_replace(',','.',$e))) return (float)str_replace(',','.',$e);
  throw new \InvalidArgumentException('Rumus belum bisa dibaca');
 }
 private static function pisah(string $s): array {
  $out=[];$buf='';$dalam=false;$depth=0;
  foreach(str_split($s) as $ch){
   if($ch==='"')$dalam=!$dalam;
   if(!$dalam){ if($ch==='(')$depth++; if($ch===')')$depth--;
    if(($ch===';'||$ch===',')&&$depth===0){$out[]=$buf;$buf='';continue;} }
   $buf.=$ch;
  }
  $out[]=$buf; return $out;
 }
 public static function benar(string $rumusSiswa, $soal): bool {
  if($soal->pemeriksaan==='wajib_fungsi' && !preg_match('/\b'.preg_quote($soal->fungsi,'/').'\s*\(/i',$rumusSiswa)) return false;
  try{ $a=self::nilai($rumusSiswa,$soal->tabel); $b=self::nilai($soal->rumus_diharapkan,$soal->tabel); }
  catch(\Throwable){ return false; }
  if(is_numeric($a)&&is_numeric($b)) return abs((float)$a-(float)$b)<0.01;
  return strcasecmp(trim((string)$a),trim((string)$b))===0;
 }
}
