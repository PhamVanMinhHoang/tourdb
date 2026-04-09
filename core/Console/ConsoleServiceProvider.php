<?php

namespace Vietiso\Core\Console;

use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Vietiso\Core\Container\ServiceProvider;
use Vietiso\Core\Module\Module;

class ConsoleServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton('console.input', fn() => new Input());
        $this->app->alias('console.input', InputInterface::class);

        $this->app->singleton('console.output', fn() => new Output());
        $this->app->alias('console.output', OutputInterface::class);

        $this->app->singleton(
            'console',
            fn() => new Application(
                $this->app,
                $this->app->get('console.input'),
                $this->app->get('console.output'),
            )
        );
    }

    public function boot(): void
    {
        $this->app->get('module.manager')->addExtend('commands', function (mixed $commands, Module $module) {
            $console = $this->app->get('console');
            foreach ($commands as $command) {
                $console->add($this->app->make($command));
            }
        });
    }
}