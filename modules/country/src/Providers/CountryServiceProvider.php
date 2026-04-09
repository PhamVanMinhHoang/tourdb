<?php

namespace Vietiso\Modules\Country\Providers;

use Vietiso\Core\Container\ServiceProvider;
use Vietiso\Modules\Country\Repositories\Implements\CountryRepository;
use Vietiso\Modules\Country\Repositories\Interfaces\CountryRepositoryInterface;

class CountryServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(
            CountryRepositoryInterface::class, fn() => new CountryRepository()
        );
    }
}