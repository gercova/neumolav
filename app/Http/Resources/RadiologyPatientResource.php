<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A patient (historia) row of the radiology listing, with pre-computed counters.
 */
class RadiologyPatientResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'historia_id' => $this->id,
            'dni' => $this->dni,
            'nombres' => $this->nombres,
            'total_radiografias' => (int) $this->radiografias_count,
            'pendientes' => (int) $this->pendientes_count,
            'completadas' => (int) $this->completadas_count,
            'fallidas' => (int) $this->fallidas_count,
            'omitidas' => (int) $this->omitidas_count,
            'por_revisar' => (int) $this->por_revisar_count,
            'ultima_fecha' => $this->radiografias_max_created_at,
            'detalle_url' => route('radiology.patients.show', $this->id),
        ];
    }
}
