<?php

namespace Vietiso\Core\Database\Model\Casts;

use Vietiso\Core\Database\Model\CastsAttributes;
use Vietiso\Core\Database\Model\Model;

class AsString implements CastsAttributes
{
    public function get(Model $model, string $key, mixed $value, array $attributes): mixed
    {
        return (string) $value;
    }

    public function set(Model $model, string $key, mixed $value, array $attributes): mixed
    {
        return (string) $value;
    }
}