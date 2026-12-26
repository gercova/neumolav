<?php

namespace App\Services;

use App\Exceptions\ApachiyException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Consulta de DNI y RUC en Apachiy (https://apachiy.mytems.cloud/documentacion).
 */
class ApachiyService
{
    /**
     * Consulta un DNI (8 dígitos) o RUC (11 dígitos).
     *
     * @return array{
     *     form: array{nombres: ?string, telefono: ?string, email: ?string, lugar_residencia: ?string, ubigeo_residencia: ?string},
     *     detail: array{tipo_documento: string, estado: ?string, condicion: ?string, telefonos: array<int, string>, tributos: array<int, string>}
     * }
     *
     * @throws ApachiyException
     */
    public function lookup(string $document): array
    {
        $type = strlen($document) === 11 ? 'ruc' : 'dni';
        $data = $this->request("consulta/{$type}/{$document}");
        $phones = $this->phones($data);

        return [
            'form' => [
                'nombres' => $this->fullName($data),
                'telefono' => $this->preferredPhone($phones),
                'email' => $this->email($data['correo'] ?? null),
                'lugar_residencia' => $this->text($data['direccion'] ?? null, 100),
                'ubigeo_residencia' => $this->ubigeo($data['ubigeo'] ?? null),
            ],
            'detail' => [
                'tipo_documento' => strtoupper($type),
                'estado' => $this->statusLabel($data['estado_contribuyente'] ?? null, 'ACTIVO'),
                'condicion' => $this->statusLabel($data['condicion_domicilio'] ?? null, 'HABIDO'),
                'telefonos' => $phones,
                'tributos' => collect($data['tributos'] ?? [])
                    ->map(fn ($tax) => is_array($tax) ? ($tax['codTributo'] ?? null) : $tax)
                    ->filter()->map(fn ($tax) => (string) $tax)->values()->all(),
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function request(string $path): array
    {
        $token = config('services.apachiy.token');

        if (empty($token)) {
            throw new ApachiyException('not_configured', 'El servicio de consulta no está configurado.', 503);
        }

        try {
            $response = Http::withToken($token)
                ->acceptJson()
                ->connectTimeout(5)
                ->timeout((int) config('services.apachiy.timeout'))
                ->get(rtrim((string) config('services.apachiy.url'), '/').'/api/v1/'.$path);
        } catch (ConnectionException) {
            Log::warning('Apachiy: sin conexión');

            throw new ApachiyException('connection', 'No se pudo conectar con el servicio de consulta. Intente de nuevo.', 503);
        }

        if ($response->successful() && is_array($response->json('data'))) {
            return $response->json('data');
        }

        throw $this->toException($response);
    }

    /**
     * 401 y 403 se responden como 503: son fallos de nuestro token, no de la sesión del usuario.
     */
    private function toException(Response $response): ApachiyException
    {
        $code = (string) ($response->json('error.code') ?? 'unknown');

        if ($code !== 'not_found') {
            Log::warning('Apachiy: solicitud rechazada', [
                'status' => $response->status(),
                'code' => $code,
                'request_id' => $response->json('request_id'),
            ]);
        }

        return match ($code) {
            'not_found' => new ApachiyException($code, 'Documento no encontrado. Ingrese los datos manualmente.', 404),
            'invalid_document', 'invalid_request' => new ApachiyException($code, 'El número de documento no es válido.', 422),
            'monthly_limit_reached' => new ApachiyException($code, 'Se agotó el cupo mensual de consultas.', 503),
            'rate_limited' => new ApachiyException($code, 'Demasiadas consultas seguidas. Espere unos segundos e intente de nuevo.', 503),
            'unauthorized', 'forbidden', 'service_inactive' => new ApachiyException($code, 'El servicio de consulta rechazó el acceso. Avise al administrador.', 503),
            default => new ApachiyException($code, 'Servicio de consulta no disponible. Ingrese los datos manualmente.', 503),
        };
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function fullName(array $data): ?string
    {
        $parts = array_filter([
            $data['nombres'] ?? null,
            $data['apellido_paterno'] ?? null,
            $data['apellido_materno'] ?? null,
        ]);

        return $this->text($parts ? implode(' ', $parts) : ($data['nombre_o_razon_social'] ?? null), 150, true);
    }

    /**
     * El DNI trae "telefono" y el RUC "telefonos".
     *
     * @param  array<string, mixed>  $data
     * @return array<int, string>
     */
    private function phones(array $data): array
    {
        return collect([$data['telefono'] ?? null, ...array_values((array) ($data['telefonos'] ?? []))])
            ->filter(fn ($phone) => is_scalar($phone))
            ->map(function ($phone): string {
                $digits = preg_replace('/\D/', '', (string) $phone);

                return strlen($digits) === 11 && str_starts_with($digits, '519') ? substr($digits, 2) : $digits;
            })
            ->filter(fn (string $phone) => strlen($phone) >= 7 && strlen($phone) <= 11)
            ->unique()->values()->all();
    }

    /**
     * @param  array<int, string>  $phones
     */
    private function preferredPhone(array $phones): ?string
    {
        return collect($phones)->first(fn (string $phone) => preg_match('/^9\d{8}$/', $phone) === 1) ?? $phones[0] ?? null;
    }

    private function email(mixed $value): ?string
    {
        $email = $this->text($value, 255);

        return $email && strlen($email) <= 100 && filter_var($email, FILTER_VALIDATE_EMAIL) ? strtolower($email) : null;
    }

    private function text(mixed $value, int $max, bool $upper = false): ?string
    {
        if (! is_scalar($value)) {
            return null;
        }

        $text = trim(mb_substr(Str::squish((string) $value), 0, $max));

        if (in_array($text, ['', '-', '--'], true)) {
            return null;
        }

        return $upper ? mb_strtoupper($text) : $text;
    }

    /**
     * La documentación no publica el catálogo de códigos; solo "00" está confirmado.
     */
    private function statusLabel(mixed $code, string $okLabel): ?string
    {
        $value = $this->text($code, 50);

        return $value === '00' ? $okLabel : $value;
    }

    /**
     * Traduce el ubigeo al formato del formulario ("código | departamento | provincia | distrito").
     *
     * ubigeo_distrito usa códigos INEI y el DNI puede venir con códigos RENIEC, que numeran
     * distinto: un código RENIEC nunca se usa directamente, se busca por nombres.
     */
    private function ubigeo(mixed $ubigeo): ?string
    {
        if (! is_array($ubigeo)) {
            return null;
        }

        $ineiCode = $ubigeo['codigo_inei'] ?? null;

        if (! $ineiCode && strtoupper((string) ($ubigeo['catalogo'] ?? '')) === 'INEI') {
            $ineiCode = $ubigeo['codigo'] ?? null;
        }

        $district = $ineiCode ? $this->districts()->where('ud.id', $ineiCode)->first() : null;

        if (! $district && ! empty($ubigeo['departamento']) && ! empty($ubigeo['provincia']) && ! empty($ubigeo['distrito'])) {
            $matches = $this->districts()
                ->where('udp.name', trim($ubigeo['departamento']))
                ->where('up.nombre_provincia', trim($ubigeo['provincia']))
                ->where('ud.nombre_distrito', trim($ubigeo['distrito']))
                ->limit(2)->get();
            $district = $matches->count() === 1 ? $matches->first() : null;
        }

        return $district?->ubigeo;
    }

    private function districts(): \Illuminate\Database\Query\Builder
    {
        return DB::table('ubigeo_distrito as ud')
            ->join('ubigeo_provincia as up', 'ud.province_id', '=', 'up.id')
            ->join('ubigeo_departamento as udp', 'ud.department_id', '=', 'udp.id')
            ->selectRaw('CONCAT(ud.id, " | ", udp.name, " | ", up.nombre_provincia, " | ", ud.nombre_distrito) as ubigeo');
    }
}
