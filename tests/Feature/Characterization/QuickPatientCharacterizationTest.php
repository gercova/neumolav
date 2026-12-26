<?php

namespace Tests\Feature\Characterization;

use App\Models\Cita;
use App\Models\History;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\Concerns\InteractsWithClinicalRecords;
use Tests\TestCase;

/**
 * Characterization of CitasController@quickPatient (POST /admin/citas/quick-patient).
 * Locks the current behaviour; must stay green before and after every phase.
 */
class QuickPatientCharacterizationTest extends TestCase
{
    use DatabaseTransactions, InteractsWithClinicalRecords;

    public function test_creates_patient_with_safe_defaults_and_first_fifo_turn(): void
    {
        $response = $this->actingAs(User::factory()->create())
            ->postJson('/admin/citas/quick-patient', $this->payload(['nombres' => '  perez lopez juan  ', 'dni' => ' 99123401 ']));

        $response->assertOk()->assertJson([
            'status' => true,
            'type' => 'success',
            'messages' => 'Paciente registrado y agendado con éxito. Turno asignado: #1.',
            'numero_turno' => 1,
        ])->assertJsonStructure(['patient_id', 'cita' => ['id', 'id_historia', 'fecha_cita', 'numero_turno', 'id_estado']]);

        $patient = History::query()->findOrFail($response->json('patient_id'));
        $this->assertSame('99123401', $patient->dni);
        $this->assertSame('PEREZ LOPEZ JUAN', $patient->nombres);
        $this->assertSame(9, (int) $patient->id_gs);
        $this->assertSame(9, (int) $patient->id_gi);
        $this->assertSame('220901', $patient->ubigeo_nacimiento);
        $this->assertSame('220901', $patient->ubigeo_residencia);
        $this->assertSame('TRABAJADOR INDEPENDIENTE', $patient->ocupacion);
        $this->assertSame(2, (int) $patient->id_ocupacion);
        $this->assertSame(1, (int) $patient->id_estado);
        $this->assertSame(4, (int) $patient->id_ct);
        $this->assertSame(1, $patient->id_tipo_atencion);
        $this->assertNull($patient->email);

        $cita = Cita::query()->where('id_historia', $patient->id)->sole();
        $this->assertSame($this->isolatedDate(), $cita->fecha_cita->format('Y-m-d'));
        $this->assertSame(1, $cita->numero_turno);
        $this->assertSame(1, $cita->id_estado);
        $this->assertSame(1, $cita->id_tipo_atencion);
        $this->assertSame('Registro rápido y primera consulta', $cita->motivo);
        $this->assertNull($cita->hora_cita);
    }

    public function test_turn_number_continues_after_existing_appointments_of_the_same_day(): void
    {
        Cita::factory()->create(['fecha_cita' => $this->isolatedDate(), 'numero_turno' => 7]);

        $response = $this->actingAs(User::factory()->create())
            ->postJson('/admin/citas/quick-patient', $this->payload([
                'id_tipo_atencion' => 3,
                'motivo' => 'Tos crónica',
                'hora_cita' => '10:30',
                'email' => ' paciente@example.test ',
            ]));

        $response->assertOk()->assertJson(['numero_turno' => 8]);
        $patient = History::query()->findOrFail($response->json('patient_id'));
        $this->assertSame(3, $patient->id_tipo_atencion);
        $this->assertSame('paciente@example.test', $patient->email);
        $cita = Cita::query()->where('id_historia', $patient->id)->sole();
        $this->assertSame('Tos crónica', $cita->motivo);
        $this->assertSame(3, $cita->id_tipo_atencion);
        $this->assertStringStartsWith('10:30', (string) $cita->hora_cita);
    }

    public function test_duplicate_dni_is_rejected_with_422_and_creates_nothing(): void
    {
        $existing = $this->syntheticPatient();
        $before = History::query()->withTrashed()->count();

        $this->actingAs(User::factory()->create())
            ->postJson('/admin/citas/quick-patient', $this->payload(['dni' => $existing->dni]))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['dni' => 'El DNI ya se encuentra registrado en el sistema.']);

        $this->assertSame($before, History::query()->withTrashed()->count());
    }

    public function test_invalid_sex_and_future_birth_date_are_rejected(): void
    {
        $this->actingAs(User::factory()->create())
            ->postJson('/admin/citas/quick-patient', $this->payload([
                'id_sexo' => 'X',
                'fecha_nacimiento' => now()->addDay()->toDateString(),
            ]))
            ->assertStatus(422)
            ->assertJsonValidationErrors([
                'id_sexo',
                'fecha_nacimiento' => 'La fecha de nacimiento no puede ser futura.',
            ]);
    }

    public function test_missing_required_fields_return_spanish_messages(): void
    {
        $this->actingAs(User::factory()->create())
            ->postJson('/admin/citas/quick-patient', [])
            ->assertStatus(422)
            ->assertJsonValidationErrors([
                'dni' => 'El DNI / documento es obligatorio.',
                'nombres' => 'Los nombres del paciente son obligatorios.',
                'telefono' => 'El teléfono/celular es obligatorio.',
                'fecha_cita' => 'La fecha de la cita es obligatoria.',
            ]);
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->post('/admin/citas/quick-patient', $this->payload())->assertRedirect('/login');
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'id_td' => 1,
            'dni' => '99'.random_int(100000, 999999),
            'nombres' => 'Paciente Sintético',
            'fecha_nacimiento' => '1980-05-10',
            'id_sexo' => 'F',
            'telefono' => '987654321',
            'fecha_cita' => $this->isolatedDate(),
        ], $overrides);
    }
}
