<?php

declare(strict_types=1);

namespace SaasHub\ContentConnector\Providers;

use Illuminate\Support\ServiceProvider;
use SaasHub\ContentConnector\Services\AssetProxyService;
use SaasHub\ContentConnector\Services\PayloadTransformerService;

class ContentConnectorServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(
            __DIR__.'/../../config/content-connector.php', 'content-connector'
        );

        $this->app->singleton(AssetProxyService::class, function () {
            return new AssetProxyService();
        });

        $this->app->singleton(PayloadTransformerService::class, function ($app) {
            return new PayloadTransformerService(
                $app->make(AssetProxyService::class)
            );
        });
    } 

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->bootForConsole();
        }

        $this->loadViewsFrom(__DIR__.'/../../resources/views', 'content-connector');
        $this->loadMigrationsFrom(__DIR__.'/../../database/migrations');
        
        // Load both route files
        $this->loadRoutesFrom(__DIR__.'/../../routes/web.php');
        $this->loadRoutesFrom(__DIR__.'/../../routes/api.php');
    }

    protected function bootForConsole(): void
    {
        $this->publishes([
            __DIR__.'/../../config/content-connector.php' => config_path('content-connector.php'),
        ], 'content-connector-config');

        $this->publishes([
            __DIR__.'/../../resources/views' => base_path('resources/views/vendor/content-connector'),
        ], 'content-connector-views');
    }
}