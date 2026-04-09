<?php

namespace Vietiso\Modules\Ticket\Providers;

use Vietiso\Core\Container\ServiceProvider;
use Vietiso\Modules\Ticket\Services\TicketPriceService;
use Vietiso\Modules\Ticket\Services\TicketPriceServiceInterface;

class TicketPriceServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(TicketPriceServiceInterface::class, fn() => new TicketPriceService);
    }
}
