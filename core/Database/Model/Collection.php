<?php

namespace Vietiso\Core\Database\Model;

use Vietiso\Core\Collection\Collection as BaseCollection;

class Collection extends BaseCollection
{
    public function toQuery(): Builder
    {
        /**
         * @var Model
         */
        $model = $this->first();
        if (!$model) {
            throw new \LogicException('Unable to create query for empty collection.');
        }

        return $model->newModelQuery()->whereIn(
            $model->getKeyName(),
            array_map(fn ($model) => $model->getKey(), $this->items)
        );
    }

    public function append(mixed $fields): static
    {
        $this->each(function (Model $model) use ($fields) {
            $model->append($fields);
        });

        return $this;
    }

    // public function diff(iterable ...$items): static
    // {
    //     return $this;
    // }
}