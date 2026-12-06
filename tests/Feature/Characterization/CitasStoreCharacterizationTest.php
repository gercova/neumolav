<?php

namespace Tests\Feature\Characterization;

use App\Models\Cita;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\Concerns\InteractsWithClinicalRecords;
use Tests\TestCase;

/**
 * Characterization of CitasController@store (POST /admin/citas/store).
 */
class CitasStoreCharacterizationTest extends TestCase
{
    use DatabaseTransactions, InteractsWithClinicalRecords;

    public function test_new_appointment_gets_next_fifo_turn_and_defaults(): void
    {
        $patient = $this->syntheticPatient();
        Cita::factory()->create(['fecha_cita' => $this->isolatedDate(), 'numero_turno' => 4]);

        $response = $this->actingAs(User::factory()->create())->postJson('/admin/citas/store', [
            'id_historia' => $patient->id,
            'fecha_cita' => $this->isolatedDate(),
        ]);

        $response->assertOk()->assertJson([
            'status' => true,
            'type' => 'success',
            'messages' => 'Cita agendada exitosamente. Turno asignado: #5.',
            'numero_turno' => 5,
        ])->assertJsonStructure(['data' => ['id', 'id_historia', 'fecha_cita']]);

        $cita = Cita::query()->where('id_historia', $patient->id)->sole();
        $this->assertSame(5, $cita->numero_turno);
        $this->assertSame(1, $cita->id_estado);
        $this->assertSame(2, $cita->id_tipo_atencion);
        $this->assertSame('Consulta general', $cita->motivo);
        $this->assertNull($cita->hora_cita);
    }

    public function test_active_appointment_on_same_day_is_reused_not_duplicated(): void
    {
        $patient = $this->syntheticPatient();
        $existing = Cita::factory()->create([
            'id_historia' => $patient->id,
            'fecha_cita' => $this->isolatedDate(),
            'numero_turno' => 3,
            'id_estado' => 1,
            'id_tipo_atencion' => 1,
            'motivo' => 'Motivo original',
            'hora_cita' => '08:00:00',
        ]);

        $response = $this->actingAs(User::factory()->create())->postJson('/admin/citas/store', [
            'id_historia' => $patient->id,
            'fecha_cita' => $this->isolatedDate(),
            'id_tipo_atencion' => 3,
        ]);

        $response->assertOk()->assertJson([
            'status' => true,
            'messages' => 'Cita existente actualizada para el día 15/01/2099. Turno: #3.',
            'numero_turno' => 3,
        ]);
        $this->assertSame(1, Cita::query()->where('id_historia', $patient->id)->count());
        $existing->refresh();
        $this->assertSame(3, $existing->id_tipo_atencion);
        $this->assertSame('Motivo original', $existing->motivo);
        $this->assertStringStartsWith('08:00', (string) $existing->hora_cita);
    }

    public function test_cancelled_appointment_on_same_day_does_not_block_a_new_one(): void
    {
        $patient = $this->syntheticPatient();
        Cita::factory()->create([
            'id_historia' => $patient->id,
            'fecha_cita' => $this->isolatedDate(),
            'numero_turno' => 1,
            'id_estado' => 3,
        ]);

        $this->actingAs(User::factory()->create())->postJson('/admin/citas/store', [
            'id_historia' => $patient->id,
            'fecha_cita' => $this->isolatedDate(),
            'motivo' => 'Control de asma',
            'hora_cita' => '09:15',
        ])->assertOk()->assertJson(['numero_turno' => 2]);

        $this->assertSame(2, Cita::query()->where('id_historia', $patient->id)->count());
        $this->assertSame('Control de asma', Cita::query()->where('id_historia', $patient->id)->where('numero_turno', 2)->value('motivo'));
    }

    public function test_validation_errors_use_custom_422_envelope(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->postJson('/admin/citas/store', ['fecha_cita' => $this->isolatedDate()])
            ->assertStatus(422)
            ->assertExactJson(['status' => false, 'type' => 'error', 'messages' => 'Debe seleccionar un paciente.']);

        $this->actingAs($user)->postJson('/admin/citas/store', ['id_historia' => 999999999, 'fecha_cita' => $this->isolatedDate()])
            ->assertStatus(422)
            ->assertJson(['messages' => 'El paciente seleccionado no existe.']);

        $this->actingAs($user)->postJson('/admin/citas/store', ['id_historia' => $this->syntheticPatient()->id])
            ->assertStatus(422)
            ->assertJson(['messages' => 'La fecha de la cita es obligatoria.']);
    }

    public function test_validation_envelope_is_returned_even_without_json_accept_header(): void
    {
        $this->actingAs(User::factory()->create())
            ->post('/admin/citas/store', [])
            ->assertStatus(422)
            ->assertJson(['status' => false, 'type' => 'error']);
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->post('/admin/citas/store', [])->assertRedirect('/login');
    }
}
