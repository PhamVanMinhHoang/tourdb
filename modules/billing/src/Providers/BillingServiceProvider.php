<?php

namespace Vietiso\Modules\Billing\Providers;

use Vietiso\Core\Container\ServiceProvider;
use Vietiso\Modules\Billing\Contracts\InvoiceBuilderInterface;
use Vietiso\Modules\Billing\Contracts\InvoiceIssuerClientInterface;
use Vietiso\Modules\Billing\Contracts\InvoiceServiceInterface;
use Vietiso\Modules\Billing\Repositories\Contracts\InvoiceRepositoryInterface;
use Vietiso\Modules\Billing\Repositories\Implements\InvoiceRepository;
use Vietiso\Modules\Billing\Service\Misa\InvoiceBuilder;
use Vietiso\Modules\Billing\Service\Misa\InvoiceIssuerClient;
use Vietiso\Modules\Billing\Service\InvoiceService;
use Vietiso\Modules\Booking\Services\BookingItemServiceInterface;
use Vietiso\Modules\Booking\Services\BookingServiceInterface;
use Vietiso\Modules\Ticket\Services\Contracts\PlaceServiceInterface;

class BillingServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Đăng ký các dịch vụ liên quan đến hóa đơn/vé điện tử tại đây

        $this->app->singleton(InvoiceIssuerClientInterface::class, fn() => new InvoiceIssuerClient());
        $this->app->singleton(InvoiceBuilderInterface::class, fn() => new InvoiceBuilder());
        $this->app->singleton(InvoiceRepositoryInterface::class, fn() => new InvoiceRepository());

        $this->app->singleton(InvoiceServiceInterface::class, fn() => new InvoiceService(
            $this->app->get(InvoiceIssuerClientInterface::class),
            $this->app->get(InvoiceBuilderInterface::class),
            $this->app->get(BookingServiceInterface::class),
            $this->app->get(BookingItemServiceInterface::class),
            $this->app->get(InvoiceRepositoryInterface::class),
            $this->app->get(PlaceServiceInterface::class),
        ));
    }
}