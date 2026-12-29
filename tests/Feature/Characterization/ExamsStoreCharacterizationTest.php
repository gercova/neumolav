<?php

namespace Tests\Feature\Characterization;

use App\Models\DiagnosticExam;
use App\Models\Drug;
use App\Models\Enterprise;
use App\Models\Exam;
use App\Models\History;
use App\Models\Imagen;
use App\Models\MedicationExam;
use Database\Factories\DiagnosticFactory;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\InteractsWithClinicalRecords;
use Tests\TestCase;

/**
 * Characterization of ExamsController@store (POST /admin/exams/store) with
 * the radiology flag off (production default).
 */
class ExamsStoreCharacterizationTest extends TestCase
{
    use DatabaseTransactions, InteractsWithClinicalRecords;

    private const PERMISSIONS = ['examenes', 'examen_crear'];

    protected function setUp(): void
    {
        parent::setUp();
        config(['radiology.enabled' => false]);
        Storage::fake('public');
        Queue::fake();
    }

    public function test_creates_exam_with_diagnoses_prescription_and_images(): void
    {
        Storage::fake('public');
        $patient = $this->syntheticPatient();
        $diagnosticIds = DiagnosticFactory::new()->count(2)->create()->pluck('id')->all();
        $drugIds = Drug::query()->orderBy('id')->limit(2)->pluck('id')->all();

        $response = $this->actingAs($this->clinicianWith([...self::PERMISSIONS, 'whatsapp_enviar']))
            ->post('/admin/exams/store', $this->payload($patient, [
                'typ' => '<i>Sibilancias</i> difusas',
                'diagnostic_id' => $diagnosticIds,
                'drug_id' => $drugIds,
                'description' => ['2 puff c/12h', '1 tab c/24h'],
                'img' => [UploadedFile::fake()->image('rx.png', 64, 64), UploadedFile::fake()->image('tac.jpg', 64, 64)],
                'dateImg' => ['2026-11-01', '2026-11-02'],
            ]));

        $exam = Exam::query()->where('id_historia', $patient->id)->sole();
        $response->assertOk()->assertExactJson([
            'status' => true,
            'type' => 'success',
            'message' => 'Se ha añadido un nuevo examen',
            'route' => route('hcl.exams.see', $patient->id),
            'print_a4' => route('hcl.exams.print', [$exam->id, 'a4']),
            'print_a5' => route('hcl.exams.print', [$exam->id, 'a5']),
            'whatsapp' => [
                'url' => route('hcl.exams.whatsapp', $exam->id),
                'phone' => $patient->telefono,
                'configured' => ! empty(Enterprise::findOrFail(1)->whatsapp),
                'signer' => null, 'signers' => [],
            ],
        ]);

        $this->assertSame('120/80', $exam->ta);
        $this->assertSame('96', $exam->so2);
        $this->assertSame(24.22, round((float) $exam->imc, 2));
        $this->assertSame('Sibilancias difusas', $exam->typ);
        $this->assertSame('', $exam->hemograma);
        $this->assertEqualsCanonicalizing($diagnosticIds, DiagnosticExam::query()->where('id_examen', $exam->id)->pluck('id_diagnostico')->all());
        $this->assertSame(['2 puff c/12h', '1 tab c/24h'], MedicationExam::query()->where('id_examen', $exam->id)->orderBy('id')->pluck('descripcion')->all());

        $images = Imagen::query()->where('id_examen', $exam->id)->orderBy('id')->get();
        $this->assertCount(2, $images);
        $this->assertSame(['2026-11-01', '2026-11-02'], $images->map(fn (Imagen $image): string => substr((string) $image->fecha_examen, 0, 10))->all());
        foreach ($images as $image) {
            $this->assertMatchesRegularExpression('#^img/pacientes/'.$patient->dni.'/\d{4}\.(png|jpg)$#', $image->imagen);
            Storage::disk('public')->assertExists($image->imagen);
        }
        Queue::assertNothingPushed();
    }

    public function test_update_with_changes_reports_updated_and_keeps_single_row(): void
    {
        $patient = $this->syntheticPatient();
        $exam = Exam::factory()->create(['id_historia' => $patient->id, 'dni' => $patient->dni, 'so2' => '90']);

        $this->actingAs($this->clinicianWith(self::PERMISSIONS))
            ->post('/admin/exams/store', $this->payload($patient, ['examId' => $exam->id, 'so2' => '93']))
            ->assertOk()
            ->assertJson(['status' => true, 'message' => 'Actualizado exitosamente']);

        $this->assertSame(1, Exam::query()->where('id_historia', $patient->id)->count());
        $this->assertSame('93', $exam->fresh()->so2);
    }

    /**
     * Current quirk: the message depends on wasChanged(), so re-saving an exam
     * without changes answers "Se ha añadido un nuevo examen".
     */
    public function test_update_without_changes_reports_new_exam_message(): void
    {
        $patient = $this->syntheticPatient();
        $this->actingAs($this->clinicianWith(self::PERMISSIONS))->post('/admin/exams/store', $this->payload($patient))->assertOk();
        $exam = Exam::query()->where('id_historia', $patient->id)->sole();

        $this->post('/admin/exams/store', $this->payload($patient, ['examId' => $exam->id]))
            ->assertOk()
            ->assertJson(['message' => 'Se ha añadido un nuevo examen']);

        $this->assertSame(1, Exam::query()->where('id_historia', $patient->id)->count());
    }

    /**
     * Known defect (docs/CHANGELOG-fase0.md): `imc` is FLOAT and the request
     * merges '' when it is absent; MySQL strict mode rejects it. The UI always
     * sends imc because peso/talla are required, so only API callers hit this.
     */
    public function test_missing_imc_fails_with_500_and_saves_nothing(): void
    {
        $patient = $this->syntheticPatient();
        $payload = $this->payload($patient);
        unset($payload['imc']);

        $this->actingAs($this->clinicianWith(self::PERMISSIONS))
            ->post('/admin/exams/store', $payload)
            ->assertStatus(500)
            ->assertJson(['status' => false, 'type' => 'error']);

        $this->assertSame(0, Exam::query()->where('id_historia', $patient->id)->count());
    }

    public function test_invalid_weight_and_missing_height_return_422(): void
    {
        $patient = $this->syntheticPatient();

        $this->actingAs($this->clinicianWith(self::PERMISSIONS))
            ->postJson('/admin/exams/store', $this->payload($patient, ['peso' => '70kg', 'talla' => '']))
            ->assertStatus(422)
            ->assertJsonValidationErrors([
                'peso' => 'El campo PESO solo puede contener números y decimales',
                'talla' => 'El campo TALLA es requerido',
            ]);
    }

    public function test_user_without_create_permission_gets_403(): void
    {
        $this->actingAs($this->clinicianWith(['examenes']))
            ->postJson('/admin/exams/store', $this->payload($this->syntheticPatient()))
            ->assertForbidden();
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->post('/admin/exams/store', [])->assertRedirect('/login');
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(History $patient, array $overrides = []): array
    {
        return array_merge([
            'id_historia' => $patient->id,
            'dni' => $patient->dni,
            'id_tipo' => 1,
            'ta' => '120/80',
            'fc' => '78',
            'rf' => '18',
            'so2' => '96',
            'peso' => '70',
            'talla' => '1.70',
            'imc' => '24.22',
            'typ' => 'MV pasa bien',
            'funcionpulmonar' => 'FEV1/FVC 0.68 post BD',
        ], $overrides);
    }
}
