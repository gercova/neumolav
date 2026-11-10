<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RadiografiaUploadValidate extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, string> */
    public function rules(): array
    {
        $maxKb = (int) config('radiology.max_file_size_kb', 20480);

        return [
            'id_historia' => 'required|integer|exists:historias,id',
            'id_examen' => 'nullable|integer|exists:examenes,id',
            'fecha_estudio' => 'required|date',
            'tipo_estudio' => 'required|string|in:rx_torax,tc,ecografia,otro',
            'id_lote' => 'nullable|integer|exists:radiografia_lotes_ingesta,id',
            'archivo' => 'required|file|mimes:jpeg,jpg,png,tiff,tif|max:'.$maxKb,
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'id_historia.required' => 'La historia clínica es obligatoria.',
            'id_historia.exists' => 'La historia clínica no existe.',
            'id_examen.exists' => 'El examen especificado no existe.',
            'fecha_estudio.required' => 'La fecha del estudio es obligatoria.',
            'fecha_estudio.date' => 'La fecha del estudio no tiene un formato válido.',
            'tipo_estudio.required' => 'El tipo de estudio es obligatorio.',
            'tipo_estudio.in' => 'El tipo de estudio no es válido.',
            'archivo.required' => 'El archivo de imagen es obligatorio.',
            'archivo.file' => 'El archivo no es válido.',
            'archivo.mimes' => 'El archivo debe ser una imagen JPEG, PNG o TIFF.',
            'archivo.max' => 'El archivo no debe superar '.config('radiology.max_file_size_kb', 20480).' KB.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'id_historia' => $this->id_historia ? (int) $this->id_historia : null,
            'id_examen' => $this->id_examen ? (int) $this->id_examen : null,
            'id_lote' => $this->id_lote ? (int) $this->id_lote : null,
        ]);
    }
}
