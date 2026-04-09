<?php

namespace Vietiso\Core\Image\Modifiers;

use Vietiso\Core\Image\Image;

class Greyscale
{
    public function handle(Image $image, \Closure $next)
    {
        $image->greyscale();
        return $next($image);
    }
}