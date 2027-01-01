<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class HapusPresensiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return ['tanggal_hapus' => 'required|date', 'kelas_id_hapus' => 'required'];
    }
}
