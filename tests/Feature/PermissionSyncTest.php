<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\PermissionSyncService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\File;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\Concerns\InteractsWithClinicalRecords;
use Tests\TestCase;

class PermissionSyncTest extends TestCase
{
    use DatabaseTransactions, InteractsWithClinicalRecords;

    private const URL = '/admin/permissions/sync';

    public function test_sync_registers_new_permissions_and_is_repeatable(): void
    {
        $user = $this->administrator();
        Permission::query()->where('name', 'whatsapp_enviar')->delete();
        $custom = Permission::create(['name' => 'permiso_propio_'.uniqid(), 'guard_name' => 'web', 'description' => 'Propio']);
        Permission::findOrCreate('examen_ver', 'web')->update(['description' => 'Texto del administrador']);
        $other = Role::create(['name' => 'rol_'.uniqid(), 'guard_name' => 'web']);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $response = $this->actingAs($user)->postJson(self::URL)->assertOk()->assertJson(['status' => true, 'type' => 'success']);

        $this->assertContains('whatsapp_enviar', $response->json('created'));
        $this->assertDatabaseHas('permissions', ['name' => 'whatsapp_enviar', 'description' => 'Enviar recetas y documentos por WhatsApp']);
        $this->assertDatabaseHas('permissions', ['id' => $custom->id, 'description' => 'Propio']);
        $this->assertDatabaseHas('permissions', ['name' => 'examen_ver', 'description' => 'Texto del administrador']);
        $this->assertTrue(Role::findByName('administrador', 'web')->hasPermissionTo('whatsapp_enviar'));
        $this->assertFalse($other->fresh()->hasPermissionTo('whatsapp_enviar'));

        $this->postJson(self::URL)->assertOk()->assertJson(['created' => [], 'updated' => 0]);
    }

    public function test_sync_does_not_return_a_permission_withdrawn_from_the_administrator(): void
    {
        $user = $this->administrator();
        app(PermissionSyncService::class)->sync();
        $role = Role::findByName('administrador', 'web');
        $role->revokePermissionTo('whatsapp_enviar');

        $this->actingAs($user)->postJson(self::URL)->assertOk();

        $this->assertFalse($role->fresh()->hasPermissionTo('whatsapp_enviar'));
    }

    public function test_sync_requires_the_create_permission(): void
    {
        $user = $this->administrator();
        Role::findByName('administrador', 'web')->revokePermissionTo('permiso_crear');

        $this->actingAs($user)->postJson(self::URL)->assertForbidden();
        $this->actingAs($this->clinicianWith(['seguridad', 'permisos', 'permiso_crear']))->postJson(self::URL)->assertForbidden();
    }

    public function test_catalog_covers_every_permission_used_by_the_code(): void
    {
        $code = collect([app_path(), base_path('routes'), resource_path('views')])
            ->flatMap(fn (string $path) => File::allFiles($path))
            ->map(fn ($file) => $file->getContents())
            ->implode("\n");
        preg_match_all("/'permission:([a-z_|,]+)'/", $code, $middleware);
        preg_match_all("/(?:->|@)can\('([a-z_]+)'\)/", $code, $checks);
        $used = collect($middleware[1])->flatMap(fn (string $names) => preg_split('/[|,]/', $names))->merge($checks[1])->unique();

        $this->assertGreaterThan(80, $used->count());
        $this->assertSame([], $used->diff(array_keys(PermissionSyncService::catalog()))->values()->all());
    }

    public function test_migration_keeps_whatsapp_for_those_who_could_already_send(): void
    {
        $reader = $this->clinicianWith(['informes', 'informe_ver']);
        $unrelated = $this->clinicianWith(['farmacos', 'farmaco_ver']);
        $direct = User::factory()->create();
        $direct->givePermissionTo(Permission::findOrCreate('riesgo_crear', 'web'));

        (require database_path('migrations/2026_12_28_000001_add_whatsapp_send_permission.php'))->up();

        $this->assertTrue($reader->fresh()->can('whatsapp_enviar'));
        $this->assertTrue($direct->fresh()->can('whatsapp_enviar'));
        $this->assertFalse($unrelated->fresh()->can('whatsapp_enviar'));
    }

    private function administrator(): User
    {
        $role = Role::findOrCreate('administrador', 'web');
        foreach (['seguridad', 'permisos', 'permiso_acceder', 'permiso_crear'] as $name) {
            $role->givePermissionTo(Permission::findOrCreate($name, 'web'));
        }
        $user = User::factory()->create();
        $user->assignRole($role);

        return $user;
    }
}
