<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class RadiografiaResource extends JsonResource
{
    /**
     * AI output (findings, heatmap) is only exposed to users with radiografia_analizar.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $canSeeAiOutput = (bool) $request->user()?->can('radiografia_analizar');

        return [
            'id' => $this->id,
            'id_examen' => $this->id_examen,
            'id_imagen' => $this->id_imagen,
            'id_historia' => $this->id_historia,
            'tipo_estudio' => $this->tipo_estudio,
            'fecha_estudio' => $this->fecha_estudio?->format('Y-m-d'),
            'mime_type' => $this->mime_type,
            'tamanio_bytes' => $this->tamanio_bytes,
            'estado_ia' => $this->estado_ia,
            'intentos_ia' => $this->intentos_ia,
            'error_ia' => $this->error_ia,
            'created_at' => $this->created_at?->toISOString(),
            'imagen_url' => route('radiology.radiographs.image', $this->id),
            'heatmap_url' => $this->when(
                $canSeeAiOutput && $this->ruta_heatmap !== null,
                fn (): string => route('radiology.radiographs.heatmap', $this->id)
            ),
            'analisis' => $this->when(
                $canSeeAiOutput && $this->relationLoaded('analisis'),
                fn (): ?RadiografiaAnalisisResource => $this->analisis ? RadiografiaAnalisisResource::make($this->analisis) : null
            ),
        ];
    }
}
