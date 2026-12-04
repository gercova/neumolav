<?php

namespace Tests\Feature;

use App\Jobs\AnalyzeRadiographJob;
use App\Models\Radiografia;
use App\Models\RadiografiaRevision;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\InteractsWithRadiology;
use Tests\TestCase;

class RadiologyControllerTest extends TestCase
{
    use DatabaseTransactions, InteractsWithRadiology;

    protected function setUp(): void
    {
        parent::setUp();
        $this->enableRadiology();
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/admin/radiology/patients')->assertRedirect('/login');
    }

    public function test_routes_answer_404_when_flag_is_off(): void
    {
        config(['radiology.enabled' => false]);
        $radiografia = $this->makeRadiografia();
        $admin = $this->userWithRadiologyRole('administrador');

        $this->actingAs($admin)->getJson('/admin/radiology/patients')->assertNotFound();
        $this->actingAs($admin)->get("/admin/radiology/radiographs/{$radiografia->id}/image")->assertNotFound();
    }

    public function test_user_without_radiology_permissions_is_forbidden(): void
    {
        $radiografia = $this->makeRadiografia();
        $user = $this->userWithPermissions([]);

        $this->actingAs($user)->getJson('/admin/radiology/patients')->assertForbidden();
        $this->actingAs($user)->get("/admin/radiology/radiographs/{$radiografia->id}/image")->assertForbidden();
    }

    public function test_index_groups_by_patient_with_counters_and_server_pagination(): void
    {
        $completada = $this->makeRadiografia(['estado_ia' => Radiografia::ESTADO_COMPLETADO]);
        $this->makeAnalisis($completada);
        $this->makeRadiografia(['estado_ia' => Radiografia::ESTADO_FALLIDO]);
        $this->makeRadiografia(['estado_ia' => Radiografia::ESTADO_OMITIDO]);

        $response = $this->actingAs($this->userWithRadiologyRole('asistente'))
            ->getJson('/admin/radiology/patients?per_page=5&search='.$completada->dni);

        $response->assertOk()
            ->assertJsonStructure(['data', 'links', 'meta' => ['current_page', 'per_page', 'total', 'last_page']])
            ->assertJsonPath('meta.per_page', 5)
            ->assertJsonPath('data.0.historia_id', $completada->id_historia)
            ->assertJsonPath('data.0.total_radiografias', 3)
            ->assertJsonPath('data.0.completadas', 1)
            ->assertJsonPath('data.0.fallidas', 1)
            ->assertJsonPath('data.0.omitidas', 1)
            ->assertJsonPath('data.0.por_revisar', 1);
    }

    public function test_index_validates_query_parameters(): void
    {
        $this->actingAs($this->userWithRadiologyRole('asistente'))
            ->getJson('/admin/radiology/patients?per_page=500')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('per_page');
    }

    public function test_asistente_sees_images_but_not_ai_output(): void
    {
        $radiografia = $this->makeRadiografia(['estado_ia' => Radiografia::ESTADO_COMPLETADO, 'ruta_heatmap' => 'heatmaps/x.png']);
        Storage::disk('radiology')->put('heatmaps/x.png', $this->pngBytes());
        $analisis = $this->makeAnalisis($radiografia);
        $asistente = $this->userWithRadiologyRole('asistente');

        $show = $this->actingAs($asistente)->getJson("/admin/radiology/patients/{$radiografia->id_historia}");
        $show->assertOk()->assertJsonPath('paciente.historia_id', $radiografia->id_historia);
        $row = collect($show->json('data'))->firstWhere('id', $radiografia->id);
        $this->assertArrayNotHasKey('analisis', $row);
        $this->assertArrayNotHasKey('heatmap_url', $row);

        $this->actingAs($asistente)->get("/admin/radiology/radiographs/{$radiografia->id}/image")->assertOk();
        $this->actingAs($asistente)->get("/admin/radiology/radiographs/{$radiografia->id}/heatmap")->assertForbidden();
        $this->actingAs($asistente)->getJson("/admin/radiology/radiographs/{$radiografia->id}/analysis")->assertForbidden();
        $this->actingAs($asistente)->postJson("/admin/radiology/radiographs/{$radiografia->id}/reanalyze")->assertForbidden();
        $this->actingAs($asistente)->postJson("/admin/radiology/analyses/{$analisis->id}/reviews", ['accion' => 'aprobada'])->assertForbidden();
    }

    public function test_especialista_sees_ai_output_and_heatmap(): void
    {
        $radiografia = $this->makeRadiografia(['estado_ia' => Radiografia::ESTADO_COMPLETADO, 'ruta_heatmap' => 'heatmaps/y.png']);
        Storage::disk('radiology')->put('heatmaps/y.png', $this->pngBytes());
        $this->makeAnalisis($radiografia);
        $especialista = $this->userWithRadiologyRole('especialista');

        $show = $this->actingAs($especialista)->getJson("/admin/radiology/patients/{$radiografia->id_historia}");
        $row = collect($show->assertOk()->json('data'))->firstWhere('id', $radiografia->id);
        $this->assertSame('consolidacion', $row['analisis']['hallazgos'][0]['etiqueta']);
        $this->assertNotEmpty($row['analisis']['aviso']);
        $this->assertNotNull($row['heatmap_url']);

        $this->actingAs($especialista)->getJson("/admin/radiology/radiographs/{$radiografia->id}/analysis")
            ->assertOk()->assertJsonPath('data.estado_validacion', 'pendiente');

        $heatmap = $this->actingAs($especialista)->get("/admin/radiology/radiographs/{$radiografia->id}/heatmap");
        $heatmap->assertOk();
        $this->assertStringContainsString('no-store', (string) $heatmap->headers->get('Cache-Control'));
    }

