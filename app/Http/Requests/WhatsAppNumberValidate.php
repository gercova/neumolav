<?php

namespace App\Http\Requests;

use App\Services\ApachiyService;
use Closure;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Número de WhatsApp, con las opciones del documento cuando se envía uno.
 */
class WhatsAppNumberValidate extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'telefono' => ['required', 'string', 'max:25', function (string $attribute, mixed $value, Closure $fail): void {
                if (is_string($value) && ApachiyService::normalizePhone($value) === null) {
                    $fail('Ingrese un celular de 9 dígitos o, si es de otro país, el número con + y código de país.');
                }
            }],
            'formato' => 'nullable|in:a4,a5',
            'firmante_id' => 'nullable|integer',
        ];
    }

    public function messages(): array
    {
        return [
            'telefono.required' => 'Ingrese el número de WhatsApp.',
            'telefono.max' => 'El número de WhatsApp es demasiado largo.',
            'formato.in' => 'El formato debe ser A4 o A5.',
            'firmante_id.integer' => 'Seleccione un especialista de la lista.',
        ];
    }

    /**
     * Número con código de país y solo dígitos.
     */
    public function phone(): string
    {
        return (string) ApachiyService::normalizePhone($this->validated('telefono'));
    }
}
