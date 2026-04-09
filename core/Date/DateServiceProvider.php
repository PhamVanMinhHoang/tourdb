<?php

namespace Vietiso\Core\Date;

use Vietiso\Core\Container\ServiceProvider;

class DateServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        date_default_timezone_set(config('app.timezone'));
    }
}