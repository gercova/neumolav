<?php

namespace App\Services\Radiology;

use App\Contracts\RadiologyAiClientInterface;

class MockRadiologyAiClient implements RadiologyAiClientInterface
{
    public function predict(string $filePath, string $tipoEstudio): array
    {
        return [
            'hallazgos' => [
                'consolidacion' => 0.0,
                'derrame_pleural' => 0.0,
                'cardiomegalia' => 0.0,
                'atelectasia' => 0.0,
                'tuberculosis' => 0.0,
                'masa_pulmonar' => 0.0,
            ],
            'confianza_global' => 0.0,
            'tiempo_ms' => 1,
            'modelo' => 'mock',
            'nota' => 'Resultado de simulación. No usar para diagnóstico clínico.',
        ];
    }
}
