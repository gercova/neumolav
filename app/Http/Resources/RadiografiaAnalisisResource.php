<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class RadiografiaAnalisisResource extends JsonResource
{
    public const AVISO = 'Apoyo al diagnóstico: probabilidades generadas por IA. No constituye diagnóstico; la decisión clínica corresponde al especialista.';

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'id_radiografia' => $this->id_radiografia,
            'modelo' => $this->whenLoaded('modelo', fn (): array => [
                'id' => $this->modelo->id,
                'nombre' => $this->modelo->nombre,
                'version' => $this->modelo->version,
            ]),
            'hallazgos' => $this->hallazgos ?? [],
            'calidad' => $this->calidad ?? [],
            'probabilidad_maxima' => $this->confianza_global !== null ? (float) $this->confianza_global : null,
            'tiempo_inferencia_ms' => $this->tiempo_inferencia_ms,
            'estado_validacion' => $this->estado_validacion,
            'diagnostico_especialista' => $this->diagnostico_especialista,
            'validador' => $this->whenLoaded('validador', fn (): ?array => $this->validador ? [
                'id' => $this->validador->id,
                'name' => $this->validador->name,
            ] : null),
            'fecha_validacion' => $this->fecha_validacion?->toISOString(),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
            'revisiones' => RadiografiaRevisionResource::collection($this->whenLoaded('revisiones')),
            'aviso' => self::AVISO,
        ];
    }
}
