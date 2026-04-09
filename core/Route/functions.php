<?php

use Vietiso\Core\App;

function route(string $name, array $params = [], bool $absolute = true): ?string
{
    return App::service('route.collection')->getUrl($name, $params, $absolute);
}

// function url(?string $path = null, $parameters = []): string
// {
//     return App::baseUrl() . ($path ? '/' . $path : '');
// }