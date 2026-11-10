<?php

namespace Tests\Feature;

use App\Models\Radiografia;
use App\Models\RadiografiaAnalisis;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class RadiologyControllerTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        Config::set('radiology.enabled', true);
        DB::statement('SET FOREIGN_KEY_CHECKS=0');
    }

    protected function tearDown(): void
    {
        DB::statement('SET FOREIGN_KEY_CHECKS=1');
        parent::tearDown();
    }

    private function userWithPerms(array $permissions): User
    {
        $uniqueRole = 'test_rad_'.uniqid();
        $role = Role::findOrCreate($uniqueRole, 'web');

        foreach ($permissions as $perm) {
            $p = Permission::findOrCreate($perm, 'web');
            $role->givePermissionTo($p);
        }

        $user = User::factory()->create();
        $user->assignRole($role);

        return $user;
    }

    private function makeRadiografia(array $overrides = []): Radiografia
    {
        Storage::fake('radiology');
        Storage::disk('radiology')->put('pacientes/test/foto.jpg', 'fake-bytes');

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
            'estado_ia' => 'completado',
            'intentos_ia' => 1,
            'estado' => true,
        ], $overrides));
    }

    // -------------------------------------------------------------------------
    // Authorization
    // -------------------------------------------------------------------------

    public function test_guest_redirected_from_radiology_index(): void
    {
        $response = $this->get('/admin/radiology/home');

        $response->assertRedirect('/login');
    }

    public function test_user_without_permission_gets_403(): void
    {
        $role = Role::findOrCreate('sin_perm_rad_'.uniqid(), 'web');
        $user = User::factory()->create();
        $user->assignRole($role);

        $response = $this->actingAs($user)->get('/admin/radiology/home');

        $response->assertStatus(403);
    }

    public function test_authorized_user_can_access_radiology_index(): void
    {
        $user = $this->userWithPerms(['radiografias']);

        $response = $this->actingAs($user)->getJson('/admin/radiology/home');

        $response->assertStatus(200);
        $response->assertJsonStructure(['data', 'meta']);
    }

    public function test_asistente_cannot_validate_analysis(): void
    {
        // Asistente: only 'radiografias' + 'radiografia_ver' — no 'radiografia_validar'
        $user = $this->userWithPerms(['radiografias', 'radiografia_ver']);

        $response = $this->actingAs($user)->postJson('/admin/radiology/validar/999');

        $response->assertStatus(403);
    }

    public function test_especialista_can_validate_analysis(): void
    {
        $radiografia = $this->makeRadiografia();

        $analisis = RadiografiaAnalisis::create([
            'id_radiografia' => $radiografia->id,
            'id_modelo' => 1,
            'hallazgos' => [],
            'resultado_raw' => [],
            'confianza_global' => 0.0,
            'estado_validacion' => 'pendiente',
        ]);

        $user = $this->userWithPerms(['radiografia_validar']);

        $response = $this->actingAs($user)->postJson('/admin/radiology/validar/'.$analisis->id, [
            'accion' => 'aprobada',
            'diagnostico_especialista' => 'Radiografía sin hallazgos patológicos significativos.',
        ]);

        $response->assertStatus(200);
        $response->assertJsonFragment(['status' => true]);
    }

    // -------------------------------------------------------------------------
    // Upload
    // -------------------------------------------------------------------------

    public function test_upload_requires_radiografia_ingesta_permission(): void
    {
        $user = $this->userWithPerms(['radiografias']);

        $response = $this->actingAs($user)->postJson('/admin/radiology/upload', []);

        $response->assertStatus(403);
    }

    public function test_upload_stores_file_on_private_disk(): void
    {
        Storage::fake('radiology');

        $user = $this->userWithPerms(['radiografia_ingesta']);
        $file = UploadedFile::fake()->image('chest.jpg');

        $response = $this->actingAs($user)->postJson('/admin/radiology/upload', [
            'id_historia' => 1,
            'fecha_estudio' => now()->toDateString(),
            'tipo_estudio' => 'rx_torax',
            'archivo' => $file,
        ]);

        $response->assertStatus(201);
        $response->assertJsonStructure(['id', 'stream_url', 'estado_ia']);

        $ruta = Radiografia::find($response->json('id'))?->ruta_archivo;
        if ($ruta) {
            Storage::disk('radiology')->assertExists($ruta);
        }
    }

    // -------------------------------------------------------------------------
    // Stream
    // -------------------------------------------------------------------------

    public function test_stream_requires_authentication(): void
    {
        $response = $this->get('/admin/radiology/stream/1');

        $response->assertRedirect('/login');
    }

    // -------------------------------------------------------------------------
    // Re-analyze: flag disabled → 503
    // -------------------------------------------------------------------------

    public function test_reanalizar_returns_503_when_flag_disabled(): void
    {
        $radiografia = $this->makeRadiografia(['estado_ia' => 'fallido']);

        $user = $this->userWithPerms(['radiografia_analizar']);

        // Disable the flag after boot — the route is registered; the controller checks runtime config
        Config::set('radiology.enabled', false);

        $response = $this->actingAs($user)->postJson('/admin/radiology/reanalizar/'.$radiografia->id);

        $response->assertStatus(503);
    }
}
