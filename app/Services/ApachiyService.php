<?php

namespace App\Services;

use App\Exceptions\ApachiyException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Consulta de DNI/RUC y envío de WhatsApp con Apachiy (https://apachiy.mytems.cloud/documentacion).
 */
class ApachiyService
{
    /** El mensaje pudo haberse entregado: reenviarlo podría duplicarlo. */
    public const UNCONFIRMED = 'unconfirmed';

    private const MAX_FILE_BYTES = 8 * 1024 * 1024;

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
        $type   = strlen($document) === 11 ? 'ruc' : 'dni';
        $data   = $this->request("consulta/{$type}/{$document}");
        $phones = $this->phones($data);

        return [
            'form' => [
                'nombres'           => $this->fullName($data),
                'telefono'          => $this->preferredPhone($phones),
                'email'             => $this->email($data['correo'] ?? null),
                'lugar_residencia'  => $this->text($data['direccion'] ?? null, 100),
                'ubigeo_residencia' => $this->ubigeo($data['ubigeo'] ?? null),
            ],
            'detail' => [
                'tipo_documento'    => strtoupper($type),
                'estado'            => $this->statusLabel($data['estado_contribuyente'] ?? null, 'ACTIVO'),
                'condicion'         => $this->statusLabel($data['condicion_domicilio'] ?? null, 'HABIDO'),
                'telefonos'         => $phones,
                'tributos'          => collect($data['tributos'] ?? [])
                    ->map(fn ($tax) => is_array($tax) ? ($tax['codTributo'] ?? null) : $tax)
                    ->filter()->map(fn ($tax) => (string) $tax)->values()->all(),
            ],
        ];
    }

    /**
     * Lleva un número a código de país + dígitos. Un celular peruano (9 dígitos) recibe el 51;
     * los de otros países deben empezar con "+".
     */
    public static function normalizePhone(string $phone): ?string
    {
        $phone = trim($phone);
        $digits = preg_replace('/[\s().-]/', '', ltrim($phone, '+'));

        if (! ctype_digit($digits)) {
            return null;
        }

        return match (true) {
            preg_match('/^519\d{8}$/', $digits) === 1 => $digits,
            str_starts_with($phone, '+') => preg_match('/^(?!51)[1-9]\d{7,14}$/', $digits) === 1 ? $digits : null,
            preg_match('/^9\d{8}$/', $digits) === 1 => '51'.$digits,
            default => null,
        };
    }

    /**
     * Envía un PDF. $from es el número vinculado en Apachiy.
     *
     * @return ?string Identificador del mensaje
     *
     * @throws ApachiyException
     */
    public function sendDocument(string $from, string $to, string $content, string $filename, string $caption): ?string
    {
        if (strlen($content) > self::MAX_FILE_BYTES) {
            throw new ApachiyException('file_too_large', 'El documento supera los 8 MB que permite el envío por WhatsApp.', 422);
        }

        return $this->message('sendmedia', $from, [
            'number'    => $to,
            'mediatype' => 'document',
            'media'     => base64_encode($content),
            'filename'  => $filename,
            'caption'   => $caption,
        ]);
    }

    /**
     * @return ?string Identificador del mensaje
     *
     * @throws ApachiyException
     */
    public function sendText(string $from, string $to, string $text): ?string
    {
        return $this->message('sendtext', $from, ['number' => $to, 'text' => $text]);
    }

    /**
     * No se reintenta nunca: la API avisa que un reintento puede duplicar el mensaje.
     * Apachiy da permisos por token: el de API Consulta no puede enviar mensajes.
     *
     * @param  array<string, string>  $payload
     */
    private function message(string $endpoint, string $from, array $payload): ?string
    {
        if ($from === '') {
            throw new ApachiyException('not_configured', 'Configure el número de WhatsApp en Empresa antes de enviar.', 422);
        }

        $token = config('services.apachiy.whatsapp_token') ?: config('services.apachiy.token');

        if (empty($token)) {
            throw new ApachiyException('not_configured', 'El servicio de WhatsApp no está configurado.', 503);
        }

        try {
            $response = $this->client($token, (int) config('services.apachiy.whatsapp_timeout'))
                ->post("message/{$endpoint}/{$from}", $payload);
        } catch (ConnectionException) {
            Log::warning('Apachiy: envío de WhatsApp sin respuesta');

            throw $this->unconfirmed();
        }

        if ($response->successful() && $response->json('success') === true) {
            $id = $response->json('data.provider_id');

            return is_scalar($id) ? (string) $id : null;
        }

        $code = $this->logRejection($response);

        throw match ($code) {
            'instance_not_found' => new ApachiyException($code, 'El número configurado en Empresa no está vinculado en Apachiy.', 409),
            'instance_disconnected', 'instance_unavailable' => new ApachiyException($code, 'El WhatsApp de la empresa está desconectado. Vuelva a vincularlo en el panel de Apachiy.', 409),
            'invalid_request' => new ApachiyException($code, 'WhatsApp rechazó los datos del envío. Verifique el número.', 422),
            'monthly_limit_reached' => new ApachiyException($code, 'Se agotó el cupo mensual de mensajes.', 503),
            'rate_limited' => new ApachiyException($code, 'Demasiados envíos seguidos. Espere unos segundos e intente de nuevo.', 503),
            'unauthorized' => new ApachiyException($code, 'El token de WhatsApp no es válido o ya venció. Avise al administrador.', 503),
            'forbidden' => new ApachiyException($code, 'El token configurado no tiene permiso para enviar mensajes: use el token de API WhatsApp de Apachiy. Avise al administrador.', 503),
            'service_expired', 'service_inactive' => new ApachiyException($code, 'El plan de WhatsApp está vencido o inactivo. Revíselo en el panel de Apachiy.', 503),
            default => $response->clientError()
                ? new ApachiyException($code, 'No se pudo enviar el mensaje por WhatsApp.', 503)
                : $this->unconfirmed(),
        };
    }

    private function unconfirmed(): ApachiyException
    {
        return new ApachiyException(
            self::UNCONFIRMED,
            'No se pudo confirmar el envío. Revise el chat antes de reenviar: el mensaje pudo haberse entregado.',
            502
        );
    }

    private function client(string $token, int $timeout): PendingRequest
    {
        return Http::withToken($token)
            ->acceptJson()
            ->baseUrl(rtrim((string) config('services.apachiy.url'), '/').'/api/v1')
            ->connectTimeout(5)
            ->timeout($timeout);
    }

    private function logRejection(Response $response): string
    {
        $code = (string) ($response->json('error.code') ?? 'unknown');

        if ($code !== 'not_found') {
            Log::warning('Apachiy: solicitud rechazada', [
                'status' => $response->status(),
                'code' => $code,
                'request_id' => $response->json('request_id'),
            ]);
        }

        return $code;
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
            $response = $this->client($token, (int) config('services.apachiy.timeout'))->get($path);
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
        $code = $this->logRejection($response);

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
