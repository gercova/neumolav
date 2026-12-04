<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Exceptions\RoleDoesNotExist;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Idempotent: creates the radiology permissions and leaves each role with exactly
 * the radiology permissions listed here (other permissions are untouched).
 */
class RadiologyPermissionsSeeder extends Seeder
{
    /** @var array<int, string> */
    public const PERMISSIONS = [
        'radiografias',
        'radiografia_ver',
        'radiografia_analizar',
        'radiografia_validar',
        'radiografia_ingesta',
    ];

    /**
     * radiografia_ver = images and status; radiografia_analizar = AI findings, heatmap and re-analysis.
     *
     * @var array<string, array<int, string>>
     */
    public const ROLE_PERMISSIONS = [
        'administrador' => self::PERMISSIONS,
        'especialista' => ['radiografias', 'radiografia_ver', 'radiografia_analizar', 'radiografia_validar'],
        'asistente' => ['radiografias', 'radiografia_ver'],
    ];

    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (self::PERMISSIONS as $permission) {
            Permission::findOrCreate($permission, 'web');
        }

        foreach (self::ROLE_PERMISSIONS as $roleName => $granted) {
            try {
                $role = Role::findByName($roleName, 'web');
            } catch (RoleDoesNotExist) {
                continue;
            }

            $role->givePermissionTo($granted);

            foreach (array_diff(self::PERMISSIONS, $granted) as $denied) {
                if ($role->hasPermissionTo($denied)) {
                    $role->revokePermissionTo($denied);
                }
            }
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
