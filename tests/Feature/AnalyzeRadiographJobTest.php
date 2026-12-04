<?php

namespace Tests\Feature;

use App\Exceptions\Radiology\RadiographNotEligibleException;
use App\Exceptions\Radiology\RadiologyServiceException;
use App\Jobs\AnalyzeRadiographJob;
use App\Models\Radiografia;
use App\Services\Radiology\MockRadiologyAiClient;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\InteractsWithRadiology;
use Tests\TestCase;

class AnalyzeRadiographJobTest extends TestCase
{
    use DatabaseTransactions, InteractsWithRadiology;

    protected function setUp(): void
    {
        parent::setUp();
        $this->enableRadiology();
    }

    public function test_job_is_configured_for_safe_async_execution(): void
    {
        $job = new AnalyzeRadiographJob(1);

        $this->assertTrue($job->afterCommit);
        $this->assertSame(3, $job->tries);
        $this->assertSame(config('radiology.job_timeout'), $job->timeout);
        $this->assertSame([30, 120, 300], $job->backoff());
        $this->assertSame('radiology', $job->queue);
        $this->assertSame('radiology', $job->connection);
    }

    public function test_successful_analysis_stores_findings_model_and_heatmap(): void
    {
        $radiografia = $this->makeRadiografia();
        $heatmap = base64_encode($this->pngBytes());
        $client = $this->fakeAiClient(fn (): array => array_merge((new MockRadiologyAiClient)->analyze('', '', ''), [
            'version_modelo' => 'chexnet-1.2.0',
            'heatmap_png_base64' => $heatmap,
            'hallazgos' => [['etiqueta' => 'consolidacion', 'probabilidad' => 0.73, 'umbral' => 0.5, 'marcado' => true]],
        ]));

        $this->runJob($radiografia);

        $radiografia->refresh();
        $this->assertSame(1, $client->calls);
        $this->assertSame(Radiografia::ESTADO_COMPLETADO, $radiografia->estado_ia);
        $this->assertSame(1, $radiografia->intentos_ia);
        $this->assertNotNull($radiografia->hash_sha256);
        Storage::disk('radiology')->assertExists($radiografia->ruta_heatmap);

        $analisis = $radiografia->analisis()->with('modelo')->sole();
        $this->assertSame('IA chexnet-1.2.0', $analisis->modelo->nombre);
        $this->assertSame('consolidacion', $analisis->hallazgos[0]['etiqueta']);
        $this->assertSame('0.7300', $analisis->confianza_global);
        $this->assertSame('pendiente', $analisis->estado_validacion);
        $this->assertArrayNotHasKey('heatmap_png_base64', $analisis->resultado_raw);
    }

    public function test_invalid_heatmap_is_discarded_without_failing_the_analysis(): void
    {
        $radiografia = $this->makeRadiografia();
        $this->fakeAiClient(fn (): array => array_merge((new MockRadiologyAiClient)->analyze('', '', ''), [
            'heatmap_png_base64' => base64_encode('not-a-png'),
        ]));

        $this->runJob($radiografia);

        $radiografia->refresh();
        $this->assertSame(Radiografia::ESTADO_COMPLETADO, $radiografia->estado_ia);
        $this->assertNull($radiografia->ruta_heatmap);
    }

    public function test_image_rejected_by_service_is_marked_omitted_without_retry(): void
    {
        $radiografia = $this->makeRadiografia();
        $this->fakeAiClient(fn (): array => throw new RadiographNotEligibleException('NOT_CHEST_XRAY: no es tórax'));

        $this->runJob($radiografia);

        $radiografia->refresh();
        $this->assertSame(Radiografia::ESTADO_OMITIDO, $radiografia->estado_ia);
        $this->assertSame('NOT_CHEST_XRAY: no es tórax', $radiografia->error_ia);
        $this->assertNull($radiografia->analisis);
    }

    public function test_transient_failure_rethrows_for_retry_and_failed_marks_it_failed(): void
    {
        $radiografia = $this->makeRadiografia();
        $this->fakeAiClient(fn (): array => throw new RadiologyServiceException('Servicio caído'));
        $job = new AnalyzeRadiographJob($radiografia->id);

        try {
            $this->app->call([$job, 'handle']);
            $this->fail('Se esperaba RadiologyServiceException.');
        } catch (RadiologyServiceException) {
            $this->assertSame(Radiografia::ESTADO_PENDIENTE, $radiografia->refresh()->estado_ia);
        }

        $job->failed(new RadiologyServiceException('Servicio caído'));

        $this->assertSame(Radiografia::ESTADO_FALLIDO, $radiografia->refresh()->estado_ia);
        $this->assertSame('Servicio caído', $radiografia->error_ia);
    }

    public function test_job_is_idempotent_for_final_states(): void
    {
        $client = $this->fakeAiClient(fn (): array => (new MockRadiologyAiClient)->analyze('', '', ''));

        foreach ([Radiografia::ESTADO_COMPLETADO, Radiografia::ESTADO_OMITIDO, Radiografia::ESTADO_PROCESANDO] as $estado) {
            $radiografia = $this->makeRadiografia(['estado_ia' => $estado]);
            $this->runJob($radiografia);
            $this->assertSame($estado, $radiografia->refresh()->estado_ia);
        }

        $this->assertSame(0, $client->calls);
    }

    public function test_running_twice_creates_a_single_analysis(): void
    {
        $radiografia = $this->makeRadiografia();
        $this->fakeAiClient(fn (): array => (new MockRadiologyAiClient)->analyze('', '', ''));

        $this->runJob($radiografia);
        $radiografia->update(['estado_ia' => Radiografia::ESTADO_PENDIENTE]);
        $this->runJob($radiografia);

        $this->assertSame(1, $radiografia->analisis()->count());
        $this->assertSame(2, $radiografia->refresh()->intentos_ia);
    }

    public function test_missing_file_marks_failed_without_calling_service(): void
    {
        $radiografia = $this->makeRadiografia(['ruta_archivo' => 'img/pacientes/no-existe.png']);
        $client = $this->fakeAiClient(fn (): array => (new MockRadiologyAiClient)->analyze('', '', ''));

        $this->runJob($radiografia);

        $this->assertSame(Radiografia::ESTADO_FALLIDO, $radiografia->refresh()->estado_ia);
        $this->assertSame(0, $client->calls);
    }

    public function test_job_does_nothing_when_flag_is_off(): void
    {
        $radiografia = $this->makeRadiografia();
        $client = $this->fakeAiClient(fn (): array => (new MockRadiologyAiClient)->analyze('', '', ''));
        config(['radiology.enabled' => false]);

        $this->runJob($radiografia);

        $this->assertSame(Radiografia::ESTADO_PENDIENTE, $radiografia->refresh()->estado_ia);
        $this->assertSame(0, $client->calls);
    }

    private function runJob(Radiografia $radiografia): void
    {
        $this->app->call([new AnalyzeRadiographJob($radiografia->id), 'handle']);
    }
}
