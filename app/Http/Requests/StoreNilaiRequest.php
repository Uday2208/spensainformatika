<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreNilaiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    // Aturan persis validasi lama di GuruController::storeNilai
    // (audit butir 22: komponen nilai per siswa 0-100 di server).
    public function rules(): array
    {
        return [
            'bab' => 'required|string',
            'nilai' => 'required|array',
            'nilai.*' => 'array',
            'nilai.*.harian' => 'nullable|numeric|min:0|max:100',
            'nilai.*.tugas' => 'nullable|numeric|min:0|max:100',
            'nilai.*.quiz' => 'nullable|numeric|min:0|max:100',
            'nilai.*.proyek' => 'nullable|numeric|min:0|max:100',
            'nilai.*.ulangan' => 'nullable|numeric|min:0|max:100',
            'p_harian' => 'nullable|numeric|min:0|max:100',
            'p_tugas' => 'nullable|numeric|min:0|max:100',
            'p_quiz' => 'nullable|numeric|min:0|max:100',
            'p_proyek' => 'nullable|numeric|min:0|max:100',
            'p_ulangan' => 'nullable|numeric|min:0|max:100',
        ];
    }
}
