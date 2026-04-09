<?php

namespace Vietiso\Core\Server\Facade;

use Vietiso\Core\Support\Facade;

class Server extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return 'server';
    }
}