<?php

namespace Vietiso\Modules\Gallery\Providers;

use Vietiso\Core\Container\ServiceProvider;
use Vietiso\Modules\Gallery\Services\GalleryService;
use Vietiso\Modules\Gallery\Services\GalleryServiceInterface;

class GalleryServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(GalleryServiceInterface::class, fn() => new GalleryService);
    }
}
