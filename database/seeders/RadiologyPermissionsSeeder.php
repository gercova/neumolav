<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RadiologyPermissionsSeeder extends Seeder
{
    /** @var array<int, string> */
    private array $permissions = [
        'radiografias',
        'radiografia_ver',
        'radiografia_analizar',
        'radiografia_validar',
        'radiografia_ingesta',
    ];

    /**
     * @var array<string, array<int, string>>
     */
    private array $rolePermissions = [
        'administrador' => [
            'radiografias',
            'radiografia_ver',
            'radiografia_analizar',
            'radiografia_validar',
            'radiografia_ingesta',
        ],
        'especialista' => [
            'radiografias',
            'radiografia_ver',
            'radiografia_analizar',
            'radiografia_validar',
        ],
        'asistente' => [
            'radiografias',
            'radiografia_ver',
        ],
    ];

    public function run(): void
    {
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        foreach ($this->permissions as $permName) {
            Permission::findOrCreate($permName, 'web');
        }

        foreach ($this->rolePermissions as $roleName => $perms) {
            $role = Role::findByName($roleName, 'web');

            if (! $role) {
                continue;
            }

            foreach ($perms as $permName) {
                $permission = Permission::findByName($permName, 'web');

                if ($permission && ! $role->hasPermissionTo($permission)) {
                    $role->givePermissionTo($permission);
                }
            }
        }
    }
}

