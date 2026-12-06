<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

/**
 * Registers development-only tooling (Laravel Telescope, Laravel Debugbar).
 *
 * Both packages record SQL queries and request payloads that contain patient
 * data, so they are:
 *  - installed only as require-dev (absent after `composer install --no-dev`),
 *  - excluded from package auto-discovery (composer.json extra.laravel.dont-discover),
 *  - registered here only when APP_ENV=local, never in production or testing.
 */
class DevToolsServiceProvider extends ServiceProvider
{
    public const DEBUGBAR_PROVIDER = 'Barryvdh\Debugbar\ServiceProvider';

    public const TELESCOPE_PROVIDER = 'Laravel\Telescope\TelescopeServiceProvider';

    public function register(): void
    {
        if (! $this->shouldRegisterDevTools()) {
            return;
        }

        if (class_exists(self::DEBUGBAR_PROVIDER)) {
            $this->app->register(self::DEBUGBAR_PROVIDER);
        }

        if (class_exists(self::TELESCOPE_PROVIDER)) {
            $this->app->register(self::TELESCOPE_PROVIDER);
            $this->app->register(TelescopeServiceProvider::class);
            $this->loadMigrationsFrom(base_path('vendor/laravel/telescope/database/migrations'));
        }
    }

    public function shouldRegisterDevTools(): bool
    {
        return $this->app->environment('local');
    }
}
