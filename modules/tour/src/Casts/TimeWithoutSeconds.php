<?php

namespace Vietiso\Modules\Tour\Casts;

use Vietiso\Core\Database\Model\CastsAttributes;
use Vietiso\Core\Database\Model\Model;
use Vietiso\Core\Date\Date;

class TimeWithoutSeconds implements CastsAttributes
{
    public function get(Model $model, string $key, mixed $value, array $attributes): mixed
    {
        if (is_null($value)) {
            return $value;
        }

        return Date::createFromFormat("H:i:s", $value)?->format('H:i');
    }

    public function set(Model $model, string $key, mixed $value, array $attributes): mixed
    {
        return $value;
    }
}