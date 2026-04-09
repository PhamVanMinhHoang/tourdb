<?php

namespace Vietiso\Core\ValidatedDTO\Rules;

use Attribute;
use Vietiso\Core\ValidatedDTO\Property;
use Vietiso\Core\ValidatedDTO\Rule;

#[Attribute(Attribute::TARGET_PROPERTY)]
class Custom extends Rule
{
    public function __construct(
        protected string $method,
        protected string $message
    ) {}

    public function check(mixed &$value, array &$values, Property $property): bool
    {
        $schema = $this->getSchema();
        return $schema::{$this->method}($value, $values, $property);
    }
}