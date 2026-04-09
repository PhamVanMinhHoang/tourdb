<?php

namespace Vietiso\Core\Websocket\Server;

use Vietiso\Core\Container\ServiceProvider;
use Vietiso\Core\Websocket\Server\Attributes\Route;
use Vietiso\Core\Websocket\Server\Security;

class WebsocketServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(Security::class, fn () => new Security());

        $this->app->get('module.manager')->addExtend('websocket_controllers', function (mixed $controllers) {
            $routeCollection = $this->app->get('route.collection');

            foreach ($controllers as $controller) {
                $rfController = new \ReflectionClass($controller);
                $routeAttribute = $rfController->getAttributes(Route::class);
                if (!empty($routeAttribute)) {
                    $routeAttribute = $routeAttribute[0]->newInstance();
                    $route = new \Vietiso\Core\Route\Route(['action' => [$controller]]);
                    $routeCollection->addRoute('GET', $routeAttribute->getUri(), $route);
                }
            }
        });
    }
}