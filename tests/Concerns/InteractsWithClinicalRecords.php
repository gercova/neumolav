<?php

namespace Tests\Concerns;

use App\Models\History;
use App\Models\User;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Helpers for characterization tests. Every record is created with factories
 * inside the test transaction (DatabaseTransactions) on neumotar_local.
 */
trait InteractsWithClinicalRecords
{
    /**
     * @param  array<int, string>  $permissions
     */
    protected function clinicianWith(array $permissions): User
    {
        $role = Role::findOrCreate('test_caracterizacion_'.uniqid(), 'web');

        foreach ($permissions as $permission) {
            $role->givePermissionTo(Permission::findOrCreate($permission, 'web'));
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $user = User::factory()->create(['email' => uniqid('', true).'@example.test']);
        $user->assignRole($role);

        return $user;
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    protected function syntheticPatient(array $attributes = []): History
    {
        return History::factory()->create($attributes);
    }

    /**
     * A date far in the future so FIFO turn numbers start at 1 regardless of seeded citas.
     */
    protected function isolatedDate(int $day = 15): string
    {
        return sprintf('2099-01-%02d', $day);
    }
}
