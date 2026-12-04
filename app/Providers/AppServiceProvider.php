<?php

namespace App\Providers;

use App\Contracts\RadiologyAiClientInterface;
use App\Models\Enterprise;
use App\Models\Post;
use App\Models\Radiografia;
use App\Observers\RadiografiaObserver;
use App\Services\Radiology\GuzzleRadiologyAiClient;
use App\Services\Radiology\MockRadiologyAiClient;
use Carbon\Carbon;
use GuzzleHttp\Client;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->registerRadiologyBindings();
    }

    public function boot(): void
    {
        if (config('radiology.enabled')) {
            Radiografia::observe(RadiografiaObserver::class);
        }

        setlocale(LC_TIME, 'es_ES.utf8', 'es_ES', 'es');
        // Usar un View Composer para compartir variables
        View::composer('layouts.app', function ($view) {
            $enterprise = Enterprise::findOrFail(1);
            $view->with(['enterprise' => $enterprise]);
        });

        View::composer('homepage.app', function ($view) {
            $enterprise = Enterprise::findOrFail(1);
            $recentPost = Post::where('id', '<>', 21)->orderBy('id', 'desc')->limit(2)->get();
            $view->with(['enterprise' => $enterprise, 'recentPost' => $recentPost]);
        });

        Carbon::setLocale('es'); // Español global
    }

    private function registerRadiologyBindings(): void
    {
        $this->app->bind(RadiologyAiClientInterface::class, function (): RadiologyAiClientInterface {
            if (config('radiology.driver') === 'mock') {
                return new MockRadiologyAiClient;
            }

            return new GuzzleRadiologyAiClient(
                new Client([
                    'base_uri' => rtrim((string) config('radiology.service_url'), '/'),
                    'timeout' => (int) config('radiology.timeout'),
                    'connect_timeout' => (int) config('radiology.connect_timeout'),
                    'http_errors' => true,
                ]),
                (string) config('radiology.service_secret'),
            );
        });
    }
}
