<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class RadiografiaResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'id_examen' => $this->id_examen,
            'id_historia' => $this->id_historia,
            'dni' => $this->dni,
            'tipo_estudio' => $this->tipo_estudio,
            'fecha_estudio' => $this->fecha_estudio?->format('Y-m-d'),
            'mime_type' => $this->mime_type,
            'tamanio_bytes' => $this->tamanio_bytes,
            'estado_ia' => $this->estado_ia,
            'intentos_ia' => $this->intentos_ia,
            'error_ia' => $this->error_ia,
            'estado' => $this->estado,
            'created_at' => $this->created_at?->toISOString(),
            'stream_url' => route('radiology.stream', $this->id),
            'heatmap_url' => $this->ruta_heatmap
                ? route('radiology.heatmap', $this->id)
                : null,
            'analisis' => new RadiografiaAnalisisResource($this->whenLoaded('analisis')),
        ];
    }
}
