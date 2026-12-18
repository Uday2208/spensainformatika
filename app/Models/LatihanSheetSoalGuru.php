<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;
class LatihanSheetSoalGuru extends Model
{
    protected $table = 'latihan_sheet_soal_gurus';
    protected $fillable = ['guru_id','kelas_id','kelompok','judul','cerita','tugas','header_a','header_b','data_json','label_target','hasil','fungsi','petunjuk_json','pembahasan','terbit','bawaan_kode','dihapus','tabel_json'];
    protected $casts = ['terbit' => 'boolean', 'dihapus' => 'boolean'];
    public static function tabelAda(): bool { try { return Schema::hasTable('latihan_sheet_soal_gurus'); } catch (\Throwable $e) { return false; } }
    public function kelas() { return $this->belongsTo(Kelas::class); }
    public function kode(): string { return $this->bawaan_kode ?: 'guru-' . $this->id; }
    public static function kolomBawaanAda(): bool { try { return Schema::hasColumn('latihan_sheet_soal_gurus','bawaan_kode') && Schema::hasColumn('latihan_sheet_soal_gurus','dihapus'); } catch (\Throwable $e) { return false; } }
    public static function kolomTabelAda(): bool { try { return Schema::hasColumn('latihan_sheet_soal_gurus','tabel_json'); } catch (\Throwable $e) { return false; } }
    public function tabel(): ?array {
        if (!self::kolomTabelAda() || !$this->tabel_json) return null;
        $t = json_decode($this->tabel_json, true);
        return (is_array($t) && !empty($t['kolom']) && !empty($t['baris'])) ? $t : null;
    }
    public function keArray(): array {
        $data = json_decode($this->data_json, true) ?: [];
        $petunjuk = json_decode($this->petunjuk_json ?? '[]', true) ?: [];
        return [
            'kode' => $this->kode(), 'kelompok' => $this->kelompok, 'judul' => $this->judul,
            'tingkat' => $this->bawaan_kode ? 'Bawaan sistem, disesuaikan' : 'Soal Guru', 'fungsi' => $this->fungsi ?: null,
            'cerita' => $this->cerita, 'tugas' => $this->tugas,
            'header' => [$this->header_a, $this->header_b], 'data' => $data,
            'label_target' => $this->label_target,
            'hasil' => is_numeric($this->hasil) ? (float) $this->hasil : $this->hasil,
            'petunjuk' => $petunjuk ?: ['Baca lagi tugasnya, lalu buat rumus diawali tanda =.'],
            'pembahasan' => $this->pembahasan ?: '',
            'soal_guru' => true, 'bawaan_kode' => $this->bawaan_kode, 'tabel' => $this->tabel(),
        ];
    }
}
