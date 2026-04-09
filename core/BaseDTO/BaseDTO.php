<?php

namespace Vietiso\Core\BaseDTO;

use Vietiso\Core\Support\Arrayable;
use IteratorAggregate;
use ArrayIterator;
use JsonSerializable;
use Traversable;
use Vietiso\Core\Database\Model\Model;
use Vietiso\Core\Support\Str;

class BaseDTO implements IteratorAggregate, Arrayable, JsonSerializable
{
    public function __construct(array $fields = [])
    {
        foreach ($fields as $key => $value) {
            if (property_exists($this, $key)) {
                $this->$key = $value;
            }
        }
    }

    public static function fromArray(array $fields): static
    {
        return new static($fields);
    }

    public static function fromJson(string $json): static
    {
        if (Str::isJson($json)) {
            $json = json_decode($json, true);
            return self::fromArray($json);
        }

        throw new \InvalidArgumentException('JSON string is invalid');
    }

    public function all(): array
    {
        return $this->toArray();
    }

    public function toArray(): array
    {
        $array = get_object_vars($this);
        foreach ($array as $key => $value) {
            unset($array[$key]);
            $array[$key] = $value;
        }
        return $array;
    }

    public function toJson(): string
    {
        return json_encode($this->toArray());
    }

    public function toModel(string $model): Model
    {
        if (is_a($model, Model::class)) {
            return (new Model())->setAttributes($this->toArray());
        }

        throw new \InvalidArgumentException('Model class is invalid');
    }

    public function getIterator(): Traversable
    {
        return new ArrayIterator($this->toArray());
    }

    public function jsonSerialize(): array
    {
        return $this->toArray();
    }
}