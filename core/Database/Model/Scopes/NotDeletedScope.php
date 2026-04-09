<?php

namespace Vietiso\Core\Database\Model\Scopes;

use Vietiso\Core\Database\Model\Builder;
use Vietiso\Core\Database\Model\Model;
use Vietiso\Core\Database\Scope;

class NotDeletedScope implements Scope
{
    public function apply(Builder $builder, Model $model): void
    {
        $builder->whereNull('deleted_at');
    }
}
