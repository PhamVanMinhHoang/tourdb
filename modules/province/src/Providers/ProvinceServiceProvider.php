<?php

namespace Vietiso\Modules\Province\Providers;

use Vietiso\Core\Container\ServiceProvider;
use Vietiso\Modules\Province\Repositories\Implements\ProvinceRepository;
use Vietiso\Modules\Province\Repositories\Interfaces\ProvinceRepositoryInterface;

class ProvinceServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(ProvinceRepositoryInterface::class, fn() => new ProvinceRepository() );
    }
}