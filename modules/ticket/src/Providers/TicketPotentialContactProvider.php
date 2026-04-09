<?php

namespace Vietiso\Modules\Ticket\Providers;

use Vietiso\Core\Container\ServiceProvider;
use Vietiso\Modules\Ticket\Services\TicketPotentialContactService;
use Vietiso\Modules\Ticket\Services\TicketPotentialContactServiceInterface;

class TicketPotentialContactProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(TicketPotentialContactServiceInterface::class, fn() => new TicketPotentialContactService());
    }
}
