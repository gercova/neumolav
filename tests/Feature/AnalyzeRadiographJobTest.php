<?php

namespace Tests\Feature;

use App\Contracts\RadiologyAiClientInterface;
use App\Jobs\AnalyzeRadiographJob;
use App\Models\Radiografia;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AnalyzeRadiographJobTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        DB::statement('SET FOREIGN_KEY_CHECKS=0');
    }

    protected function tearDown(): void
    {
        DB::statement('SET FOREIGN_KEY_CHECKS=1');
        parent::tearDown();
    }

    private function makeRadiografia(array $overrides = []): Radiografia
    {
        Storage::fake('radiology');
        Storage::disk('radiology')->put('pacientes/test/foto.jpg', 'fake-image-bytes');

        return Radiografia::create(array_merge([
            'id_historia' => 1,
            'dni' => '00000001',
            'ruta_archivo' => 'pacientes/test/foto.jpg',
            'disco' => 'radiology',
            'mime_type' => 'image/jpeg',
            'tamanio_bytes' => 100,
            'hash_sha256' => sha1('fake'),
            'tipo_estudio' => 'rx_torax',
            'fecha_estudio' => now()->toDateString(),
            'estado_ia' => 'pendiente',
            'intentos_ia' => 0,
            'estado' => true,
        ], $overrides));
    }

    public function test_job_is_skipped_when_flag_is_disabled(): void
    {
        Config::set('radiology.enabled', false);

        $radiografia = $this->makeRadiografia();

        (new AnalyzeRadiographJob($radiografia->id))->handle();

        $this->assertSame('pendiente', $radiografia->fresh()->estado_ia);
    }

    public function test_job_marks_failed_when_service_throws(): void
    {
        Config::set('radiology.enabled', true);

        $this->app->bind(RadiologyAiClientInterface::class, function () {
            return new class implements RadiologyAiClientInterface
            {
                public function predict(string $filePath, string $tipoEstudio): array
                {
                    throw new \RuntimeException('Servicio IA no disponible.');
                }
            };
        });

        $radiografia = $this->makeRadiografia();

        try {
            (new AnalyzeRadiographJob($radiografia->id))->handle();
            $this->fail('RuntimeException esperada no fue lanzada.');
        } catch (\RuntimeException) {
            // Expected — job re-throws after marking record as failed
        }

        $this->assertSame('fallido', $radiografia->fresh()->estado_ia);
    }

    public function test_job_completes_successfully_with_mock(): void
    {
        Config::set('radiology.enabled', true);
        Config::set('radiology.driver', 'mock');

        $this->app->bind(RadiologyAiClientInterface::class, \App\Services\Radiology\MockRadiologyAiClient::class);

        $radiografia = $this->makeRadiografia();

        (new AnalyzeRadiographJob($radiografia->id))->handle();

        $this->assertSame('completado', $radiografia->fresh()->estado_ia);
        $this->assertDatabaseHas('radiografia_analisis', ['id_radiografia' => $radiografia->id]);
    }

    public function test_job_is_idempotent_when_already_completed(): void
    {
        Config::set('radiology.enabled', true);
        $this->app->bind(RadiologyAiClientInterface::class, \App\Services\Radiology\MockRadiologyAiClient::class);

        $radiografia = $this->makeRadiografia(['estado_ia' => 'completado']);

        (new AnalyzeRadiographJob($radiografia->id))->handle();

        $this->assertDatabaseMissing('radiografia_analisis', ['id_radiografia' => $radiografia->id]);
    }
}
