<?php

namespace Vietiso\Core\Database\Model\Casts;

use Vietiso\Core\Database\Model\CastsAttributes;
use Vietiso\Core\Database\Model\Model;
use Vietiso\Core\Date\Date;

class AsDatetime implements CastsAttributes
{
    public function get(Model $model, string $key, mixed $value, array $attributes): mixed
    {
        return Date::parse($value);
    }

    public function set(Model $model, string $key, mixed $value, array $attributes): mixed
    {
        return Date::parse($value);
    }
}