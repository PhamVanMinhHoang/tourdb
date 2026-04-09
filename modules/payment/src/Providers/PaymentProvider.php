<?php

namespace Vietiso\Modules\Payment\Providers;

use Vietiso\Core\Container\ServiceProvider;
use Vietiso\Modules\Billing\Contracts\InvoiceServiceInterface;
use Vietiso\Modules\Booking\Services\BookingItemServiceInterface;
use Vietiso\Modules\Payment\Payment;
use Vietiso\Modules\Payment\PaymentInterface;
use Vietiso\Modules\Payment\Services\PaymentMethodService;
use Vietiso\Modules\Payment\Services\PaymentMethodServiceInterface;
use Vietiso\Modules\Payment\Services\PaymentService;
use Vietiso\Modules\Payment\Services\PaymentServiceInterface;

class PaymentProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(PaymentMethodServiceInterface::class, fn () => new PaymentMethodService);
        $this->app->singleton(PaymentInterface::class, fn () => new Payment);
        $this->app->singleton(PaymentServiceInterface::class, fn () => new PaymentService(
            $this->app->get(PaymentMethodServiceInterface::class),
            $this->app->get(InvoiceServiceInterface::class),
            $this->app->get(BookingItemServiceInterface::class),
        ));
    }
}

