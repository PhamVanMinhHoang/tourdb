<?php

namespace Vietiso\Core\Module;

use Vietiso\Core\Container\ServiceProvider;

class ModuleServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton('module.manager', fn () => new ModuleManager());
        $this->app->alias('module.manager', ModuleManager::class);

        $this->app->singleton('module.installer', fn() => new ModuleInstaller(
            $this->app->get('module.manager'),
            $this->app->get('service_provider_manager')
        ));
        $this->app->alias('module.installer', ModuleInstaller::class);
    }

    public function boot(): void
    {
        $this->app->get('module.installer')->install();
    }
}