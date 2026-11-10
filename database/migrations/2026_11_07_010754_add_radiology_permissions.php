<?php

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

return new class extends Migration
{
    public function up(): void
    {
        $permissions = [
            'radiografias',
            'radiografia_ver',
            'radiografia_analizar',
            'radiografia_validar',
            'radiografia_ingesta',
        ];

        foreach ($permissions as $name) {
            Permission::findOrCreate($name, 'web');
        }

        // administrador — all 5
        try {
            $adminRole = Role::findByName('administrador', 'web');
            $adminRole->givePermissionTo($permissions);
        } catch (\Throwable) {
        }

        // especialista — all 5
        try {
            $especialistaRole = Role::findByName('especialista', 'web');
            $especialistaRole->givePermissionTo($permissions);
        } catch (\Throwable) {
        }

        // asistente — only view permissions
        try {
            $asistenteRole = Role::findByName('asistente', 'web');
            $asistenteRole->givePermissionTo(['radiografias', 'radiografia_ver']);
        } catch (\Throwable) {
        }
    }

    public function down(): void
    {
        Permission::where('name', 'LIKE', 'radiografia%')->delete();
    }
};
