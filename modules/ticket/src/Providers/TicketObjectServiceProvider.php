<?php

namespace Vietiso\Modules\Ticket\Providers;

use Vietiso\Core\Container\ServiceProvider;
use Vietiso\Modules\Ticket\Services\TicketObjectService;
use Vietiso\Modules\Ticket\Services\TicketObjectServiceInterface;

class TicketObjectServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(TicketObjectServiceInterface::class, fn() => new TicketObjectService);
    }
}
