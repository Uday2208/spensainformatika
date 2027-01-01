<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class HapusNilaiBabRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    // Aturan persis validasi lama di GuruController::destroyNilaiByBab.
    public function rules(): array
    {
        return ['bab' => 'required|string'];
    }
}
