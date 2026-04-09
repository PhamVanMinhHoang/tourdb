<?php

namespace Vietiso\Core\ValidatedDTO\Rules;

use Attribute;
use Vietiso\Core\ValidatedDTO\Rule;
use Vietiso\Core\ValidatedDTO\Property;

#[Attribute(Attribute::TARGET_PROPERTY)]
class TypeBoolean extends Rule
{
    public function __construct(protected string $message = 'The :attribute must be boolean.') {}

    public function check(mixed &$value, array &$values, Property $property): bool
    {
        if (is_null($value)) {
            return false;
        }
        return $value == 1 || $value == 0;
    }
}