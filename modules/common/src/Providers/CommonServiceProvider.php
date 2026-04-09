<?php

namespace Vietiso\Modules\Common\Providers;

use Vietiso\Core\Container\ServiceProvider;
use Vietiso\Core\HttpClient\Facade\Http;
use Vietiso\Modules\Common\Services\CityService;
use Vietiso\Modules\Common\Services\CityServiceInterface;
use Vietiso\Modules\Common\Services\CurrencyService;
use Vietiso\Modules\Common\Services\CurrencyServiceInterface;
use Vietiso\Modules\Common\Services\ExchangeRateService;
use Vietiso\Modules\Common\Services\ExchangeRateServiceInterface;

class CommonServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(CityServiceInterface::class, fn() => new CityService);
        $this->app->singleton(CurrencyServiceInterface::class, fn() => new CurrencyService);
        $this->app->singleton(ExchangeRateServiceInterface::class, fn() => new ExchangeRateService);
    }

    public function boot(): void
    {
        Http::macro('connect', function (string $langId = 'en') {
            return Http::baseUrl('https://connect.itourism.vn/api')
                ->withHeaders([
                    'Content-Type' => 'application/json',
                    'Accept-Language' => $langId,
                    'x-api-key' => '762f93615641162accd66ed831d8e507'
                ])
                ->withToken(env('LICENSE_KEY'));
        });
    }
}
