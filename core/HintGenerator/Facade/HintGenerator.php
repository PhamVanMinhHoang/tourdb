<?php

namespace Vietiso\Core\HintGenerator\Facade;

use Vietiso\Core\Support\Facade;

class HintGenerator extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return 'hint_generator';
    }
}