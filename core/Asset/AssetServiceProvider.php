<?php

namespace Vietiso\Core\Asset;

use Vietiso\Core\Container\ServiceProvider;

class AssetServiceProvider extends ServiceProvider
{
    public function register(): void
    {
    }

    public function boot(): void
    {
        $this->app->get('route.collection')->register(AssetController::class);
    }
}