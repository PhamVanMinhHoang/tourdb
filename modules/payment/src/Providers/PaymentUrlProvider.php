<?php

namespace Vietiso\Modules\Payment\Providers;

use Vietiso\Core\Container\ServiceProvider;
use Vietiso\Modules\Payment\Services\PaymentUrlService;
use Vietiso\Modules\Payment\Services\PaymentUrlServiceInterface;

class PaymentUrlProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(PaymentUrlServiceInterface::class, fn() => new PaymentUrlService);
    }
}
