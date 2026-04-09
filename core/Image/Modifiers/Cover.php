<?php

namespace Vietiso\Core\Image\Modifiers;

use Vietiso\Core\Image\Image;

class Cover
{
    public function __construct(protected float $width, protected float $height) {}

    public function handle(Image $image, \Closure $next)
    {
        $image->cover($this->width, $this->height);
        return $next($image);
    }
}