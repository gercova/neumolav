<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Laravel\Telescope\IncomingEntry;
use Laravel\Telescope\Telescope;
use Laravel\Telescope\TelescopeApplicationServiceProvider;

/**
 * Application side of Telescope. Registered only by DevToolsServiceProvider
 * (APP_ENV=local), so this class is never loaded in production.
 */
class TelescopeServiceProvider extends TelescopeApplicationServiceProvider
{
    public function register(): void
    {
        $this->hideSensitiveRequestDetails();

        Telescope::filter(function (IncomingEntry $entry): bool {
            return $this->app->environment('local');
        });
    }

    /**
     * Hidden even locally: the local database must only contain synthetic data,
     * but credentials and session tokens are never worth recording.
     */
    protected function hideSensitiveRequestDetails(): void
    {
        Telescope::hideRequestParameters(['_token', 'password', 'password_confirmation']);

        Telescope::hideRequestHeaders([
            'cookie',
            'set-cookie',
            'x-csrf-token',
            'x-xsrf-token',
            'authorization',
        ]);
    }

    /**
     * Outside APP_ENV=local nobody may open /telescope.
     */
    protected function gate(): void
    {
        Gate::define('viewTelescope', function (?User $user): bool {
            return false;
        });
    }
}
