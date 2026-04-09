<?php

namespace Vietiso\Modules\Common\Casts;

use Vietiso\Core\Database\Model\CastsAttributes;
use Vietiso\Core\Database\Model\Model;
use Vietiso\Core\Filesystem\Facade\Filesystem;

class ImageCast implements CastsAttributes
{
    public function get(Model $model, string $key, mixed $value, array $attributes): mixed
    {
        return !empty($value) ? Filesystem::publicUrl($value) : $value;
    }

    public function set(Model $model, string $key, mixed $value, array $attributes): mixed
    {
        return !empty($value) ? str_replace(Filesystem::publicUrl(''), '', $value) : $value;
    }
}