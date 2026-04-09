<?php

namespace Vietiso\Core\Database\Model\Relations;

use Vietiso\Core\Database\Model\Builder;
use Vietiso\Core\Database\Model\Model;

class BelongsTo extends Relation
{
    public function __construct(
        protected Builder $builder,
        protected Model $relatedModel,
        protected string $foreignKey,
        protected string $primaryKey
    )
    {
    }
}