<?php

namespace Vietiso\Modules\Common\Casts;

use Vietiso\Core\Database\Model\CastsAttributes;
use Vietiso\Core\Database\Model\Model;

class PriceCast implements CastsAttributes
{
    public function get(Model $model, string $key, mixed $value, array $attributes): mixed
    {
        $newValue = (int) $value;
        return $newValue == $value ? $newValue : $value;
    }

    public function set(Model $model, string $key, mixed $value, array $attributes): mixed
    {
        return $value;
    }
}