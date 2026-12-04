<?php

namespace App\Services\Radiology;

use App\Jobs\AnalyzeRadiographJob;
use App\Models\Exam;
use App\Models\Imagen;
use App\Models\Radiografia;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Links the images saved by ExamsController@store to the radiology module and
 * queues their analysis. Each image is isolated: one failure never stops the rest.
 */
class ExamRadiographRegistrar
{
    /**
     * @return int Number of analyses queued.
     */
    public function registerPendingImages(Exam $exam): int
    {
        $linkedImageIds = Radiografia::withTrashed()
            ->where('id_examen', $exam->id)
            ->whereNotNull('id_imagen')
            ->pluck('id_imagen');

        $images = Imagen::query()
            ->where('id_examen', $exam->id)
            ->whereNotIn('id', $linkedImageIds)
            ->get();

        $queued = 0;

        foreach ($images as $image) {
            try {
                $radiografia = $this->register($exam, $image);

                if ($radiografia->estado_ia === Radiografia::ESTADO_PENDIENTE) {
                    AnalyzeRadiographJob::dispatch($radiografia->id);
                    $queued++;
                }
            } catch (Throwable $e) {
                Log::warning('Radiología: no se pudo registrar o encolar la imagen del examen.', [
                    'examen_id' => $exam->id,
                    'imagen_id' => $image->id,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        return $queued;
    }

    private function register(Exam $exam, Imagen $image): Radiografia
    {
        $sourceDisk = (string) config('radiology.source_disk');
        $disk = Storage::disk($sourceDisk);

        $exists = $disk->exists($image->imagen);
        $mimeType = $exists ? (string) $disk->mimeType($image->imagen) : 'application/octet-stream';
        $size = $exists ? (int) $disk->size($image->imagen) : 0;

        $reasonNotEligible = match (true) {
            ! $exists => 'Archivo de imagen no encontrado.',
            ! in_array($mimeType, config('radiology.accepted_mimes', []), true) => 'Formato no admitido para el análisis de IA.',
            $size > (int) config('radiology.max_file_size_kb') * 1024 => 'La imagen supera el tamaño máximo para el análisis de IA.',
            default => null,
        };

        return Radiografia::create([
            'id_examen' => $exam->id,
            'id_imagen' => $image->id,
            'id_historia' => $image->id_historia ?? $exam->id_historia,
            'dni' => $image->dni,
            'ruta_archivo' => $image->imagen,
            'disco' => $sourceDisk,
            'mime_type' => mb_substr($mimeType, 0, 100),
            'tamanio_bytes' => $size,
            'tipo_estudio' => config('radiology.exam_images_study_type'),
            'fecha_estudio' => $image->fecha_examen,
            'estado_ia' => $reasonNotEligible === null ? Radiografia::ESTADO_PENDIENTE : Radiografia::ESTADO_OMITIDO,
            'error_ia' => $reasonNotEligible,
            'intentos_ia' => 0,
            'estado' => true,
        ]);
    }
}
