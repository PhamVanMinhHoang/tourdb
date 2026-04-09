<?php

namespace Vietiso\Modules\Ticket\Providers;

use Vietiso\Core\Container\ServiceProvider;
use Vietiso\Modules\Booking\Services\BookingItemServiceInterface;
use Vietiso\Modules\Booking\Services\BookingServiceInterface;
use Vietiso\Modules\Common\Services\CurrencyServiceInterface;
use Vietiso\Modules\Payment\Services\PaymentServiceInterface;
use Vietiso\Modules\Ticket\Repositories\PlaceRepositoryInterface;
use Vietiso\Modules\Ticket\Services\TicketService;
use Vietiso\Modules\Ticket\Services\TicketServiceInterface;

class TicketProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(TicketServiceInterface::class, fn() => new TicketService(
            $this->app->get(BookingServiceInterface::class),
            $this->app->get(PlaceRepositoryInterface::class),
            $this->app->get(BookingItemServiceInterface::class),
            $this->app->get(CurrencyServiceInterface::class),
            $this->app->get(PaymentServiceInterface::class),
        ));
    }
}