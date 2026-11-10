<?php

namespace App\Services\Radiology;

use App\Contracts\RadiologyAiClientInterface;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\GuzzleException;

class GuzzleRadiologyAiClient implements RadiologyAiClientInterface
{
    private Client $client;

    public function __construct()
    {
        $this->client = new Client([
            'base_uri' => rtrim(config('radiology.service_url'), '/'),
            'timeout' => config('radiology.timeout', 30),
            'connect_timeout' => config('radiology.connect_timeout', 5),
            'http_errors' => true,
        ]);
    }

    public function predict(string $filePath, string $tipoEstudio): array
    {
        try {
            $response = $this->client->post('/predict', [
                'json' => [
                    'file_path' => $filePath,
                    'tipo_estudio' => $tipoEstudio,
                ],
                'headers' => [
                    'X-Service-Secret' => config('radiology.service_secret', ''),
                    'Accept' => 'application/json',
                ],
            ]);

            $body = json_decode((string) $response->getBody(), true);

            if (! is_array($body) || ! isset($body['hallazgos'])) {
                throw new \RuntimeException('Respuesta del servicio IA inválida: falta la clave hallazgos.');
            }

            return $body;
        } catch (GuzzleException $e) {
            throw new \RuntimeException('Error al comunicarse con el servicio IA: '.$e->getMessage(), 0, $e);
        }
    }
}
