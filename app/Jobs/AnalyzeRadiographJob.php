<?php

namespace App\Jobs;

use App\Contracts\RadiologyAiClientInterface;
use App\Models\Radiografia;
use App\Models\RadiografiaAnalisis;
use App\Models\RadiografiaModelo;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class AnalyzeRadiographJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public bool $afterCommit = true;

    public int $tries;

    public int $timeout;

    public function __construct(public readonly int $radiografiaId)
    {
        $this->onQueue(config('radiology.job_queue', 'radiology'));
        $this->tries = (int) config('radiology.job_tries', 3);
        $this->timeout = (int) config('radiology.job_timeout', 120);
    }

    /** @return array<int, int> */
    public function backoff(): array
    {
        return config('radiology.job_backoff', [60, 120, 300]);
    }

    public function handle(): void
    {
        // Feature-flag guard: skip silently if module is disabled
        if (! config('radiology.enabled')) {
            return;
        }

        $radiografia = Radiografia::find($this->radiografiaId);

        // Idempotency: record deleted or no longer exists
        if (! $radiografia) {
            return;
        }

        // Idempotency: already processed successfully
        if (! in_array($radiografia->estado_ia, ['pendiente', 'fallido'])) {
            return;
        }

        $radiografia->update([
            'estado_ia' => 'procesando',
            'intentos_ia' => $radiografia->intentos_ia + 1,
        ]);

        try {
            $filePath = Storage::disk($radiografia->disco)->path($radiografia->ruta_archivo);

            /** @var RadiologyAiClientInterface $client */
            $client = app(RadiologyAiClientInterface::class);
            $result = $client->predict($filePath, $radiografia->tipo_estudio);

            $modelo = RadiografiaModelo::query()
                ->where('activo', true)
                ->where('tipo_estudio', $radiografia->tipo_estudio)
                ->first();

            RadiografiaAnalisis::updateOrCreate(
                ['id_radiografia' => $radiografia->id],
                [
                    'id_modelo' => $modelo?->id ?? 1,
                    'resultado_raw' => $result,
                    'hallazgos' => $result['hallazgos'] ?? [],
                    'confianza_global' => $result['confianza_global'] ?? null,
                    'tiempo_inferencia_ms' => $result['tiempo_ms'] ?? null,
                    'estado_validacion' => 'pendiente',
                ]
            );

            $radiografia->update([
                'estado_ia' => 'completado',
                'error_ia' => null,
            ]);
        } catch (\Throwable $e) {
            $radiografia->update([
                'estado_ia' => 'fallido',
                'error_ia' => mb_substr($e->getMessage(), 0, 500),
            ]);

            Log::error('AnalyzeRadiographJob failed', [
                'radiografia_id' => $this->radiografiaId,
                'error' => $e->getMessage(),
            ]);

            throw $e; // triggers queue retry
        }
    }

    /**
     * Handle a job failure after all retries are exhausted.
     */
    public function failed(\Throwable $exception): void
    {
        Radiografia::query()
            ->where('id', $this->radiografiaId)
            ->where('estado_ia', 'procesando')
            ->update(['estado_ia' => 'fallido']);
    }
}
