<?php

namespace Vietiso\Modules\Ticket\Providers;

use Vietiso\Core\Container\ServiceProvider;
use Vietiso\Modules\Ticket\Services\PlaceObjectService;
use Vietiso\Modules\Ticket\Services\PlaceObjectServiceInterface;

class PlaceObjectServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(PlaceObjectServiceInterface::class, fn() => new PlaceObjectService);
    }
}
