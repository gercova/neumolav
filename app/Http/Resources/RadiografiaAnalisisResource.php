<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class RadiografiaAnalisisResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'id_radiografia' => $this->id_radiografia,
            'modelo' => $this->whenLoaded('modelo', fn () => [
                'id' => $this->modelo->id,
                'nombre' => $this->modelo->nombre,
                'version' => $this->modelo->version,
            ]),
            'hallazgos' => $this->hallazgos ?? [],
            'confianza_global' => $this->confianza_global,
            'tiempo_inferencia_ms' => $this->tiempo_inferencia_ms,
            'estado_validacion' => $this->estado_validacion,
            'diagnostico_especialista' => $this->diagnostico_especialista,
            'validador' => $this->whenLoaded('validador', fn () => [
                'id' => $this->validador->id,
                'name' => $this->validador->name,
            ]),
            'fecha_validacion' => $this->fecha_validacion?->toISOString(),
            'created_at' => $this->created_at?->toISOString(),
            'revisiones' => RadiografiaRevisionResource::collection($this->whenLoaded('revisiones')),
        ];
    }
}
