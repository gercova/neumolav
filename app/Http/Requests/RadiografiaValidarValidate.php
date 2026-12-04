<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RadiografiaValidarValidate extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, string>
     */
    public function rules(): array
    {
        return [
            'accion' => 'required|string|in:aprobada,rechazada,corregida',
            'diagnostico_especialista' => 'required_if:accion,corregida|nullable|string|min:10|max:5000',
            'comentario' => 'required_if:accion,rechazada|nullable|string|max:2000',
            'id_diagnostico' => 'nullable|integer|exists:diagnosticos,id,deleted_at,NULL',
            'marcar_dataset' => 'nullable|boolean',
            'etiqueta_correcta' => 'required_if:marcar_dataset,1,true|nullable|array|max:30',
            'etiqueta_correcta.*' => 'integer|in:0,1',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'accion.required' => 'La acción de revisión es obligatoria.',
            'accion.in' => 'La acción debe ser: aprobada, rechazada o corregida.',
            'diagnostico_especialista.required_if' => 'Al corregir el análisis debe registrar el diagnóstico del especialista.',
            'diagnostico_especialista.min' => 'El diagnóstico debe tener al menos 10 caracteres.',
            'diagnostico_especialista.max' => 'El diagnóstico no puede superar 5000 caracteres.',
            'comentario.required_if' => 'Al rechazar el análisis debe indicar el motivo.',
            'comentario.max' => 'El comentario no puede superar 2000 caracteres.',
            'id_diagnostico.exists' => 'El diagnóstico seleccionado no existe.',
            'marcar_dataset.boolean' => 'El campo marcar dataset debe ser verdadero o falso.',
            'etiqueta_correcta.required_if' => 'Para incluir la imagen en el dataset indique las etiquetas correctas.',
            'etiqueta_correcta.array' => 'Las etiquetas correctas deben enviarse como objeto etiqueta => 0|1.',
            'etiqueta_correcta.max' => 'No puede enviar más de 30 etiquetas.',
            'etiqueta_correcta.*.in' => 'Cada etiqueta debe valer 0 o 1.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'accion' => strtolower(trim((string) $this->accion)),
            'diagnostico_especialista' => $this->filled('diagnostico_especialista') ? trim(strip_tags((string) $this->diagnostico_especialista)) : null,
            'comentario' => $this->filled('comentario') ? trim(strip_tags((string) $this->comentario)) : null,
        ]);
    }
}
