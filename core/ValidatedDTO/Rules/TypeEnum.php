<?php

namespace Vietiso\Core\ValidatedDTO\Rules;

use Attribute;
use Vietiso\Core\ValidatedDTO\Rule;
use Vietiso\Core\ValidatedDTO\Property;

#[Attribute(Attribute::TARGET_PROPERTY)]
class TypeEnum extends Rule
{
    protected string $message = 'The selected :attribute is invalid.';

    public function __construct(
        protected string $enum,
        protected array $only = [],
        protected array $except = []
    ) {
        if (!enum_exists($enum)) {
            throw new \InvalidArgumentException('Enum class not exists.');
        }

        foreach ($only as $item) {
            if (!$item instanceof $enum) {
                throw new \InvalidArgumentException('Item in only array must be instance of enum.');
            }
        }

        foreach ($except as $item) {
            if (!$item instanceof $enum) {
                throw new \InvalidArgumentException('Item in except array must be instance of enum.');
            }
        }
    }

    public function check(mixed &$value, array &$values, Property $property): bool
    {
        $enum = $this->enum;
        try {
            return $enum::tryFrom($value) !== null;
        } catch (\Throwable $th) {
            return false;
        }
    }
}