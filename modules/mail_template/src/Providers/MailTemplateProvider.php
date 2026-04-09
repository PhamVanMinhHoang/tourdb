<?php

namespace Vietiso\Modules\MailTemplate\Providers;

use Vietiso\Core\Container\ServiceProvider;
use Vietiso\Modules\Booking\Services\BookingServiceInterface;
use Vietiso\Modules\Common\Services\CurrencyServiceInterface;
use Vietiso\Modules\MailTemplate\Services\MailTemplateService;
use Vietiso\Modules\MailTemplate\Services\MailTemplateServiceInterface;

class MailTemplateProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(MailTemplateServiceInterface::class, fn() => new MailTemplateService(
            $this->app->get(BookingServiceInterface::class),
            $this->app->get(CurrencyServiceInterface::class),
        ));
    }
}
