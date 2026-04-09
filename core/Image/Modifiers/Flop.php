<?php

namespace Vietiso\Core\Image\Modifiers;

use Vietiso\Core\Image\Image;

class Flop
{
    public function handle(Image $image, \Closure $next)
    {
        $image->flop();
        return $next($image);
    }
}