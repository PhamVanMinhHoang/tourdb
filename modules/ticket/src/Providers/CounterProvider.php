<?php

namespace Vietiso\Modules\Ticket\Providers;

use Vietiso\Core\Container\ServiceProvider;
use Vietiso\Modules\Ticket\Services\CounterService;
use Vietiso\Modules\Ticket\Services\CounterServiceInterface;

class CounterProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(CounterServiceInterface::class, fn() => new CounterService());
    }
}
