<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Enterprise;
use App\Models\Exam;
use App\Models\History;
use App\Models\Report;
use App\Models\Risk;
use App\Models\User;
use App\Services\ApachiyService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\View;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\Concerns\InteractsWithClinicalRecords;
use Tests\TestCase;

class WhatsAppDocumentTest extends TestCase
{
    use DatabaseTransactions, InteractsWithClinicalRecords;

    private History $patient;

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        Storage::fake('public');
        config(['services.apachiy.token' => 'myt_test_token', 'services.apachiy.whatsapp_token' => null, 'services.apachiy.url' => 'https://apachiy.mytems.cloud']);
        Enterprise::findOrFail(1)->update(['whatsapp' => '51900000001']);
        $this->patient = $this->syntheticPatient(['telefono' => '911-222-333']);
    }

    /**
     * @return array<string, array{string, string, array<int, string>, string}>
     */
    public static function documents(): array
    {
        return [
            'exam' => ['exams', 'Exam', ['examenes', 'examen_crear', 'whatsapp_enviar'], 'receta-medica-examen-%d-A4.pdf'],
            'appointment' => ['appointments', 'Appointment', ['controles', 'control_crear', 'whatsapp_enviar'], 'receta-medica-control-%d-A4.pdf'],
            'report' => ['reports', 'Report', ['informes', 'informe_crear', 'whatsapp_enviar'], 'informe-neumologico-%d.pdf'],
            'risk' => ['risks', 'Risk', ['riesgos', 'riesgo_crear', 'whatsapp_enviar'], 'informe-de-riesgo-%d.pdf'],
        ];
    }

    /**
     * @dataProvider documents
     *
     * @param  array<int, string>  $permissions
     */
    public function test_document_is_sent_as_pdf_and_audited(string $module, string $model, array $permissions, string $filename): void
    {
        $this->fakeSuccess();
        $record = $this->record($model);
        $user = $this->specialistWith($permissions);

        $this->actingAs($user)
            ->postJson("/admin/{$module}/whatsapp/{$record->id}", ['telefono' => '911-222-333', 'formato' => 'a4'])
            ->assertOk()->assertJson(['status' => true, 'messages' => 'Documento enviado al +51911222333']);

        Http::assertSentCount(1);
        Http::assertSent(function (Request $request) use ($record, $filename): bool {
            return $request->url() === 'https://apachiy.mytems.cloud/api/v1/message/sendmedia/51900000001'
                && $request->hasHeader('Authorization', 'Bearer myt_test_token')
                && $request['number'] === '51911222333'
                && $request['mediatype'] === 'document'
                && $request['filename'] === sprintf($filename, $record->id)
                && str_contains($request['caption'], $this->patient->nombres)
                && str_starts_with(base64_decode($request['media']), '%PDF-');
        });
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'whatsapp', 'module' => $model, 'record_id' => $record->id, 'user_id' => $user->id,
        ]);
    }

    /**
     * @dataProvider documents
     *
     * @param  array<int, string>  $permissions
     */
    public function test_sending_requires_module_and_action_permissions(string $module, string $model, array $permissions): void
    {
        Http::fake();
        $record = $this->record($model);

        foreach ($permissions as $missing) {
            $this->actingAs($this->specialistWith(array_values(array_diff($permissions, [$missing]))))
                ->postJson("/admin/{$module}/whatsapp/{$record->id}", ['telefono' => '911222333'])
                ->assertForbidden();
        }
        Http::assertNothingSent();
    }

    public function test_store_offers_whatsapp_with_the_patient_phone(): void
    {
        $risk = $this->record('Risk');
        $user = $this->clinicianWith(['riesgos', 'riesgo_crear', 'riesgo_actualizar', 'whatsapp_enviar']);
        $payload = ['riskId' => $risk->id] + $risk->toArray();

        $this->actingAs($user)->postJson('/admin/risks/store', $payload)->assertOk()->assertJson(['whatsapp' => [
            'url' => route('hcl.risks.whatsapp', $risk->id), 'phone' => '911-222-333', 'configured' => true, 'signer' => null,
        ]]);

        Enterprise::findOrFail(1)->update(['whatsapp' => null]);
        $this->actingAs($user)->postJson('/admin/risks/store', $payload)->assertOk()->assertJsonPath('whatsapp.configured', false);
    }

    /**
     * @dataProvider documents
     *
     * @param  array<int, string>  $permissions
     */
    public function test_detail_offers_whatsapp_with_the_patient_phone(string $module, string $model, array $permissions): void
    {
        $record = $this->record($model);
        $user = $this->clinicianWith([$permissions[0], str_replace('_crear', '_ver', $permissions[1]), 'whatsapp_enviar']);

        $this->actingAs($user)->getJson("/admin/{$module}/viewDetail/{$record->id}")->assertOk()->assertJson(['whatsapp' => [
            'url' => route("hcl.{$module}.whatsapp", $record->id), 'phone' => '911-222-333', 'configured' => true, 'signer' => null,
        ]]);

        Enterprise::findOrFail(1)->update(['whatsapp' => null]);
        $this->actingAs($user)->getJson("/admin/{$module}/viewDetail/{$record->id}")->assertOk()->assertJsonPath('whatsapp.configured', false);
    }

    public function test_nothing_is_sent_without_a_configured_number_or_with_an_invalid_one(): void
    {
        Http::fake();
        $risk = $this->record('Risk');
        $user = $this->specialistWith(['riesgos', 'riesgo_ver', 'whatsapp_enviar']);

        foreach (['', '042-123456', '999-999-99_'] as $phone) {
            $this->actingAs($user)->postJson("/admin/risks/whatsapp/{$risk->id}", ['telefono' => $phone])
                ->assertJsonValidationErrors('telefono');
        }

        Enterprise::findOrFail(1)->update(['whatsapp' => null]);
        $this->actingAs($user)->postJson("/admin/risks/whatsapp/{$risk->id}", ['telefono' => '911222333'])
            ->assertStatus(422)->assertJson(['code' => 'not_configured']);

        Http::assertNothingSent();
    }

    /**
     * @dataProvider apiErrors
     */
    public function test_api_errors_are_explained_and_never_retried(int $apiStatus, string $apiCode, int $status, string $code): void
    {
        Http::fake(['*' => Http::response(['success' => false, 'error' => ['code' => $apiCode]], $apiStatus)]);
        $risk = $this->record('Risk');

        $this->actingAs($this->specialistWith(['riesgos', 'riesgo_ver', 'whatsapp_enviar']))
            ->postJson("/admin/risks/whatsapp/{$risk->id}", ['telefono' => '911222333'])
            ->assertStatus($status)->assertJson(['status' => false, 'code' => $code]);

        Http::assertSentCount(1);
        $this->assertSame(
            $code === ApachiyService::UNCONFIRMED,
            DB::table('audit_logs')->where(['action' => 'whatsapp', 'module' => 'Risk', 'record_id' => $risk->id])->exists()
        );
    }

    /**
     * @return array<string, array{int, string, int, string}>
     */
    public static function apiErrors(): array
    {
        return [
            'unknown line' => [404, 'instance_not_found', 409, 'instance_not_found'],
            'disconnected' => [409, 'instance_disconnected', 409, 'instance_disconnected'],
            'bad token' => [401, 'unauthorized', 503, 'unauthorized'],
            'token without permission' => [403, 'forbidden', 503, 'forbidden'],
            'expired plan' => [403, 'service_expired', 503, 'service_expired'],
            'quota' => [429, 'monthly_limit_reached', 503, 'monthly_limit_reached'],
            'may have been delivered' => [502, 'provider_error', 502, 'unconfirmed'],
        ];
    }

    public function test_messages_use_the_whatsapp_token_and_fall_back_to_the_general_one(): void
    {
        $this->fakeSuccess();
        $apachiy = app(ApachiyService::class);

        $apachiy->sendText('51900000001', '51911222333', 'general');
        config(['services.apachiy.whatsapp_token' => 'myt_test_whatsapp']);
        $apachiy->sendText('51900000001', '51911222333', 'propio');

        Http::assertSent(fn (Request $request) => $request['text'] === 'general' && $request->hasHeader('Authorization', 'Bearer myt_test_token'));
        Http::assertSent(fn (Request $request) => $request['text'] === 'propio' && $request->hasHeader('Authorization', 'Bearer myt_test_whatsapp'));
    }

    public function test_a_timeout_is_reported_as_unconfirmed(): void
    {
        Http::fake(fn () => throw new ConnectionException('timeout'));
        $risk = $this->record('Risk');

        $this->actingAs($this->specialistWith(['riesgos', 'riesgo_ver', 'whatsapp_enviar']))
            ->postJson("/admin/risks/whatsapp/{$risk->id}", ['telefono' => '911222333'])
            ->assertStatus(502)->assertJson(['code' => 'unconfirmed']);
    }

    public function test_company_number_can_be_saved_and_tested(): void
    {
        $this->fakeSuccess();
        $user = $this->clinicianWith(['empresa', 'empresa_actualizar']);

        $this->actingAs($user)->postJson('/admin/enterprise/whatsapp', ['telefono' => '+51 922 333 444'])
            ->assertOk()->assertJson(['whatsapp' => '51922333444']);
        $this->assertDatabaseHas('empresa', ['id' => 1, 'whatsapp' => '51922333444']);

        $this->actingAs($user)->postJson('/admin/enterprise/whatsapp/test', ['telefono' => '911222333'])->assertOk();
        Http::assertSent(fn (Request $request) => str_ends_with($request->url(), '/message/sendtext/51922333444')
            && $request['number'] === '51911222333');

        $this->actingAs($user)->postJson('/admin/enterprise/whatsapp', ['telefono' => '123'])->assertJsonValidationErrors('telefono');

        $viewer = $this->clinicianWith(['empresa', 'empresa_ver']);
        $this->actingAs($viewer)->postJson('/admin/enterprise/whatsapp', ['telefono' => '911222333'])->assertForbidden();
        $this->actingAs($viewer)->postJson('/admin/enterprise/whatsapp/test', ['telefono' => '911222333'])->assertForbidden();
    }

    public function test_phone_normalization(): void
    {
        $cases = [
            '987654321' => '51987654321', '987-654-321' => '51987654321', '51987654321' => '51987654321',
            '+51 987 654 321' => '51987654321', '+593 99 123 4567' => '593991234567',
            '98765432' => null, '9876543210' => null, '+5198765' => null, '+51421234567' => null, '987-654-32_' => null, 'abc' => null,
        ];

        foreach ($cases as $input => $expected) {
            $this->assertSame($expected, ApachiyService::normalizePhone((string) $input), (string) $input);
        }
    }

    /**
     * @dataProvider documents
     *
     * @param  array<int, string>  $permissions
     */
    public function test_document_carries_the_signature_and_stamp_of_its_author(string $module, string $model, array $permissions): void
    {
        $this->fakeSuccess();
        $author = $this->specialistWith([]);
        $this->actingAs($author);
        $record = $this->record($model);
        $assistant = $this->clinicianWith($permissions);

        foreach (['a4', 'a5'] as $format) {
            $sent = null;
            View::composer("hcl.{$module}.pdf*", function ($view) use (&$sent): void {
                $sent = $view;
            });

            $this->actingAs($assistant)
                ->postJson("/admin/{$module}/whatsapp/{$record->id}", ['telefono' => '911222333', 'formato' => $format])
                ->assertOk();

            $html = $sent->render();
            foreach ([e($author->name), "CMP: {$author->cmp}", $author->rne, $author->signatureImage()['src']] as $expected) {
                $this->assertStringContainsString($expected, $html);
            }
            $this->assertStringNotContainsString('60432', $html);
            $this->assertStringNotContainsString(e($assistant->name), $html);
        }

        $audit = DB::table('audit_logs')->where(['action' => 'whatsapp', 'module' => $model, 'record_id' => $record->id])->first();
        $this->assertSame($assistant->id, $audit->user_id);
        $this->assertSame($author->id, json_decode($audit->new_data, true)['firmante_id']);
    }

    /**
     * @dataProvider documents
     *
     * @param  array<int, string>  $permissions
     */
    public function test_unsigned_documents_are_never_sent(string $module, string $model, array $permissions): void
    {
        Http::fake();
        $sender = $this->specialistWith($permissions);
        $this->actingAs($sender);
        $record = $this->record($model);
        $complete = $sender->only(['cmp', 'rne', 'firma_digital']);

        foreach (['cmp' => null, 'rne' => ' ', 'firma_digital' => 'signatures/no-existe.png'] as $field => $value) {
            $sender->update([$field => $value] + $complete);

            $this->postJson("/admin/{$module}/whatsapp/{$record->id}", ['telefono' => '911222333'])
                ->assertStatus(422)->assertJson(['code' => 'signature_missing']);
        }
        Http::assertNothingSent();
    }

    /**
     * @dataProvider documents
     *
     * @param  array<int, string>  $permissions
     */
    public function test_whatsapp_is_not_offered_without_its_permission(string $module, string $model, array $permissions): void
    {
        $record = $this->record($model);
        $user = $this->specialistWith([$permissions[0], str_replace('_crear', '_ver', $permissions[1])]);

        $this->actingAs($user)->getJson("/admin/{$module}/viewDetail/{$record->id}")->assertOk()->assertJsonPath('whatsapp', null);

        $user->givePermissionTo(Permission::findOrCreate('whatsapp_enviar', 'web'));
        $this->getJson("/admin/{$module}/viewDetail/{$record->id}")->assertOk()->assertJsonPath('whatsapp.signer.cmp', $user->cmp);
    }

    /**
     * @dataProvider documents
     *
     * @param  array<int, string>  $permissions
     */
    public function test_admin_sends_with_the_chosen_specialist(string $module, string $model, array $permissions): void
    {
        $this->fakeSuccess();
        $admin = $this->userWithRole('administrador', $this->specialistWith([...$permissions, str_replace('_crear', '_ver', $permissions[1])]));
        $author = $this->userWithRole('especialista', $this->specialistWith([]));
        $chosen = $this->userWithRole('especialista', $this->specialistWith([]));
        $incomplete = $this->userWithRole('especialista', $this->specialistWith([]));
        $incomplete->update(['rne' => null]);
        $notSpecialist = $this->specialistWith([]);
        $url = "/admin/{$module}/whatsapp/%d";

        $unsigned = $this->record($model);
        $this->actingAs($author);
        $record = $this->record($model);
        $this->actingAs($admin);

        $options = $this->getJson("/admin/{$module}/viewDetail/{$record->id}")->assertOk()->json('whatsapp');
        $this->assertSame($author->id, $options['signer']['id']);
        $ids = array_column($options['signers'], 'id');
        $this->assertEmpty(array_diff([$author->id, $chosen->id], $ids));
        $this->assertEmpty(array_intersect([$admin->id, $incomplete->id, $notSpecialist->id], $ids));
        $this->assertNull($this->getJson("/admin/{$module}/viewDetail/{$unsigned->id}")->assertOk()->json('whatsapp.signer'));

        $this->postJson(sprintf($url, $unsigned->id), ['telefono' => '911222333'])
            ->assertStatus(422)->assertJson(['code' => 'signer_required']);
        foreach ([$admin, $incomplete, $notSpecialist] as $invalid) {
            $this->postJson(sprintf($url, $record->id), ['telefono' => '911222333', 'firmante_id' => $invalid->id])
                ->assertStatus(422)->assertJson(['code' => 'signer_required']);
        }
        Http::assertNothingSent();

        $sent = null;
        View::composer("hcl.{$module}.pdf*", function ($view) use (&$sent): void {
            $sent = $view;
        });
        $this->postJson(sprintf($url, $record->id), ['telefono' => '911222333', 'firmante_id' => $chosen->id])->assertOk();
        Http::assertSentCount(1);

        $html = $sent->render();
        foreach ([e($chosen->name), "CMP: {$chosen->cmp}", $chosen->rne, $chosen->signatureImage()['src']] as $expected) {
            $this->assertStringContainsString($expected, $html);
        }
        $this->assertStringNotContainsString("CMP: {$admin->cmp}", $html);

        $audit = DB::table('audit_logs')->where(['action' => 'whatsapp', 'module' => $model, 'record_id' => $record->id])->first();
        $this->assertSame($admin->id, $audit->user_id);
        $this->assertSame($chosen->id, json_decode($audit->new_data, true)['firmante_id']);
    }

    /**
     * @dataProvider documents
     *
     * @param  array<int, string>  $permissions
     */
    public function test_any_user_with_the_permission_sends_with_the_chosen_specialist(string $module, string $model, array $permissions): void
    {
        $this->fakeSuccess();
        $record = $this->record($model);
        $chosen = $this->userWithRole('especialista', $this->specialistWith([]));
        $incomplete = $this->userWithRole('especialista', $this->specialistWith([]));
        $incomplete->update(['firma_digital' => null]);
        $notSpecialist = $this->specialistWith([]);
        $permissions[] = str_replace('_crear', '_ver', $permissions[1]);
        $assistant = $this->clinicianWith($permissions);
        $url = "/admin/{$module}/whatsapp/{$record->id}";

        $this->actingAs($assistant);
        $options = $this->getJson("/admin/{$module}/viewDetail/{$record->id}")->assertOk()->json('whatsapp');
        $this->assertNull($options['signer']);
        $this->assertSame([$chosen->id], array_column($options['signers'], 'id'));

        $this->postJson($url, ['telefono' => '911222333'])->assertStatus(422)->assertJson(['code' => 'signer_required']);
        foreach ([$assistant, $incomplete, $notSpecialist] as $invalid) {
            $this->postJson($url, ['telefono' => '911222333', 'firmante_id' => $invalid->id])
                ->assertStatus(422)->assertJson(['code' => 'signer_required']);
        }
        Http::assertNothingSent();

        $sent = null;
        View::composer("hcl.{$module}.pdf*", function ($view) use (&$sent): void {
            $sent = $view;
        });
        $this->postJson($url, ['telefono' => '911222333', 'firmante_id' => $chosen->id])->assertOk();
        Http::assertSentCount(1);

        $html = $sent->render();
        foreach ([e($chosen->name), "CMP: {$chosen->cmp}", $chosen->rne, $chosen->signatureImage()['src']] as $expected) {
            $this->assertStringContainsString($expected, $html);
        }
        $this->assertStringNotContainsString(e($assistant->name), $html);

        $audit = DB::table('audit_logs')->where(['action' => 'whatsapp', 'module' => $model, 'record_id' => $record->id])->sole();
        $this->assertSame($assistant->id, $audit->user_id);
        $this->assertSame($chosen->id, json_decode($audit->new_data, true)['firmante_id']);
    }

    public function test_a_specialist_is_proposed_as_signer_but_can_choose_another(): void
    {
        $this->fakeSuccess();
        $record = $this->record('Risk');
        $other = $this->userWithRole('especialista', $this->specialistWith([]));
        $sender = $this->userWithRole('especialista', $this->specialistWith(['riesgos', 'riesgo_ver', 'whatsapp_enviar']));

        $this->actingAs($sender);
        $options = $this->getJson("/admin/risks/viewDetail/{$record->id}")->assertOk()->json('whatsapp');
        $this->assertSame($sender->id, $options['signer']['id']);
        $this->assertEqualsCanonicalizing([$sender->id, $other->id], array_column($options['signers'], 'id'));

        $this->postJson("/admin/risks/whatsapp/{$record->id}", ['telefono' => '911222333', 'firmante_id' => $other->id])->assertOk();
        $audit = DB::table('audit_logs')->where(['action' => 'whatsapp', 'module' => 'Risk', 'record_id' => $record->id])->sole();
        $this->assertSame($other->id, json_decode($audit->new_data, true)['firmante_id']);
    }

    public function test_signature_is_trimmed_to_its_ink(): void
    {
        foreach ([[255, 255, 255, 127], [255, 255, 255, 0]] as $background) {
            $image = imagecreatetruecolor(400, 300);
            imagealphablending($image, false);
            imagesavealpha($image, true);
            imagefill($image, 0, 0, imagecolorallocatealpha($image, ...$background));
            imagefilledrectangle($image, 100, 50, 299, 149, imagecolorallocate($image, 0, 0, 0));
            ob_start();
            imagepng($image);
            Storage::disk('public')->put('signatures/margen.png', ob_get_clean());

            $signature = (new User(['firma_digital' => 'signatures/margen.png']))->signatureImage();

            $this->assertSame([200, 100], [$signature['width'], $signature['height']]);
            $this->assertStringStartsWith('data:image/png;base64,', $signature['src']);
        }

        Storage::disk('public')->put('signatures/danada.png', 'no es una imagen');
        $this->assertNotNull((new User(['firma_digital' => 'signatures/danada.png']))->signatureImage());
        $this->assertNull((new User(['firma_digital' => 'signatures/inexistente.png']))->signatureImage());
    }

    /**
     * @testWith ["reports", "Report", ["informes", "informe_ver"]]
     *           ["risks", "Risk", ["riesgos", "riesgo_ver"]]
     *
     * @param  array<int, string>  $permissions
     */
    public function test_printed_report_never_shows_fixed_credentials(string $module, string $model, array $permissions): void
    {
        $record = $this->record($model);
        $printed = null;
        View::composer("hcl.{$module}.pdf", function ($view) use (&$printed): void {
            $printed = $view;
        });

        foreach ([['71234', '51234'], ['71234', null], [null, null]] as [$cmp, $rne]) {
            $user = $this->clinicianWith($permissions);
            $user->update(['cmp' => $cmp, 'rne' => $rne]);

            $this->actingAs($user)->get("/admin/{$module}/print/{$record->id}")->assertOk();
            $html = preg_replace('/(\s|&nbsp;)+/', ' ', $printed->render());

            $this->assertSame(2, substr_count($html, 'CMP: '.($cmp ?? '__________').' | RNE: '.($rne ?? '__________')));
            $this->assertStringContainsString(e($user->name), $html);
            $this->assertStringNotContainsString('60432', $html);
            $this->assertStringNotContainsString('39261', $html);
        }
    }

    /**
     * @param  array<int, string>  $permissions
     */
    private function specialistWith(array $permissions): User
    {
        $user = $this->clinicianWith($permissions);
        $user->update([
            'cmp' => (string) random_int(70000, 79999),
            'rne' => (string) random_int(50000, 59999),
            'firma_digital' => UploadedFile::fake()->image('firma.png', 200, 80)->store('signatures', 'public'),
        ]);

        return $user;
    }

    private function userWithRole(string $role, User $user): User
    {
        return $user->assignRole(Role::findOrCreate($role, 'web'));
    }

    private function fakeSuccess(): void
    {
        Http::fake(['apachiy.mytems.cloud/*' => Http::response(['success' => true, 'data' => ['provider_id' => 'MSG1']])]);
    }

    private function record(string $model): Model
    {
        $owner = ['id_historia' => $this->patient->id, 'dni' => $this->patient->dni];

        return match ($model) {
            'Exam' => Exam::factory()->create($owner),
            'Appointment' => Appointment::factory()->create($owner),
            'Report' => Report::create($owner + array_fill_keys(
                ['antecedentes', 'historial_enfermedad', 'examen_fisico', 'examen_complementario', 'diagnostico', 'tratamiento', 'sugerencia'], 'X'
            )),
            'Risk' => Risk::create($owner + array_fill_keys(
                ['motivo', 'antecedente', 'sintomas', 'examen_fisico', 'examen_complementario', 'riesgo_neumologico', 'sugerencia'], 'X'
            )),
        };
    }
}
