<?php

namespace Tests\Feature;

use App\Models\History;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\Concerns\InteractsWithClinicalRecords;
use Tests\TestCase;

class HistoryReactivationTest extends TestCase
{
    use DatabaseTransactions, InteractsWithClinicalRecords;

    private const PERMISSIONS = ['historias', 'historia_crear', 'historia_actualizar'];

    public function test_check_reports_unregistered_document(): void
    {
        $this->actingAs($this->registrar())
            ->postJson('/admin/histories/check-dni', ['dni' => '99000000'])
            ->assertOk()
            ->assertExactJson(['exists' => false]);
    }

    public function test_check_reports_active_patient(): void
    {
        $patient = $this->syntheticPatient();

        $this->actingAs($this->registrar())
            ->postJson('/admin/histories/check-dni', ['dni' => $patient->dni])
            ->assertOk()
            ->assertExactJson([
                'exists' => true,
                'active' => true,
                'id' => $patient->id,
                'nombres' => $patient->nombres,
                'edit_url' => route('hcl.histories.edit', ['history' => $patient->id]),
            ]);
    }

    /**
     * @dataProvider inactiveStates
     */
    public function test_inactive_patient_is_detected_and_reactivated(bool $estado, bool $trashed): void
    {
        $patient = $this->inactivePatient($estado, $trashed);
        $user = $this->registrar();

        $this->actingAs($user)
            ->postJson('/admin/histories/check-dni', ['dni' => $patient->dni])
            ->assertOk()
            ->assertJson(['exists' => true, 'active' => false, 'id' => $patient->id]);
        $this->assertSame($trashed, History::withTrashed()->findOrFail($patient->id)->trashed());

        $response = $this->actingAs($user)->postJson("/admin/histories/{$patient->id}/reactivate");

        $response->assertOk()->assertJson([
            'status' => true,
            'form' => [
                'id' => $patient->id,
                'dni' => $patient->dni,
                'nombres' => $patient->nombres,
                'fecha_nacimiento' => $patient->fecha_nacimiento->format('Y-m-d'),
                'antecedentes' => $patient->antecedentes,
            ],
        ]);
        $this->assertStringStartsWith($patient->ubigeo_nacimiento.' | ', $response->json('form.ubigeo_nacimiento'));
        $this->assertStringStartsWith($patient->ubigeo_residencia.' | ', $response->json('form.ubigeo_residencia'));
        $this->assertStringStartsWith($patient->id_ocupacion.' | ', $response->json('form.id_ocupacion'));
        $this->assertDatabaseHas('historias', ['id' => $patient->id, 'deleted_at' => null, 'estado' => 1]);
        $this->assertDatabaseHas('view_active_histories', ['id' => $patient->id]);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'update', 'module' => 'History', 'record_id' => $patient->id, 'user_id' => $user->id,
        ]);
    }

    /**
     * @return array<string, array{bool, bool}>
     */
    public static function inactiveStates(): array
    {
        return [
            'soft deleted' => [true, true],
            'estado 0' => [false, false],
            'soft deleted with estado 0' => [false, true],
        ];
    }

    public function test_returned_form_can_be_saved_without_duplicating_the_patient(): void
    {
        $patient = $this->inactivePatient(true, true);
        $user = $this->registrar();
        $form = $this->actingAs($user)->postJson("/admin/histories/{$patient->id}/reactivate")->json('form');

        $this->actingAs($user)
            ->postJson('/admin/histories/store', array_merge($form, ['telefono' => '911222333']))
            ->assertOk()
            ->assertJson(['status' => true]);

        $saved = History::withTrashed()->where('dni', $patient->dni)->sole();
        $this->assertSame($patient->id, $saved->id);
        $this->assertSame('911222333', $saved->telefono);
        $this->assertSame($patient->antecedentes, $saved->antecedentes);
    }

    public function test_check_requires_a_valid_document(): void
    {
        $user = $this->registrar();

        $this->actingAs($user)->postJson('/admin/histories/check-dni', [])->assertJsonValidationErrors('dni');
        $this->actingAs($user)->postJson('/admin/histories/check-dni', ['dni' => '123'])->assertJsonValidationErrors('dni');
    }

    public function test_reactivating_an_unknown_history_returns_404(): void
    {
        $this->actingAs($this->registrar())->postJson('/admin/histories/999999999/reactivate')->assertNotFound();
    }

    public function test_reactivation_requires_create_and_update_permissions(): void
    {
        $patient = $this->inactivePatient(true, true);

        foreach (['historia_crear', 'historia_actualizar'] as $permission) {
            $this->actingAs($this->clinicianWith(['historias', $permission]))
                ->postJson("/admin/histories/{$patient->id}/reactivate")
                ->assertForbidden();
        }

        $this->assertSoftDeleted('historias', ['id' => $patient->id]);
    }

    private function registrar(): User
    {
        return $this->clinicianWith(self::PERMISSIONS);
    }

    private function inactivePatient(bool $estado, bool $trashed): History
    {
        $patient = $this->syntheticPatient(['estado' => $estado]);

        if ($trashed) {
            $patient->delete();
        }

        return $patient;
    }
}
