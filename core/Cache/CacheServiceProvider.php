<?php

namespace Vietiso\Core\Cache;

use Vietiso\Core\Cache\CacheManager;
use Vietiso\Core\Container\ServiceProvider;

class CacheServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton('cache', fn () => new CacheManager($this->app));
    }
}