    public function test_image_stream_is_private_and_audited(): void
    {
        $radiografia = $this->makeRadiografia();

        $response = $this->actingAs($this->userWithRadiologyRole('asistente'))
            ->get("/admin/radiology/radiographs/{$radiografia->id}/image");

        $response->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));
        $this->assertStringStartsWith("\x89PNG", $response->streamedContent());
        $this->assertDatabaseHas('audit_logs', ['action' => 'access', 'record_id' => $radiografia->id]);
    }

    public function test_missing_image_file_returns_404(): void
    {
        $radiografia = $this->makeRadiografia(['ruta_archivo' => 'img/pacientes/no-existe.png']);

        $this->actingAs($this->userWithRadiologyRole('asistente'))
            ->get("/admin/radiology/radiographs/{$radiografia->id}/image")
            ->assertNotFound();
    }

    public function test_especialista_can_approve_analysis(): void
    {
        $analisis = $this->makeAnalisis($this->makeRadiografia(['estado_ia' => Radiografia::ESTADO_COMPLETADO]));
        $especialista = $this->userWithRadiologyRole('especialista');

        $this->actingAs($especialista)
            ->postJson("/admin/radiology/analyses/{$analisis->id}/reviews", ['accion' => 'aprobada', 'comentario' => 'Concuerdo.'])
            ->assertCreated()
            ->assertJsonPath('data.estado_validacion', 'aprobado');

        $analisis->refresh();
        $this->assertSame($especialista->id, $analisis->validador_id);
        $revision = RadiografiaRevision::query()->where('id_analisis', $analisis->id)->sole();
        $this->assertSame('aprobada', $revision->accion);
        $this->assertSame('pendiente', $revision->datos_anteriores['estado_validacion']);
    }

    public function test_correction_requires_diagnosis_and_can_feed_dataset(): void
    {
        $analisis = $this->makeAnalisis($this->makeRadiografia(['estado_ia' => Radiografia::ESTADO_COMPLETADO]));
        $especialista = $this->userWithRadiologyRole('especialista');
        $url = "/admin/radiology/analyses/{$analisis->id}/reviews";

        $this->actingAs($especialista)->postJson($url, ['accion' => 'corregida'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('diagnostico_especialista');

        $this->actingAs($especialista)->postJson($url, [
            'accion' => 'corregida',
            'diagnostico_especialista' => 'Sin consolidación; cavitación apical derecha.',
            'marcar_dataset' => true,
            'etiqueta_correcta' => ['consolidacion' => 0, 'cavitacion' => 1],
        ])->assertCreated()->assertJsonPath('data.estado_validacion', 'corregido');

        $this->assertDatabaseHas('radiografia_dataset_items', [
            'id_analisis' => $analisis->id,
            'fuente' => 'validacion_especialista',
            'incluido_en_entrenamiento' => 0,
        ]);
    }

    public function test_rejection_requires_a_comment(): void
    {
        $analisis = $this->makeAnalisis($this->makeRadiografia());

        $this->actingAs($this->userWithRadiologyRole('especialista'))
            ->postJson("/admin/radiology/analyses/{$analisis->id}/reviews", ['accion' => 'rechazada'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('comentario');
    }

    public function test_reanalyze_requeues_and_keeps_previous_result_as_revision(): void
    {
        Queue::fake();
        $radiografia = $this->makeRadiografia(['estado_ia' => Radiografia::ESTADO_FALLIDO, 'error_ia' => 'timeout']);
        $analisis = $this->makeAnalisis($radiografia);

        $this->actingAs($this->userWithRadiologyRole('especialista'))
            ->postJson("/admin/radiology/radiographs/{$radiografia->id}/reanalyze")
            ->assertStatus(202)
            ->assertJsonPath('data.estado_ia', Radiografia::ESTADO_PENDIENTE);

        $this->assertNull($radiografia->refresh()->error_ia);
        $this->assertDatabaseHas('radiografia_revisiones', ['id_analisis' => $analisis->id, 'accion' => 'reenviada_ia']);
        Queue::assertPushedOn('radiology', AnalyzeRadiographJob::class, fn (AnalyzeRadiographJob $job): bool => $job->radiografiaId === $radiografia->id);
    }

    public function test_reanalyze_is_rejected_while_processing(): void
    {
        Queue::fake();
        $radiografia = $this->makeRadiografia(['estado_ia' => Radiografia::ESTADO_PROCESANDO]);

        $this->actingAs($this->userWithRadiologyRole('especialista'))
            ->postJson("/admin/radiology/radiographs/{$radiografia->id}/reanalyze")
            ->assertStatus(409);

        Queue::assertNothingPushed();
    }

    public function test_only_administrador_holds_ingesta_permission(): void
    {
        $this->assertTrue($this->userWithRadiologyRole('administrador')->can('radiografia_ingesta'));
        $this->assertFalse($this->userWithRadiologyRole('especialista')->can('radiografia_ingesta'));
        $this->assertFalse($this->userWithRadiologyRole('asistente')->can('radiografia_ingesta'));
        $this->assertFalse($this->userWithRadiologyRole('asistente')->can('radiografia_analizar'));
    }
}
