<?php

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * El envío por WhatsApp pasa a tener permiso propio. Lo reciben quienes ya podían enviar,
 * para que nadie pierda la función al actualizar; luego se retira por rol o por usuario.
 */
return new class extends Migration
{
    private const SENDERS = [
        'examen_ver', 'examen_crear', 'examen_actualizar',
        'control_ver', 'control_crear', 'control_actualizar',
        'informe_ver', 'informe_crear', 'informe_actualizar',
        'riesgo_ver', 'riesgo_crear', 'riesgo_actualizar',
    ];

    public function up(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $permission = Permission::findOrCreate('whatsapp_enviar', 'web');
        $permission->update(['description' => 'Enviar recetas y documentos por WhatsApp']);

        $couldSend = fn (Builder $query) => $query->whereIn('name', self::SENDERS);
        Role::query()->where('guard_name', 'web')->whereHas('permissions', $couldSend)->get()->each->givePermissionTo($permission);
        User::query()->whereHas('permissions', $couldSend)->get()->each->givePermissionTo($permission);

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        Permission::query()->where(['name' => 'whatsapp_enviar', 'guard_name' => 'web'])->first()?->delete();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
