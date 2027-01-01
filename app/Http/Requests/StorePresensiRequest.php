<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StorePresensiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return ['tanggal' => 'required|date', 'absensi' => 'required|array', 'absensi.*' => 'required|in:hadir,sakit,izin,alpha,dispen'];
    }
}
