<?php

namespace Vietiso\Core\Route;

use FastRoute\DataGenerator\GroupCountBased;
use Vietiso\Core\Container\ServiceProvider;
use FastRoute\RouteParser\Std;
use Vietiso\Core\Module\Module;

class RoutingServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(
            'route.collection',
            fn() => new RouteCollection(
                new Std(),
                new GroupCountBased()
            )
        );

        $this->app->scoped(
            'route.dispatcher',
            fn() => new RouteDispatcher(
                $this->app->get('route.collection'),
                $this->app->get('stack_middleware'),
                $this->app->get('middleware.collection')
            )
        );

        // $this->app->singleton(
        //     'route_url_generator',
        //     fn() => new RouteUrlGenerator($this->app->get('route.collection'))
        // );
    }

    public function boot(): void
    {
        $this->app->get('module.manager')->addExtend('controllers', function (mixed $controllers, Module $module) {
            $routeCollection = $this->app->get('route.collection');
            foreach ($controllers as $controller) {
                $routeCollection->register($controller, $module);
            }
        });
    }
}