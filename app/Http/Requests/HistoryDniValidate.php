<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class HistoryDniValidate extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'dni' => 'required|string|min:6|max:15',
        ];
    }

    public function messages(): array
    {
        return [
            'dni.required' => 'El campo Documento/DNI es obligatorio.',
            'dni.min' => 'El número de documento no cumple con la longitud mínima.',
            'dni.max' => 'El número de documento excede la longitud permitida.',
        ];
    }
}
