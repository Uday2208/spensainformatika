<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateNilaiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    // Aturan persis validasi lama di GuruController::updateNilai.
    public function rules(): array
    {
        return [
            'bab' => 'required|string',
            'harian' => 'nullable|numeric|min:0|max:100',
            'tugas' => 'required|numeric|min:0|max:100',
            'quiz' => 'required|numeric|min:0|max:100',
            'proyek' => 'required|numeric|min:0|max:100',
            'ulangan' => 'nullable|numeric|min:0|max:100',
            'p_harian' => 'nullable|numeric|min:0|max:100',
            'p_tugas' => 'nullable|numeric|min:0|max:100',
            'p_quiz' => 'nullable|numeric|min:0|max:100',
            'p_proyek' => 'nullable|numeric|min:0|max:100',
            'p_ulangan' => 'nullable|numeric|min:0|max:100',
        ];
    }
}
