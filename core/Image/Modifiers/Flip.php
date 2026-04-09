<?php

namespace Vietiso\Core\Image\Modifiers;

use Vietiso\Core\Image\Image;

class Flip
{
    public function handle(Image $image, \Closure $next)
    {
        $image->flip();
        return $next($image);
    }
}