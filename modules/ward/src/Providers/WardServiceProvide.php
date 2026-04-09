<?php

namespace Vietiso\Modules\Ward\Providers;

use Vietiso\Core\Container\ServiceProvider;
use Vietiso\Modules\Ward\Repositories\Implements\WardRepository;
use Vietiso\Modules\Ward\Repositories\Interfaces\WardRepositoryInterface;

class WardServiceProvide extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(WardRepositoryInterface::class, fn() => new WardRepository());
    }
}