<?php

namespace Vietiso\Core\ValidatedDTO;

use Vietiso\Core\ValidatedDTO\Rules\TypeAssociativeArray;
use Vietiso\Core\ValidatedDTO\Rules\TypeList;

class Validator
{
    protected array $schemas = [];

    public function compile(string $schema): void
    {
        $properties = [];
        $reflectionClass = new \ReflectionClass($schema);
        $reflectionProperties = $reflectionClass->getProperties();
        foreach ($reflectionProperties as $reflectionProperty) {
            $propertyName = $reflectionProperty->getName();

            $rules = $reflectionProperty->getAttributes(Rule::class, \ReflectionAttribute::IS_INSTANCEOF);
            $property = new Property($propertyName);
            if (!empty($rules)) {
                foreach ($rules as $index => $rule) {
                    $rules[$rule->getName()] = $rule->newInstance();
                    $rules[$rule->getName()]->setValidator($this);
                    $rules[$rule->getName()]->setSchema($schema);
                    unset($rules[$index]);
                }

                $property->setRules($rules);
            }
            $properties[] = $property;
        }
        $this->schemas[$schema] = $properties;
    }

    public function has(string $schema): bool
    {
        return isset($this->schemas[$schema]);
    }

    public function validate(string $schema, array $values): ValidatedDTO
    {
        $errors = [];
        $properties = $this->schemas[$schema];
        $dto = new $schema();
        foreach ($properties as $property) {
            $value = $values[$property->name] ?? null;
            if ($property->hasNullable() && is_null($value)) {
                continue;
            }

            foreach ($property->getRules() as $ruleName => $rule) {
                if (!$rule->check($value, $values, $property, $errors)) {
                    $errors[$property->name][] = $rule->message($value, $property->name);
                    if ($property->hasBail()) {
                        break;
                    }

                    continue;
                }

                if ($ruleName === TypeList::class && !empty($rule->ruleOrSchema)) {
                    foreach ($value as &$item) {
                        $item = $this->validate($rule->ruleOrSchema, $item);
                    }
                    unset($item);
                    continue;
                }

                if ($ruleName === TypeAssociativeArray::class && !empty($rule->schemaValidate)) {
                    $value = $this->validate($rule->schemaValidate, $value);
                }
            }

            $dto->{$property->name} = $value;
        }

        if (empty($errors)) {
            return $dto;
        }

        throw new ValidationException('The given data was invalid.', $schema, $errors);
    }
}