<?php

namespace App\Contracts;

interface RadiologyAiClientInterface
{
    /**
     * Send image for inference.
     *
     * @param  string  $filePath  Absolute path on local disk (not sent externally)
     * @param  string  $tipoEstudio  Study type: 'rx_torax'|'tc'|'ecografia'|'otro'
     * @return array{
     *     hallazgos: array<string, float>,
     *     confianza_global: float,
     *     tiempo_ms: int,
     *     modelo: string,
     *     nota?: string
     * }
     *
     * @throws \RuntimeException on communication failure or non-2xx response
     */
    public function predict(string $filePath, string $tipoEstudio): array;
}
