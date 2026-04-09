<?php

namespace Vietiso\Core\Filesystem;

use Vietiso\Core\Container\ServiceProvider;

class FilesystemServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton('filesystem', fn () => new FilesystemManager);
        $this->app->alias('filesystem', FilesystemInterface::class);
    }
}