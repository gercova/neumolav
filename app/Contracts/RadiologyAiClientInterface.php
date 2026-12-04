<?php

namespace App\Contracts;

use App\Exceptions\Radiology\RadiographNotEligibleException;
use App\Exceptions\Radiology\RadiologyServiceException;

interface RadiologyAiClientInterface
{
    /**
     * Send the image bytes to the internal AI service and return its normalized result.
     *
     * @return array{
     *     hallazgos: array<int, array{etiqueta: string, probabilidad: float, umbral: float, marcado: bool}>,
     *     calidad: array<string, mixed>,
     *     version_modelo: string,
     *     tiempo_ms: int,
     *     id_solicitud: string|null,
     *     heatmap_png_base64: string|null,
     *     aviso: string|null
     * }
     *
     * @throws RadiographNotEligibleException when the service rejects the image as not analyzable
     * @throws RadiologyServiceException on transient communication failures
     */
    public function analyze(string $contents, string $fileName, string $mimeType): array;
}
