<?php

namespace Vietiso\Modules\Booking\Providers;

use Vietiso\Core\Container\ServiceProvider;
use Vietiso\Core\HttpClient\Facade\Http;
use Vietiso\Modules\Booking\Services\BookingItemService;
use Vietiso\Modules\Booking\Services\BookingItemServiceInterface;
use Vietiso\Modules\Booking\Services\BookingService;
use Vietiso\Modules\Booking\Services\BookingServiceInterface;
use Vietiso\Modules\Booking\Services\ReportService;
use Vietiso\Modules\Booking\Services\ReportServiceInterface;
use Vietiso\Modules\Payment\PaymentInterface;
use Vietiso\Modules\Payment\Services\PaymentServiceInterface;
use Vietiso\Modules\Ticket\Services\TicketPriceServiceInterface;

class BookingProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(BookingItemServiceInterface::class, fn() => new BookingItemService);
        $this->app->singleton(BookingServiceInterface::class, fn() => new BookingService(
            $this->app->get(BookingItemServiceInterface::class),
            $this->app->get(PaymentInterface::class),
            $this->app->get(TicketPriceServiceInterface::class),
        ));
        $this->app->singleton(ReportServiceInterface::class, fn() => new ReportService(
            $this->app->get(BookingServiceInterface::class),
            $this->app->get(BookingItemServiceInterface::class),
            $this->app->get(PaymentServiceInterface::class),
        ));
    }

    public function boot(): void
    {
        Http::macro('nextpay', function () {
            return Http::baseUrl(env('NEXTPAY_URL'));
        });
    }
}
