<?php

namespace Vietiso\Modules\Ticket\Providers;

use Vietiso\Core\Container\ServiceProvider;
use Vietiso\Modules\Ticket\Services\CounterPotentialContactService;
use Vietiso\Modules\Ticket\Services\CounterPotentialContactServiceInterface;

class CounterPotentialContactProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(CounterPotentialContactServiceInterface::class, fn() => new CounterPotentialContactService());
    }
}
