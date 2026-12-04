<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class RadiografiaRevisionResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'accion' => $this->accion,
            'comentario' => $this->comentario,
            'usuario' => $this->whenLoaded('usuario', fn (): ?array => $this->usuario ? [
                'id' => $this->usuario->id,
                'name' => $this->usuario->name,
            ] : null),
            'diagnostico' => $this->whenLoaded('diagnostico', fn (): ?array => $this->diagnostico ? [
                'id' => $this->diagnostico->id,
                'descripcion' => $this->diagnostico->descripcion,
            ] : null),
            'created_at' => $this->created_at?->toISOString(),
        ];
    }
}
