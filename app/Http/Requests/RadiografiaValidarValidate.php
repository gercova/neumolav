<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RadiografiaValidarValidate extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, string> */
    public function rules(): array
    {
        return [
            'accion' => 'required|string|in:aprobada,rechazada,corregida',
            'diagnostico_especialista' => 'required|string|min:10|max:5000',
            'comentario' => 'nullable|string|max:2000',
            'etiqueta_dataset' => 'nullable|array',
            'etiqueta_dataset.*' => 'integer|in:0,1',
            'marcar_dataset' => 'nullable|boolean',
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'accion.required' => 'La acción de validación es obligatoria.',
            'accion.in' => 'La acción debe ser: aprobada, rechazada o corregida.',
            'diagnostico_especialista.required' => 'El diagnóstico del especialista es obligatorio.',
            'diagnostico_especialista.min' => 'El diagnóstico debe tener al menos 10 caracteres.',
            'diagnostico_especialista.max' => 'El diagnóstico no puede superar 5000 caracteres.',
            'comentario.max' => 'El comentario no puede superar 2000 caracteres.',
            'etiqueta_dataset.*.in' => 'Las etiquetas de dataset deben ser 0 o 1.',
        ];
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('accion')) {
            $this->merge(['accion' => strtolower((string) $this->accion)]);
        }
    }
}
