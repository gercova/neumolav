<?php

namespace Tests\Feature;

use App\Models\Enterprise;
use App\Models\History;
use App\Models\Reservation;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Carbon;
use Tests\Concerns\InteractsWithClinicalRecords;
use Tests\TestCase;

class PreRegistrationTest extends TestCase
{
    use DatabaseTransactions, InteractsWithClinicalRecords;

    private const DNI = '99999901';

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-12-28 10:00:00'); // lunes
        Enterprise::findOrFail(1)->update(['whatsapp' => '51900000001', 'telefono' => '900000002']);
    }

    public function test_request_creates_a_pre_registered_history_and_returns_the_whatsapp_link(): void
    {
        $response = $this->postJson('/reservar-cita', $this->payload())->assertCreated()->assertJson(['status' => true]);

        $history = History::where('dni', self::DNI)->sole();
        $this->assertTrue($history->pre_registro);
        $this->assertTrue($history->isActive());
        $this->assertSame('MARÍA NÚÑEZ DÍAZ', $history->nombres);
        $this->assertSame('911222333', $history->telefono);
        $this->assertSame('Tos hace 2 semanas & fiebre', $history->motivoconsulta);
        $this->assertDatabaseHas('view_active_histories', ['id' => $history->id, 'pre_registro' => 1]);
        $this->assertDatabaseHas('reservations', ['id_historia' => $history->id, 'date' => '2026-12-30']);
        $this->assertDatabaseMissing('citas', ['id_historia' => $history->id]);

        $url = $response->json('whatsapp_url');
        $this->assertStringStartsWith('https://wa.me/51900000001?text=', $url);
        parse_str((string) parse_url($url, PHP_URL_QUERY), $query);
        foreach (['Pre-registro web', 'María Núñez Díaz', 'DNI: '.self::DNI, 'Fecha preferida: 30/12/2026', 'Motivo: Tos hace 2 semanas & fiebre'] as $line) {
            $this->assertStringContainsString($line, $query['text']);
        }
    }

    /**
     * @dataProvider existingPatients
     */
    public function test_existing_patient_is_never_modified_nor_revealed(bool $trashed): void
    {
        $patient = $this->syntheticPatient(['dni' => self::DNI, 'nombres' => 'PACIENTE ORIGINAL', 'telefono' => '955555555']);
        if ($trashed) {
            $patient->delete();
        }

        $response = $this->postJson('/reservar-cita', $this->payload())->assertCreated();

        $this->assertSame(['status', 'whatsapp_url'], array_keys($response->json()));
        $this->assertStringNotContainsString('ORIGINAL', $response->getContent());
        $stored = History::withTrashed()->where('dni', self::DNI)->sole();
        $this->assertSame('PACIENTE ORIGINAL', $stored->nombres);
        $this->assertSame('955555555', $stored->telefono);
        $this->assertFalse($stored->pre_registro);
        $this->assertSame($trashed, $stored->trashed());
        $this->assertSame(1, Reservation::where('id_historia', $patient->id)->count());
    }

    /**
     * @return array<string, array{bool}>
     */
    public static function existingPatients(): array
    {
        return ['active' => [false], 'soft deleted' => [true]];
    }

    /**
     * @dataProvider invalidFields
     *
     * @param  array<string, mixed>  $override
     */
    public function test_invalid_request_is_rejected(string $field, array $override): void
    {
        $this->postJson('/reservar-cita', array_merge($this->payload(), $override))
            ->assertUnprocessable()->assertJsonValidationErrors($field);
        $this->assertDatabaseMissing('historias', ['dni' => self::DNI]);
    }

    /**
     * @return array<string, array{string, array<string, mixed>}>
     */
    public static function invalidFields(): array
    {
        return [
            'dni corto' => ['dni', ['dni' => '123']],
            'dni como arreglo' => ['dni', ['dni' => ['99999901']]],
            'ruc no permitido' => ['id_td', ['id_td' => 2]],
            'pasaporte largo' => ['dni', ['id_td' => 4, 'dni' => 'ABC123456789']],
            'nombre con números' => ['nombres', ['nombres' => 'Juan 123']],
            'nacimiento futuro' => ['fecha_nacimiento', ['fecha_nacimiento' => '2030-01-01']],
            'celular incompleto' => ['telefono', ['telefono' => '91122']],
            'fecha pasada' => ['fecha_cita', ['fecha_cita' => '2026-12-26']],
            'domingo' => ['fecha_cita', ['fecha_cita' => '2027-01-03']],
            'fecha lejana' => ['fecha_cita', ['fecha_cita' => '2027-12-01']],
            'sin consentimiento' => ['consentimiento', ['consentimiento' => false]],
            'campo trampa' => ['referencia_web', ['referencia_web' => 'http://spam.test']],
        ];
    }

    public function test_contact_phone_is_used_when_there_is_no_whatsapp_number(): void
    {
        Enterprise::findOrFail(1)->update(['whatsapp' => null]);

        $url = $this->postJson('/reservar-cita', $this->payload())->assertCreated()->json('whatsapp_url');

        $this->assertStringStartsWith('https://wa.me/51900000002?', $url);
    }

    public function test_repeated_requests_are_throttled(): void
    {
        foreach (range(1, 6) as $_) {
            $this->postJson('/reservar-cita', [])->assertUnprocessable();
        }

        $this->postJson('/reservar-cita', $this->payload())->assertTooManyRequests();
    }

    public function test_staff_sees_the_label_and_saving_the_full_record_removes_it(): void
    {
        $this->withoutVite();
        $this->postJson('/reservar-cita', $this->payload())->assertCreated();
        $regular = $this->syntheticPatient();
        $history = History::where('dni', self::DNI)->sole();
        $user = $this->clinicianWith(['historias', 'historia_acceder', 'historia_ver', 'historia_crear', 'historia_actualizar']);
        $this->actingAs($user);

        $records = collect($this->postJson('/admin/histories/list', ['pre_registro' => 1, 'jtPageSize' => 100])->assertOk()->json('Records'));
        $this->assertContains($history->id, $records->pluck('id'));
        $this->assertNotContains($regular->id, $records->pluck('id'));

        $this->get("/admin/histories/edit/{$history->id}")->assertOk()->assertSee('Pre-registro')->assertSee('30/12/2026');
        $this->get("/admin/histories/edit/{$regular->id}")->assertOk()->assertDontSee('Pre-registro');

        $this->postJson('/admin/histories/store', [
            'ubigeo_residencia' => '220901 | SAN MARTIN | SAN MARTIN | TARAPOTO',
            'id_ocupacion' => '2 | TRABAJADOR INDEPENDIENTE',
            'fecha_nacimiento' => '1990-05-10',
        ] + $history->toArray())->assertOk()->assertJson(['status' => true]);

        $this->assertFalse($history->fresh()->pre_registro);
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(): array
    {
        return [
            'id_td' => 1,
            'dni' => self::DNI,
            'nombres' => '  María  Núñez Díaz ',
            'fecha_nacimiento' => '1990-05-10',
            'id_sexo' => 'F',
            'telefono' => '+51 911 222 333',
            'email' => '',
            'fecha_cita' => '2026-12-30',
            'motivo' => 'Tos hace 2 semanas & fiebre',
            'consentimiento' => true,
            'referencia_web' => '',
        ];
    }
}
