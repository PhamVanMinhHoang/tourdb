<?php

namespace Vietiso\Modules\Payment\Providers;

use Vietiso\Core\Container\ServiceProvider;
use Vietiso\Modules\Payment\Services\OnepayService;
use Vietiso\Modules\Payment\Services\OnepayServiceInterface;

class OnepayProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(OnepayServiceInterface::class, fn() => new OnepayService);
    }
}
