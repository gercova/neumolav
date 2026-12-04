<?php

namespace App\Services\Radiology;

use App\Contracts\RadiologyAiClientInterface;
use App\Exceptions\Radiology\RadiographNotEligibleException;
use App\Exceptions\Radiology\RadiologyServiceException;
use GuzzleHttp\ClientInterface;
use GuzzleHttp\Exception\ClientException;
use GuzzleHttp\Exception\GuzzleException;
use Psr\Http\Message\ResponseInterface;

class GuzzleRadiologyAiClient implements RadiologyAiClientInterface
{
    /** HTTP statuses returned by the service when the image itself is not analyzable. */
    private const NOT_ELIGIBLE_STATUSES = [413, 415, 422];

    public function __construct(
        private readonly ClientInterface $http,
        private readonly string $serviceSecret,
    ) {}

    public function analyze(string $contents, string $fileName, string $mimeType): array
    {
        try {
            $response = $this->http->request('POST', '/analyze', [
                'headers' => [
                    'X-Service-Secret' => $this->serviceSecret,
                    'Accept' => 'application/json',
                ],
                'multipart' => [
                    [
                        'name' => 'file',
                        'contents' => $contents,
                        'filename' => $fileName,
                        'headers' => ['Content-Type' => $mimeType],
                    ],
                ],
            ]);
        } catch (ClientException $e) {
            $status = $e->getResponse()->getStatusCode();

            if (in_array($status, self::NOT_ELIGIBLE_STATUSES, true)) {
                throw new RadiographNotEligibleException($this->rejectionReason($e->getResponse()), $status, $e);
            }

            throw new RadiologyServiceException("El servicio de IA rechazó la solicitud (HTTP {$status}).", $status, $e);
        } catch (GuzzleException $e) {
            throw new RadiologyServiceException('No se pudo contactar el servicio de IA ('.class_basename($e).').', 0, $e);
        }

        return $this->normalize(json_decode((string) $response->getBody(), true));
    }

    /**
     * @return array{
     *     hallazgos: array<int, array{etiqueta: string, probabilidad: float, umbral: float, marcado: bool}>,
     *     calidad: array<string, mixed>,
     *     version_modelo: string,
     *     tiempo_ms: int,
     *     id_solicitud: string|null,
     *     heatmap_png_base64: string|null,
     *     aviso: string|null
     * }
     */
    private function normalize(mixed $body): array
    {
        if (! is_array($body) || ! isset($body['findings'], $body['model_version']) || ! is_array($body['findings'])) {
            throw new RadiologyServiceException('Respuesta del servicio de IA con formato inválido.');
        }

        $hallazgos = [];
        foreach ($body['findings'] as $finding) {
            if (! is_array($finding) || ! isset($finding['label'], $finding['prob'])) {
                throw new RadiologyServiceException('Respuesta del servicio de IA con un hallazgo inválido.');
            }

            $hallazgos[] = [
                'etiqueta' => (string) $finding['label'],
                'probabilidad' => (float) $finding['prob'],
                'umbral' => (float) ($finding['threshold'] ?? 0.5),
                'marcado' => (bool) ($finding['flagged'] ?? false),
            ];
        }

        return [
            'hallazgos' => $hallazgos,
            'calidad' => is_array($body['quality'] ?? null) ? $body['quality'] : [],
            'version_modelo' => (string) $body['model_version'],
            'tiempo_ms' => (int) ($body['inference_ms'] ?? 0),
            'id_solicitud' => isset($body['request_id']) ? (string) $body['request_id'] : null,
            'heatmap_png_base64' => isset($body['heatmap']) ? (string) $body['heatmap'] : null,
            'aviso' => isset($body['disclaimer']) ? (string) $body['disclaimer'] : null,
        ];
    }

    private function rejectionReason(ResponseInterface $response): string
    {
        $detail = json_decode((string) $response->getBody(), true)['detail'] ?? null;

        if (is_array($detail)) {
            $detail = trim(($detail['code'] ?? '').': '.($detail['message'] ?? ''), ': ');
        }

        $reason = is_string($detail) && $detail !== '' ? $detail : 'Imagen no apta para el análisis de IA.';

        return mb_substr($reason, 0, 255);
    }
}
