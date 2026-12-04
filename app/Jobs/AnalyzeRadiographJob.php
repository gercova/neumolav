<?php

namespace App\Jobs;

use App\Contracts\RadiologyAiClientInterface;
use App\Exceptions\Radiology\RadiographNotEligibleException;
use App\Models\Radiografia;
use App\Models\RadiografiaAnalisis;
use App\Models\RadiografiaModelo;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

class AnalyzeRadiographJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries;

    public int $timeout;

    public bool $failOnTimeout = true;

    public function __construct(public readonly int $radiografiaId)
    {
        $this->afterCommit();
        $this->onConnection(config('radiology.queue_connection'));
        $this->onQueue(config('radiology.queue'));
        $this->tries = (int) config('radiology.job_tries', 3);
        $this->timeout = (int) config('radiology.job_timeout', 120);
    }

    /**
     * @return array<int, int>
     */
    public function backoff(): array
    {
        return config('radiology.job_backoff', [30, 120, 300]);
    }

    public function handle(RadiologyAiClientInterface $client): void
    {
        if (! config('radiology.enabled') || ! $this->claim()) {
            return;
        }

        $radiografia = Radiografia::findOrFail($this->radiografiaId);
        $disk = Storage::disk($radiografia->disco);

        if (! $disk->exists($radiografia->ruta_archivo)) {
            $this->finish($radiografia, Radiografia::ESTADO_FALLIDO, 'Archivo de imagen no encontrado.');

            return;
        }

        $contents = (string) $disk->get($radiografia->ruta_archivo);

        try {
            $result = $client->analyze($contents, 'radiografia-'.$radiografia->id, $radiografia->mime_type);
        } catch (RadiographNotEligibleException $e) {
            $this->finish($radiografia, Radiografia::ESTADO_OMITIDO, $e->getMessage());

            return;
        } catch (Throwable $e) {
            $this->finish($radiografia, Radiografia::ESTADO_PENDIENTE, $e->getMessage());

            throw $e;
        }

        $this->persist($radiografia, $result, hash('sha256', $contents));
    }

    public function failed(?Throwable $exception): void
    {
        Radiografia::query()
            ->whereKey($this->radiografiaId)
            ->whereIn('estado_ia', [Radiografia::ESTADO_PENDIENTE, Radiografia::ESTADO_PROCESANDO])
            ->update([
                'estado_ia' => Radiografia::ESTADO_FALLIDO,
                'error_ia' => mb_substr($exception?->getMessage() ?? 'El análisis de IA falló.', 0, 500),
            ]);

        Log::error('AnalyzeRadiographJob agotó sus reintentos.', [
            'radiografia_id' => $this->radiografiaId,
            'error' => $exception?->getMessage(),
        ]);
    }

    /**
     * Atomically moves the radiograph to "procesando". Returns false when another
     * worker already owns it or it is in a final state (idempotency guard).
     */
    private function claim(): bool
    {
        $claimable = [Radiografia::ESTADO_PENDIENTE, Radiografia::ESTADO_FALLIDO];

        if ($this->attempts() > 1) {
            $claimable[] = Radiografia::ESTADO_PROCESANDO;
        }

        return Radiografia::query()
            ->whereKey($this->radiografiaId)
            ->whereIn('estado_ia', $claimable)
            ->update([
                'estado_ia' => Radiografia::ESTADO_PROCESANDO,
                'intentos_ia' => DB::raw('LEAST(intentos_ia + 1, 255)'),
                'updated_at' => now(),
            ]) === 1;
    }

    private function finish(Radiografia $radiografia, string $estado, ?string $error): void
    {
        $radiografia->update([
            'estado_ia' => $estado,
            'error_ia' => $error === null ? null : mb_substr($error, 0, 500),
        ]);
    }

    /**
     * @param  array{
     *     hallazgos: array<int, array{etiqueta: string, probabilidad: float, umbral: float, marcado: bool}>,
     *     calidad: array<string, mixed>,
     *     version_modelo: string,
     *     tiempo_ms: int,
     *     id_solicitud: string|null,
     *     heatmap_png_base64: string|null,
     *     aviso: string|null
     * }  $result
     */
    private function persist(Radiografia $radiografia, array $result, string $hash): void
    {
        $heatmapPath = $this->storeHeatmap($radiografia, $result['heatmap_png_base64']);
        $previousHeatmap = $radiografia->ruta_heatmap;
        $probabilities = array_column($result['hallazgos'], 'probabilidad');

        DB::transaction(function () use ($radiografia, $result, $hash, $heatmapPath, $probabilities): void {
            $modelo = RadiografiaModelo::firstOrCreate(
                ['nombre' => mb_substr('IA '.$result['version_modelo'], 0, 100)],
                [
                    'version' => mb_substr($result['version_modelo'], 0, 20),
                    'tipo_estudio' => $radiografia->tipo_estudio,
                    'descripcion' => 'Registrado automáticamente a partir de la respuesta del servicio de IA.',
                    'activo' => true,
                ]
            );

            $analisis = RadiografiaAnalisis::withTrashed()->firstOrNew(['id_radiografia' => $radiografia->id]);
            $analisis->fill([
                'id_modelo' => $modelo->id,
                'resultado_raw' => array_diff_key($result, ['heatmap_png_base64' => true]),
                'hallazgos' => $result['hallazgos'],
                'calidad' => $result['calidad'],
                'confianza_global' => $probabilities === [] ? null : round(max($probabilities), 4),
                'tiempo_inferencia_ms' => $result['tiempo_ms'],
                'id_solicitud_ia' => $result['id_solicitud'],
                'estado_validacion' => 'pendiente',
                'validador_id' => null,
                'fecha_validacion' => null,
            ]);
            $analisis->deleted_at = null;
            $analisis->save();

            $radiografia->update([
                'estado_ia' => Radiografia::ESTADO_COMPLETADO,
                'error_ia' => null,
                'hash_sha256' => $hash,
                'ruta_heatmap' => $heatmapPath,
            ]);
        });

        if ($previousHeatmap !== null && $previousHeatmap !== $heatmapPath) {
            Storage::disk(config('radiology.disk'))->delete($previousHeatmap);
        }
    }

    private function storeHeatmap(Radiografia $radiografia, ?string $base64): ?string
    {
        if ($base64 === null || $base64 === '') {
            return null;
        }

        $png = base64_decode($base64, true);

        if ($png === false || ! str_starts_with($png, "\x89PNG\r\n\x1a\n")) {
            Log::warning('Radiología: heatmap descartado por no ser un PNG válido.', ['radiografia_id' => $radiografia->id]);

            return null;
        }

        $path = sprintf('heatmaps/%d/%s.png', $radiografia->id_historia, Str::uuid());

        return Storage::disk(config('radiology.disk'))->put($path, $png) ? $path : null;
    }
}
