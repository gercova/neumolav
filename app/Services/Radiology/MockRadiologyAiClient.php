<?php

namespace App\Services\Radiology;

use App\Contracts\RadiologyAiClientInterface;

/**
 * Development driver: returns a fixed, clearly labelled simulated result without network access.
 */
class MockRadiologyAiClient implements RadiologyAiClientInterface
{
    public const MODEL_VERSION = 'mock-1.0.0';

    /** @var array<int, string> */
    private const LABELS = ['consolidacion', 'nodulo_masa', 'cavitacion', 'derrame_pleural', 'neumotorax', 'cardiomegalia', 'normal'];

    public function analyze(string $contents, string $fileName, string $mimeType): array
    {
        return [
            'hallazgos' => array_map(fn (string $label): array => [
                'etiqueta' => $label,
                'probabilidad' => 0.0,
                'umbral' => 0.5,
                'marcado' => false,
            ], self::LABELS),
            'calidad' => ['is_chest_xray' => true, 'score' => 1.0, 'details' => []],
            'version_modelo' => self::MODEL_VERSION,
            'tiempo_ms' => 1,
            'id_solicitud' => null,
            'heatmap_png_base64' => null,
            'aviso' => 'SIMULACIÓN — resultado ficticio, no usar con fines clínicos.',
        ];
    }
}
