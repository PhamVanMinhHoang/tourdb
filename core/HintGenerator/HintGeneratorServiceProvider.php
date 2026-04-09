<?php

namespace Vietiso\Core\HintGenerator;

use Vietiso\Core\Container\ServiceProvider;

class HintGeneratorServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton('hint_generator', function () {
            
        });
    }
}