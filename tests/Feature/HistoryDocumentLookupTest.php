<?php

namespace Tests\Feature;

use App\Models\History;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\Concerns\InteractsWithClinicalRecords;
use Tests\TestCase;

class HistoryDocumentLookupTest extends TestCase
{
    use DatabaseTransactions, InteractsWithClinicalRecords;

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        config(['services.apachiy.token' => 'myt_test_token', 'services.apachiy.whatsapp_token' => 'myt_test_whatsapp', 'services.apachiy.url' => 'https://apachiy.mytems.cloud']);
    }

    public function test_dni_lookup_maps_every_field_and_ignores_reniec_ubigeo_code(): void
    {
        $this->fakeData([
            'tipo_documento' => 'DNI', 'nombres' => 'juan', 'apellido_paterno' => 'Núñez', 'apellido_materno' => 'LOPEZ',
            'nombre_o_razon_social' => 'NÚÑEZ LOPEZ JUAN', 'direccion' => ' JR.  LIMA 123 ', 'telefono' => '+51 987 654 321',
            'ubigeo' => ['codigo' => '150101', 'departamento' => 'San Martin', 'provincia' => 'SAN MARTIN', 'distrito' => 'Tarapoto', 'catalogo' => 'RENIEC'],
        ]);

        $response = $this->lookup('99123456')->assertOk()->assertJson([
            'status' => true,
            'form' => [
                'nombres' => 'JUAN NÚÑEZ LOPEZ',
                'telefono' => '987654321',
                'email' => null,
                'lugar_residencia' => 'JR. LIMA 123',
            ],
        ]);

        $this->assertStringStartsWith('220901 | ', $response->json('form.ubigeo_residencia'));
        Http::assertSent(fn (Request $request) => $request->url() === 'https://apachiy.mytems.cloud/api/v1/consulta/dni/99123456'
            && $request->hasHeader('Authorization', 'Bearer myt_test_token'));
    }

    public function test_reniec_ubigeo_without_names_is_discarded(): void
    {
        $this->fakeData(['nombres' => 'JUAN', 'ubigeo' => ['codigo' => '150101', 'catalogo' => 'RENIEC']]);

        $this->lookup('99123456')->assertOk()->assertJsonPath('form.ubigeo_residencia', null);
    }

    public function test_ruc_lookup_maps_contact_and_tax_details(): void
    {
        $this->fakeData([
            'tipo_documento' => 'RUC', 'nombre_o_razon_social' => 'EMPRESA & HIJOS S.A.C.', 'direccion' => 'AV. LIMA 1',
            'ubigeo' => ['codigo' => '150122', 'codigo_inei' => '150122', 'catalogo' => 'INEI'],
            'estado_contribuyente' => '00', 'condicion_domicilio' => '12', 'correo' => 'Ventas@Example.test',
            'telefonos' => ['6343300', '990286412'], 'tributos' => [['codTributo' => '010101'], ['codTributo' => '030309']],
        ]);

        $response = $this->lookup('20999999991')->assertOk()->assertJson([
            'form' => [
                'nombres' => 'EMPRESA & HIJOS S.A.C.', 'telefono' => '990286412',
                'email' => 'ventas@example.test', 'lugar_residencia' => 'AV. LIMA 1',
            ],
            'detail' => [
                'tipo_documento' => 'RUC', 'estado' => 'ACTIVO', 'condicion' => '12',
                'telefonos' => ['6343300', '990286412'], 'tributos' => ['010101', '030309'],
            ],
        ]);
        $this->assertStringStartsWith('150122 | ', $response->json('form.ubigeo_residencia'));
        Http::assertSent(fn (Request $request) => str_ends_with($request->url(), '/consulta/ruc/20999999991'));
    }

    /**
     * @dataProvider apiErrors
     */
    public function test_api_errors_never_look_like_a_session_problem(int $apiStatus, string $code, int $expected): void
    {
        Http::fake(['*' => Http::response(['success' => false, 'error' => ['code' => $code]], $apiStatus)]);

        $response = $this->lookup('99123456')->assertStatus($expected)->assertJson(['status' => false, 'code' => $code]);
        $this->assertNotEmpty($response->json('messages'));
    }

    /**
     * @return array<string, array{int, string, int}>
     */
    public static function apiErrors(): array
    {
        return [
            'not found' => [404, 'not_found', 404],
            'bad token' => [401, 'unauthorized', 503],
            'missing permission' => [403, 'forbidden', 503],
            'quota' => [429, 'monthly_limit_reached', 503],
            'rate limit' => [429, 'rate_limited', 503],
            'undocumented' => [502, 'sunat_upstream_error', 503],
        ];
    }

    public function test_connection_failure_and_missing_token_return_503(): void
    {
        Http::fake(fn () => throw new ConnectionException('timeout'));
        $this->lookup('99123456')->assertStatus(503)->assertJson(['code' => 'connection']);

        config(['services.apachiy.token' => null]);
        $this->lookup('99123456')->assertStatus(503)->assertJson(['code' => 'not_configured']);
    }

    public function test_invalid_documents_and_missing_permission_do_not_call_the_api(): void
    {
        Http::fake();

        foreach (['', '1234567', '123456789', '9912345a', '../ruc/20'] as $document) {
            $this->lookup($document)->assertJsonValidationErrors('documento');
        }
        $this->lookup('99123456', $this->clinicianWith(['historias']))->assertForbidden();

        Http::assertNothingSent();
    }

    public function test_address_email_and_ruc_are_saved(): void
    {
        $patient = $this->syntheticPatient(['email' => null]);
        $user = $this->clinicianWith(['historias', 'historia_crear', 'historia_actualizar']);
        $payload = array_merge($patient->toArray(), [
            'fecha_nacimiento' => $patient->fecha_nacimiento->format('Y-m-d'),
            'id_ocupacion' => (string) $patient->id_ocupacion,
            'id_td' => 2, 'dni' => '20999999991', 'nombres' => "D'ANGELO & HIJOS",
            'email' => 'a@example.test', 'lugar_residencia' => 'JR. LIMA 123',
        ]);

        $this->actingAs($user)->postJson('/admin/histories/store', $payload)->assertOk();
        $this->assertDatabaseHas('historias', [
            'id' => $patient->id, 'dni' => '20999999991', 'email' => 'a@example.test', 'lugar_residencia' => 'JR. LIMA 123',
        ]);

        $this->actingAs($user)->postJson('/admin/histories/store', ['lugar_residencia' => ''] + $payload)->assertOk();
        $this->assertDatabaseHas('historias', ['id' => $patient->id, 'lugar_residencia' => '--']);

        $this->actingAs($user)->postJson('/admin/histories/store', ['dni' => '2099999999'] + $payload)->assertJsonValidationErrors('dni');
    }

    public function test_a_natural_person_ruc_and_its_dni_find_the_same_patient(): void
    {
        $patient = $this->syntheticPatient(['dni' => '99123456']);
        $this->assertSame($patient->id, History::findByDocument('10991234567')?->id);

        $patient->update(['id_td' => 2, 'dni' => '10991234567']);
        $this->assertSame($patient->id, History::findByDocument('99123456')?->id);
        $this->assertNull(History::findByDocument('20991234567'));
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function fakeData(array $data): void
    {
        Http::fake(['apachiy.mytems.cloud/*' => Http::response(['success' => true, 'data' => $data])]);
    }

    private function lookup(string $document, ?User $user = null): \Illuminate\Testing\TestResponse
    {
        return $this->actingAs($user ?? $this->clinicianWith(['historias', 'historia_crear']))
            ->postJson('/admin/histories/lookup', ['documento' => $document]);
    }
}
