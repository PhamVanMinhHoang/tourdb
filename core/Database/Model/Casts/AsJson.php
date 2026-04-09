<?php

namespace Vietiso\Core\Database\Model\Casts;

use Vietiso\Core\Database\Model\CastsAttributes;
use Vietiso\Core\Database\Model\Model;

class AsJson implements CastsAttributes
{
    public function get(Model $model, string $key, mixed $value, array $attributes): mixed
    {
        if (is_string($value) && json_validate($value)) {
            return json_decode($value);
        }

        return $value;
    }

    public function set(Model $model, string $key, mixed $value, array $attributes): mixed
    {
        return json_encode($value);
    }
}