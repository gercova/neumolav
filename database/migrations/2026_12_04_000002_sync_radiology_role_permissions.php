<?php

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Exceptions\RoleDoesNotExist;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Bulk ingestion is restricted to administrators: the especialista role
 * received radiografia_ingesta in 2026_11_07_010754 and loses it here.
 * The asistente role keeps only radiografias + radiografia_ver (images, no AI output).
 */
return new class extends Migration
{
    public function up(): void
    {
        $this->withEspecialista(fn (Role $role) => $role->hasPermissionTo('radiografia_ingesta')
            ? $role->revokePermissionTo('radiografia_ingesta')
            : null);
    }

    public function down(): void
    {
        $this->withEspecialista(fn (Role $role) => $role->givePermissionTo('radiografia_ingesta'));
    }

    private function withEspecialista(callable $callback): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        try {
            $callback(Role::findByName('especialista', 'web'));
        } catch (RoleDoesNotExist) {
            return;
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
