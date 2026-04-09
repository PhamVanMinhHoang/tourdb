<?php

namespace Vietiso\Modules\Ticket\Providers;

use Vietiso\Core\Container\ServiceProvider;
use Vietiso\Modules\Ticket\Repositories\PlaceRepository;
use Vietiso\Modules\Ticket\Repositories\PlaceRepositoryInterface;
use Vietiso\Modules\Ticket\Services\Contracts\PlaceServiceInterface;
use Vietiso\Modules\Ticket\Services\Implements\PlaceService;
use Vietiso\Modules\Booking\Services\BookingItemServiceInterface;

class PlaceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(PlaceRepositoryInterface::class, fn() => new PlaceRepository());

        $this->app->singleton(PlaceServiceInterface::class, fn() => new PlaceService(
            $this->app->get(PlaceRepositoryInterface::class),
            $this->app->get(BookingItemServiceInterface::class)
        ));
    }
}