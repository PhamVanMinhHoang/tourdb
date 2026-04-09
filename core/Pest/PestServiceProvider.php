<?php

namespace Vietiso\Core\Pest;

use Vietiso\Core\Container\ServiceProvider;
use Vietiso\Core\Pest\Commands\TestCommand;

class PestServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->app->get('console')->add($this->app->make(TestCommand::class));
    }
}