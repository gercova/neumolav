<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class DocumentLookupValidate extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'documento' => ['required', 'string', 'regex:/^(\d{8}|\d{11})$/D'],
        ];
    }

    public function messages(): array
    {
        return [
            'documento.required' => 'Ingrese el número de documento.',
            'documento.regex' => 'Ingrese un DNI de 8 dígitos o un RUC de 11 dígitos.',
        ];
    }
}
