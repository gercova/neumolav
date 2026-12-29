<?php

namespace Tests\Feature\Characterization;

use App\Models\Appointment;
use App\Models\DiagnosticAppointment;
use App\Models\Drug;
use App\Models\Enterprise;
use App\Models\History;
use App\Models\MedicationAppointment;
use Database\Factories\DiagnosticFactory;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\InteractsWithClinicalRecords;
use Tests\TestCase;

/**
 * Characterization of AppointmentsController@store (POST /admin/appointments/store),
 * i.e. "controles". Route needs `controles`; the controller adds
 * `control_crear` AND `control_actualizar` for store().
 */
class AppointmentsStoreCharacterizationTest extends TestCase
{
    use DatabaseTransactions, InteractsWithClinicalRecords;

    private const PERMISSIONS = ['controles', 'control_crear', 'control_actualizar'];

    public function test_creates_control_with_diagnoses_and_prescription(): void
    {
        Storage::fake('public');
        $patient = $this->syntheticPatient();
        $diagnosticIds = DiagnosticFactory::new()->count(2)->create()->pluck('id')->all();
        $drugIds = Drug::query()->orderBy('id')->limit(2)->pluck('id')->all();

        $response = $this->actingAs($this->clinicianWith([...self::PERMISSIONS, 'whatsapp_enviar']))
            ->postJson('/admin/appointments/store', $this->payload($patient, [
                'sintomas' => '  <b>Tos seca</b> nocturna ',
                'diagnostic_id' => $diagnosticIds,
                'drug_id' => $drugIds,
                'description' => ['2 puff c/12h', '1 tab c/24h'],
            ]));

        $appointment = Appointment::query()->where('id_historia', $patient->id)->sole();
        $response->assertOk()->assertExactJson([
            'status' => true,
            'type' => 'success',
            'messages' => 'Se ha registrado un nuevo control',
            'route' => route('hcl.appointments.see', $patient->id),
            'print_a5' => route('hcl.appointments.print', [$appointment->id, 'a5']),
            'whatsapp' => [
                'url' => route('hcl.appointments.whatsapp', $appointment->id),
                'phone' => $patient->telefono,
                'configured' => ! empty(Enterprise::findOrFail(1)->whatsapp),
                'signer' => null, 'signers' => [],
            ],
            'print_a4' => route('hcl.appointments.print', [$appointment->id, 'a4']),
        ]);

        $this->assertSame($patient->dni, $appointment->dni);
        $this->assertSame('Tos seca nocturna', $appointment->sintomas);
        $this->assertSame('NO', $appointment->fresh()->diagnostico);
        $this->assertSame('NO', $appointment->fresh()->tratamiento);
        $this->assertEqualsCanonicalizing($diagnosticIds, DiagnosticAppointment::query()->where('id_control', $appointment->id)->pluck('id_diagnostico')->all());
        $medication = MedicationAppointment::query()->where('id_control', $appointment->id)->orderBy('id')->get();
        $this->assertSame($drugIds, $medication->pluck('id_droga')->map(fn ($id): int => (int) $id)->all());
        $this->assertSame(['2 puff c/12h', '1 tab c/24h'], $medication->pluck('descripcion')->all());
        $this->assertTrue($medication->every(fn (MedicationAppointment $row): bool => $row->dni === $patient->dni && (int) $row->id_historia === $patient->id));
    }

    public function test_update_keeps_row_and_appends_new_diagnoses(): void
    {
        $patient = $this->syntheticPatient();
        $appointment = Appointment::factory()->create(['id_historia' => $patient->id, 'dni' => $patient->dni, 'plan' => 'Plan inicial']);
        $first = DiagnosticFactory::new()->create();
        DiagnosticAppointment::query()->create(['id_control' => $appointment->id, 'id_historia' => $patient->id, 'dni' => $patient->dni, 'id_diagnostico' => $first->id]);
        $second = DiagnosticFactory::new()->create();

        $this->actingAs($this->clinicianWith(self::PERMISSIONS))
            ->postJson('/admin/appointments/store', $this->payload($patient, [
                'appointmentId' => $appointment->id,
                'plan' => 'Plan actualizado',
                'diagnostic_id' => [$second->id],
            ]))
            ->assertOk()
            ->assertJson(['status' => true, 'messages' => 'Actualizado exitosamente']);

        $this->assertSame(1, Appointment::query()->where('id_historia', $patient->id)->count());
        $this->assertSame('Plan actualizado', $appointment->fresh()->plan);
        $this->assertEqualsCanonicalizing([$first->id, $second->id], DiagnosticAppointment::query()->where('id_control', $appointment->id)->pluck('id_diagnostico')->all());
    }

    public function test_missing_required_fields_return_422(): void
    {
        $this->actingAs($this->clinicianWith(self::PERMISSIONS))
            ->postJson('/admin/appointments/store', [])
            ->assertStatus(422)
            ->assertJsonValidationErrors([
                'id_historia' => 'El campo Historia es requerido',
                'dni' => 'El campo DNI es requerido',
                'sintomas' => 'El campo Síntomas es requerido',
                'plan' => 'El campo Plan es requerido',
            ]);
    }

    public function test_drug_with_mismatched_description_count_rolls_back_with_controller_envelope(): void
    {
        $patient = $this->syntheticPatient();
        $drugIds = Drug::query()->orderBy('id')->limit(2)->pluck('id')->all();

        $this->actingAs($this->clinicianWith(self::PERMISSIONS))
            ->postJson('/admin/appointments/store', $this->payload($patient, ['drug_id' => $drugIds, 'description' => ['solo una']]))
            ->assertStatus(500)
            ->assertJson(['status' => false, 'type' => 'error']);

        $this->assertSame(0, Appointment::query()->where('id_historia', $patient->id)->count());
    }

    /**
     * Known defect (Fase 0, docs/CHANGELOG-fase0.md): saveMedication() is typed
     * `array $description`; a null description throws TypeError, which escapes
     * `catch (\Exception)`. The framework answers a generic 500 and the
     * transaction is left open (MySQL discards it when the connection closes).
     */
    public function test_drug_without_description_escapes_controller_catch_and_leaves_transaction_open(): void
    {
        $patient = $this->syntheticPatient();
        $levelBefore = DB::transactionLevel();

        $response = $this->actingAs($this->clinicianWith(self::PERMISSIONS))
            ->postJson('/admin/appointments/store', $this->payload($patient, ['drug_id' => [Drug::query()->value('id')]]));

        $response->assertStatus(500)->assertJsonMissingPath('status');
        $this->assertSame($levelBefore + 1, DB::transactionLevel());

        DB::rollBack();
        $this->assertSame(0, Appointment::query()->where('id_historia', $patient->id)->count());
    }

    public function test_user_without_update_permission_gets_403(): void
    {
        $this->actingAs($this->clinicianWith(['controles', 'control_crear']))
            ->postJson('/admin/appointments/store', $this->payload($this->syntheticPatient()))
            ->assertForbidden();
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->post('/admin/appointments/store', [])->assertRedirect('/login');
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
            'sintomas' => 'Disnea de esfuerzo',
            'plan' => 'Control en 1 mes',
            'recomendaciones' => 'Evitar humo de leña',
        ], $overrides);
    }
}
