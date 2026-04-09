<?php

namespace Vietiso\Core\Server;

use Vietiso\Core\Container\ServiceProvider;

class ServerServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton('server', function () {
            $driver = config('app.swoole.default');
            $class = config("app.swoole.server.$driver.driver");
            $server = new $class($this->app, config("app.swoole.server.$driver"));
            return $server;
        });
    }
}