<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Hardening: UserSeeder must not ship the shared default password "123456789".
 */
class UserSeederPasswordTest extends TestCase
{
    use DatabaseTransactions;

    private const SEEDED_EMAILS = [
        'gcotrinav@neumotar.com',
        'waroc@neumotar.com',
        'bbardalesp@neumotar.com',
        'gdanielachveze@neumotar.com',
    ];

    public function test_seeded_users_get_unique_random_passwords(): void
    {
        $this->freeSeededIdentities();

        (new UserSeeder)->run();

        $users = User::query()->whereIn('email', self::SEEDED_EMAILS)->get();
        $this->assertCount(4, $users);

        foreach ($users as $user) {
            $this->assertFalse(Hash::check('123456789', $user->password), $user->email);
            $this->assertFalse(Hash::check('password', $user->password), $user->email);
        }
        $this->assertCount(4, $users->pluck('password')->unique());
    }

    public function test_random_password_is_long_and_not_repeated(): void
    {
        $seeder = new UserSeeder;
        $passwords = collect(range(1, 20))->map(fn (): string => $seeder->randomPassword());

        $this->assertCount(20, $passwords->unique());
        $passwords->each(function (string $password): void {
            $this->assertSame(16, strlen($password));
            $this->assertMatchesRegularExpression('/^[A-Za-z0-9]+$/', $password);
        });
    }

    /**
     * neumotar_local already contains these users (DatabaseSeeder); rename them
     * inside the test transaction so the seeder can insert fresh rows.
     */
    private function freeSeededIdentities(): void
    {
        User::query()->withTrashed()->whereIn('email', self::SEEDED_EMAILS)->get()
            ->each(function (User $user): void {
                $user->forceFill([
                    'email' => 'renombrado.'.$user->id.'@example.test',
                    'username' => 'renombrado_'.$user->id,
                ])->saveQuietly();
            });
    }
}
