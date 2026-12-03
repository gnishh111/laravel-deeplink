<?php

namespace Prognostic\LaravelDeepLink;

use Illuminate\Support\ServiceProvider;
use Prognostic\LaravelDeepLink\Services\DeepLinkService;

class DeepLinkServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__ . '/../config/deeplink.php', 'deeplink');

        $this->app->singleton(DeepLinkService::class, fn () => new DeepLinkService());
        $this->app->alias(DeepLinkService::class, 'deeplink');
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__ . '/../database/migrations');
        $this->loadViewsFrom(__DIR__ . '/../resources/views', 'deeplink');
        $this->loadRoutesFrom(__DIR__ . '/../routes/web.php');
        $this->loadRoutesFrom(__DIR__ . '/../routes/api.php');

        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__ . '/../config/deeplink.php' => config_path('deeplink.php'),
            ], 'deeplink-config');

            $this->publishes([
                __DIR__ . '/../resources/views' => resource_path('views/vendor/deeplink'),
            ], 'deeplink-views');

            $this->publishes([
                __DIR__ . '/../database/migrations' => database_path('migrations'),
            ], 'deeplink-migrations');
        }
    }
}
