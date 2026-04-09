<?php

namespace Vietiso\Core\ValidatedDTO;

use ReflectionClass;
use Vietiso\Core\ValidatedDTO\Rules\Bail;
use Vietiso\Core\ValidatedDTO\Rules\Nullable;

class Property
{
    protected bool $hasNullable;

    protected bool $hasBail;

    protected array $rules = [];

    public function __construct(
        public readonly string $name,
        array $rules = []
    ) {
        $this->setRules($rules);
    }

    public function hasNullable(): bool
    {
        return $this->hasNullable;
    }

    public function hasBail(): bool
    {
        return $this->hasBail;
    }

    public function hasRule(string $rule): bool
    {
        return isset($this->rules[$rule]);
    }

    public function getRules(): array
    {
        return $this->rules;
    }

    public function getRule(string $rule): ?Rule
    {
        return $this->rules[$rule] ?? null;
    }

    public function setRules(array $rules): void
    {
        $this->hasNullable = isset($rules[Nullable::class]);
        $this->hasBail = isset($rules[Bail::class]);
        unset($rules[Nullable::class]);
        unset($rules[Bail::class]);

        foreach ($rules as $rule) {
            $ruleName = (new ReflectionClass($rule))->getName();
            $this->rules[$ruleName] = $rule;
        }
    }
}