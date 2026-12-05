<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

class ImageResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $relativePath = ltrim((string) $this->imagen, '/');
        $exists = $relativePath !== '' && Storage::disk('public')->exists($relativePath);

        return [
            'id' => $this->id,
            'id_examen' => $this->id_examen,
            'dni' => $this->dni,
            'fecha_examen' => $this->fecha_examen,
            'imagen' => $exists ? asset('storage/'.$relativePath) : null,
            'exists' => $exists,
            'file_name' => $relativePath !== '' ? basename($relativePath) : null,
            'estado' => $this->estado,
            'created_at' => $this->created_at?->format('Y-m-d H:i:s'),
            'updated_at' => $this->updated_at?->format('Y-m-d H:i:s'),
        ];
    }
}
