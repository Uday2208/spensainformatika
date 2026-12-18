<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;
class LatihanSheetSoalGuru extends Model
{
    protected $table = 'latihan_sheet_soal_gurus';
    protected $fillable = ['guru_id','kelas_id','kelompok','judul','cerita','tugas','header_a','header_b','data_json','label_target','hasil','fungsi','petunjuk_json','pembahasan','terbit'];
    protected $casts = ['terbit' => 'boolean'];
    public static function tabelAda(): bool { try { return Schema::hasTable('latihan_sheet_soal_gurus'); } catch (\Throwable $e) { return false; } }
    public function kelas() { return $this->belongsTo(Kelas::class); }
    public function kode(): string { return 'guru-' . $this->id; }
    public function keArray(): array {
        $data = json_decode($this->data_json, true) ?: [];
        $petunjuk = json_decode($this->petunjuk_json ?? '[]', true) ?: [];
        return [
            'kode' => $this->kode(), 'kelompok' => $this->kelompok, 'judul' => $this->judul,
            'tingkat' => 'Soal Guru', 'fungsi' => $this->fungsi ?: null,
            'cerita' => $this->cerita, 'tugas' => $this->tugas,
            'header' => [$this->header_a, $this->header_b], 'data' => $data,
            'label_target' => $this->label_target,
            'hasil' => is_numeric($this->hasil) ? (float) $this->hasil : $this->hasil,
            'petunjuk' => $petunjuk ?: ['Baca lagi tugasnya, lalu buat rumus diawali tanda =.'],
            'pembahasan' => $this->pembahasan ?: '',
            'soal_guru' => true,
        ];
    }
}
