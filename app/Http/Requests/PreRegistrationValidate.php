<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Solicitud de cita desde la web pública.
 */
class PreRegistrationValidate extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'id_td' => ['required', 'integer', Rule::in([1, 3, 4])],
            'dni' => [
                'required',
                'string',
                Rule::when($this->input('id_td') == 1, ['digits:8']),
                Rule::when($this->input('id_td') != 1, ['regex:/^[A-Z0-9]{6,11}$/']),
            ],
            'nombres' => ['required', 'string', 'min:5', 'max:150', "regex:/^[\pL\s.'-]+$/u"],
            'fecha_nacimiento' => ['required', 'date_format:Y-m-d', 'before_or_equal:today', 'after:1900-01-01'],
            'id_sexo' => ['required', Rule::in(['M', 'F'])],
            'telefono' => ['required', 'regex:/^(9\d{8}|[1-9]\d{9,10})$/'],
            'email' => ['nullable', 'email', 'max:100'],
            'fecha_cita' => [
                'required',
                'date_format:Y-m-d',
                'after_or_equal:today',
                'before_or_equal:'.now()->addDays(config('site.booking_max_days'))->format('Y-m-d'),
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if (is_string($value) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) && Carbon::parse($value)->isSunday()) {
                        $fail('Los domingos no hay atención. Elija otro día.');
                    }
                },
            ],
            'motivo' => ['nullable', 'string', 'max:500'],
            'consentimiento' => ['accepted'],
            'referencia_web' => ['prohibited'],
        ];
    }

    public function messages(): array
    {
        return [
            'id_td.required' => 'Elija el tipo de documento.',
            'id_td.in' => 'Elija un tipo de documento de la lista.',
            'dni.required' => 'Ingrese el número de documento.',
            'dni.digits' => 'El DNI tiene 8 dígitos.',
            'dni.regex' => 'Ingrese entre 6 y 11 letras o números, sin espacios.',
            'nombres.required' => 'Ingrese los nombres y apellidos del paciente.',
            'nombres.min' => 'Ingrese los nombres y apellidos completos.',
            'nombres.max' => 'El nombre no debe superar los 150 caracteres.',
            'nombres.regex' => 'El nombre solo puede contener letras.',
            'fecha_nacimiento.required' => 'Ingrese la fecha de nacimiento.',
            'fecha_nacimiento.date_format' => 'Ingrese una fecha válida.',
            'fecha_nacimiento.before_or_equal' => 'La fecha de nacimiento no puede ser futura.',
            'fecha_nacimiento.after' => 'Revise el año de nacimiento.',
            'id_sexo.required' => 'Elija el sexo.',
            'id_sexo.in' => 'Elija una opción de la lista.',
            'telefono.required' => 'Ingrese un número de celular.',
            'telefono.regex' => 'Ingrese un celular de 9 dígitos. Si es de otro país, incluya el código.',
            'email.email' => 'Revise el correo: debe ser como nombre@correo.com.',
            'email.max' => 'El correo no debe superar los 100 caracteres.',
            'fecha_cita.required' => 'Elija el día en que desea atenderse.',
            'fecha_cita.date_format' => 'Ingrese una fecha válida.',
            'fecha_cita.after_or_equal' => 'Elija una fecha desde hoy en adelante.',
            'fecha_cita.before_or_equal' => 'Elija una fecha dentro de los próximos '.config('site.booking_max_days').' días.',
            'motivo.max' => 'El motivo no debe superar los 500 caracteres.',
            'consentimiento.accepted' => 'Necesitamos su autorización para registrar sus datos.',
            'referencia_web.prohibited' => 'No se pudo enviar la solicitud. Recargue la página e intente de nuevo.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $text = fn (string $key): ?string => is_string($this->input($key))
            ? (Str::squish(strip_tags($this->input($key))) ?: null)
            : null;

        $phone = preg_replace('/[\s().-]/', '', (string) $text('telefono'));

        $this->merge([
            'dni' => mb_strtoupper((string) $text('dni')),
            'nombres' => $text('nombres'),
            'telefono' => preg_replace('/^\+?51(?=9\d{8}$)|^\+/', '', $phone),
            'email' => $text('email'),
            'motivo' => $text('motivo'),
        ]);
    }
}
