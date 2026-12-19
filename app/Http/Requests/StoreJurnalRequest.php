<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreJurnalRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // kepemilikan kelas diperiksa controller (403)
    }

    public function rules(): array
    {
        return [
            'kelas_id' => 'required|exists:kelas,id',
            'tanggal' => 'required|date',
            'pertemuan' => 'required|string|max:50',
            'materi' => 'required|string|max:255',
            'tujuan_pembelajaran' => 'nullable|string',
            'kegiatan' => 'nullable|string',
            'catatan' => 'nullable|string',
            'tindak_lanjut' => 'nullable|string',
        ];
    }
}
