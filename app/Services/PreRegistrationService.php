<?php

namespace App\Services;

use App\Models\Enterprise;
use App\Models\History;
use App\Models\Reservation;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Solicitudes de cita de la web: guarda la solicitud y, si el documento es nuevo,
 * abre una historia clínica marcada como pre-registro.
 */
class PreRegistrationService
{
    /**
     * Una historia existente nunca se modifica desde la web: cualquiera podría escribir el DNI de otra persona.
     *
     * @param  array<string, mixed>  $data
     */
    public function register(array $data): Reservation
    {
        try {
            return $this->save($data);
        } catch (UniqueConstraintViolationException) {
            // Doble envío simultáneo: la otra petición ya creó la historia
            return $this->save($data);
        }
    }

    /**
     * Enlace que abre el chat con el consultorio y la solicitud ya escrita.
     *
     * @param  array<string, mixed>  $data
     */
    public function whatsAppUrl(array $data): ?string
    {
        $enterprise = Enterprise::find(1);
        $number = self::contactNumber($enterprise);

        if (! $number) {
            return null;
        }

        $document = [1 => 'DNI', 3 => 'Carné de extranjería', 4 => 'Pasaporte'][(int) $data['id_td']];
        $lines = [
            "Hola, {$enterprise->nombre_comercial}. Quisiera reservar una cita.",
            '',
            '*Pre-registro web*',
            "Paciente: {$data['nombres']}",
            "{$document}: {$data['dni']}",
            'Fecha de nacimiento: '.Carbon::parse($data['fecha_nacimiento'])->format('d/m/Y'),
            'Sexo: '.($data['id_sexo'] === 'M' ? 'Masculino' : 'Femenino'),
            "Celular: {$data['telefono']}",
        ];

        if (! empty($data['email'])) {
            $lines[] = "Correo: {$data['email']}";
        }

        $lines[] = 'Fecha preferida: '.Carbon::parse($data['fecha_cita'])->format('d/m/Y');

        if (! empty($data['motivo'])) {
            $lines[] = "Motivo: {$data['motivo']}";
        }

        return "https://wa.me/{$number}?text=".rawurlencode(implode("\n", $lines));
    }

    /**
     * WhatsApp del módulo Empresa o, si está vacío, el teléfono de contacto.
     */
    public static function contactNumber(?Enterprise $enterprise): ?string
    {
        return ApachiyService::normalizePhone((string) $enterprise?->whatsapp)
            ?? ApachiyService::normalizePhone((string) $enterprise?->telefono);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function save(array $data): Reservation
    {
        return DB::transaction(function () use ($data): Reservation {
            $history = History::findByDocument($data['dni']) ?? History::create([
                ...History::QUICK_REGISTRATION_DEFAULTS,
                'id_td' => $data['id_td'],
                'dni' => $data['dni'],
                'nombres' => mb_strtoupper($data['nombres']),
                'fecha_nacimiento' => $data['fecha_nacimiento'],
                'id_sexo' => $data['id_sexo'],
                'telefono' => $data['telefono'],
                'email' => $data['email'] ?? null,
                'motivoconsulta' => $data['motivo'] ?? null,
                'id_tipo_atencion' => 1,
                'estado' => true,
                'pre_registro' => true,
            ]);

            return Reservation::create([
                'id_historia' => $history->id,
                'name' => $data['nombres'],
                'email' => $data['email'] ?? null,
                'phone' => $data['telefono'],
                'date' => $data['fecha_cita'],
                'message' => $data['motivo'] ?? '',
            ]);
        });
    }
}
