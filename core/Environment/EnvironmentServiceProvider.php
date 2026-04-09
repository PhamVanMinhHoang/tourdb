<?php

namespace Vietiso\Core\Environment;

use Vietiso\Core\App;
use Vietiso\Core\Container\ServiceProvider;

class EnvironmentServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton('env', fn () => Environment::createMutable(
            $this->app->getBasePath(),
            App::environmentFile(),
        ));
    }

    public function boot(): void
    {
        $this->app->get('env')->load();
    }
}