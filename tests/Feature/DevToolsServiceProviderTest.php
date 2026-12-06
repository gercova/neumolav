<?php

namespace Tests\Feature;

use App\Providers\DevToolsServiceProvider;
use Tests\TestCase;

/**
 * Telescope and Debugbar record SQL with patient data: they must never be
 * active outside APP_ENV=local, and even there only on explicit opt-in.
 */
class DevToolsServiceProviderTest extends TestCase
{
    public function test_dev_tools_are_not_loaded_while_testing(): void
    {
        $this->assertFalse($this->app->providerIsLoaded(DevToolsServiceProvider::TELESCOPE_PROVIDER));
        $this->assertFalse($this->app->providerIsLoaded(DevToolsServiceProvider::DEBUGBAR_PROVIDER));
    }

    public function test_dev_tools_are_not_registered_in_production(): void
    {
        $this->app['env'] = 'production';
        $provider = new DevToolsServiceProvider($this->app);

        $provider->register();

        $this->assertFalse($provider->shouldRegisterDevTools());
        $this->assertFalse($this->app->providerIsLoaded(DevToolsServiceProvider::TELESCOPE_PROVIDER));
        $this->assertFalse($this->app->providerIsLoaded(DevToolsServiceProvider::DEBUGBAR_PROVIDER));
    }

    public function test_dev_tools_are_only_eligible_in_local(): void
    {
        foreach (['production', 'staging', 'testing'] as $environment) {
            $this->app['env'] = $environment;
            $this->assertFalse((new DevToolsServiceProvider($this->app))->shouldRegisterDevTools(), $environment);
        }

        $this->app['env'] = 'local';
        $this->assertTrue((new DevToolsServiceProvider($this->app))->shouldRegisterDevTools());
    }

    public function test_recorders_are_off_by_default(): void
    {
        $telescope = require config_path('telescope.php');
        $debugbar = require config_path('debugbar.php');

        $this->assertFalse((bool) $telescope['enabled']);
        $this->assertFalse((bool) $debugbar['enabled']);
    }

    public function test_packages_are_dev_only_and_excluded_from_auto_discovery(): void
    {
        $composer = json_decode((string) file_get_contents(base_path('composer.json')), true);

        foreach (['barryvdh/laravel-debugbar', 'laravel/telescope'] as $package) {
            $this->assertArrayHasKey($package, $composer['require-dev']);
            $this->assertArrayNotHasKey($package, $composer['require']);
            $this->assertContains($package, $composer['extra']['laravel']['dont-discover']);
        }
    }

    public function test_expert_system_flag_is_off_by_default(): void
    {
        $config = require config_path('expert_system.php');

        $this->assertFalse($config['enabled']);
        $this->assertFalse(config('expert_system.enabled'));
    }
}
