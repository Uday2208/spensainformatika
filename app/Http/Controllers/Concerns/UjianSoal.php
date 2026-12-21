<?php

namespace App\Http\Controllers\Concerns;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use App\Models\Soal;
use App\Models\Ujian;

trait UjianSoal
{
    // ==================== SOAL ====================

    public function storeSoal(Request $request, $id)
    {
        $ujian = Ujian::findOrFail($id);
        $this->assertPemilik($ujian);

        if (!$ujian->isDraft()) {
            return back()->withErrors(['Tidak bisa menambah soal saat ujian aktif/selesai.']);
        }

        $rules = [
            'tipe' => 'required|in:pg,essay',
            'mode_essay' => 'nullable|in:otomatis,manual',
            'poin_wajib' => 'nullable|string|max:5000',
            'poin_pendukung' => 'nullable|string|max:5000',
            'pertanyaan' => 'required|string',
            'bobot' => 'required|integer|min:1|max:100',
        ];

        if ($request->tipe === 'pg') {
            $rules['opsi_a'] = 'required|string';
            $rules['opsi_b'] = 'required|string';
            $rules['opsi_c'] = 'required|string';
            $rules['opsi_d'] = 'required|string';
            $rules['jawaban_benar'] = 'required|in:a,b,c,d';
        }

        $request->validate($rules);

        $modeEssay = $request->tipe === 'essay' ? ($request->mode_essay ?? 'otomatis') : 'otomatis';
        $kolomModeAda = \Illuminate\Support\Facades\Schema::hasColumn('soals', 'mode_essay');
        if ($modeEssay === 'manual' && !$kolomModeAda) {
            return back()->withErrors(['Database belum diperbarui. Admin perlu menekan Jalankan Pembaruan Database di Pengaturan agar essay manual di buku bisa dipakai.']);
        }
        $kolomRubrikAda = \Illuminate\Support\Facades\Schema::hasColumn('soals', 'poin_wajib');
        if ($request->tipe === 'essay' && $modeEssay === 'otomatis') {
            if (!$kolomRubrikAda) {
                return back()->withErrors(['Database belum diperbarui. Admin perlu menekan Jalankan Pembaruan Database di Pengaturan agar rubrik kunci essay bisa dipakai.']);
            }
            if (\App\Models\Soal::pecahPoin($request->poin_wajib) === []) {
                return back()->withErrors(['Essay otomatis wajib diisi kunci jawaban: tulis poin wajib, satu poin per baris. AI menilai makna poin, bukan kata yang persis sama.'])->withInput();
            }
        }

        $maxUrutan = $ujian->soals()->max('urutan') ?? 0;

        $dataSoal = [
            'ujian_id' => $ujian->id,
            'tipe' => $request->tipe,
            'pertanyaan' => $request->pertanyaan,
            'opsi_a' => $request->opsi_a,
            'opsi_b' => $request->opsi_b,
            'opsi_c' => $request->opsi_c,
            'opsi_d' => $request->opsi_d,
            'jawaban_benar' => $request->jawaban_benar,
            'bobot' => $request->bobot,
            'urutan' => $maxUrutan + 1,
        ];
        if ($kolomModeAda) {
            $dataSoal['mode_essay'] = $modeEssay;
        }
        if ($kolomRubrikAda) {
            $otomatis = $request->tipe === 'essay' && $modeEssay === 'otomatis';
            $dataSoal['poin_wajib'] = $otomatis ? trim((string) $request->poin_wajib) : null;
            $dataSoal['poin_pendukung'] = $otomatis ? (trim((string) $request->poin_pendukung) ?: null) : null;
        }
        Soal::create($dataSoal);

        return back()->with('success', 'Soal berhasil ditambahkan!');
    }

    public function updateSoal(Request $request, $id, $soalId)
    {
        $ujian = Ujian::findOrFail($id);
        $this->assertPemilik($ujian);

        if (!$ujian->isDraft()) {
            return back()->withErrors(['Tidak bisa mengedit soal saat ujian aktif/selesai.']);
        }

        $soal = Soal::where('ujian_id', $id)->findOrFail($soalId);

        $rules = [
            'mode_essay' => 'nullable|in:otomatis,manual',
            'poin_wajib' => 'nullable|string|max:5000',
            'poin_pendukung' => 'nullable|string|max:5000',
            'pertanyaan' => 'required|string',
            'bobot' => 'required|integer|min:1|max:100',
        ];

        if ($soal->tipe === 'pg') {
            $rules['opsi_a'] = 'required|string';
            $rules['opsi_b'] = 'required|string';
            $rules['opsi_c'] = 'required|string';
            $rules['opsi_d'] = 'required|string';
            $rules['jawaban_benar'] = 'required|in:a,b,c,d';
        }

        $request->validate($rules);

        $modeEssay = $soal->tipe === 'essay' ? ($request->mode_essay ?? ($soal->mode_essay ?? 'otomatis')) : 'otomatis';
        $kolomModeAda = \Illuminate\Support\Facades\Schema::hasColumn('soals', 'mode_essay');
        if ($modeEssay === 'manual' && !$kolomModeAda) {
            return back()->withErrors(['Database belum diperbarui. Admin perlu menekan Jalankan Pembaruan Database di Pengaturan agar essay manual di buku bisa dipakai.']);
        }
        $kolomRubrikAda = \Illuminate\Support\Facades\Schema::hasColumn('soals', 'poin_wajib');
        if ($soal->tipe === 'essay' && $modeEssay === 'otomatis') {
            if (!$kolomRubrikAda) {
                return back()->withErrors(['Database belum diperbarui. Admin perlu menekan Jalankan Pembaruan Database di Pengaturan agar rubrik kunci essay bisa dipakai.']);
            }
            if (\App\Models\Soal::pecahPoin($request->poin_wajib) === []) {
                return back()->withErrors(['Essay otomatis wajib diisi kunci jawaban: tulis poin wajib, satu poin per baris. AI menilai makna poin, bukan kata yang persis sama.'])->withInput();
            }
        }

        $updateData = [
            'pertanyaan' => $request->pertanyaan,
            'bobot' => $request->bobot,
        ];
        if ($kolomModeAda) {
            $updateData['mode_essay'] = $modeEssay;
        }
        if ($kolomRubrikAda) {
            $otomatis = $soal->tipe === 'essay' && $modeEssay === 'otomatis';
            $updateData['poin_wajib'] = $otomatis ? trim((string) $request->poin_wajib) : null;
            $updateData['poin_pendukung'] = $otomatis ? (trim((string) $request->poin_pendukung) ?: null) : null;
        }

        if ($soal->tipe === 'pg') {
            $updateData['opsi_a'] = $request->opsi_a;
            $updateData['opsi_b'] = $request->opsi_b;
            $updateData['opsi_c'] = $request->opsi_c;
            $updateData['opsi_d'] = $request->opsi_d;
            $updateData['jawaban_benar'] = $request->jawaban_benar;
        }

        $soal->update($updateData);

        return back()->with('success', 'Soal berhasil diperbarui!');
    }

    public function destroySoal($id, $soalId)
    {
        $ujian = Ujian::findOrFail($id);
        $this->assertPemilik($ujian);

        if (!$ujian->isDraft()) {
            return back()->withErrors(['Tidak bisa menghapus soal saat ujian aktif/selesai.']);
        }

        Soal::where('ujian_id', $id)->findOrFail($soalId)->delete();
        return back()->with('success', 'Soal berhasil dihapus!');
    }
}
