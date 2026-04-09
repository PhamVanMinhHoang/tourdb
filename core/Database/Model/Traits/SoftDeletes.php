<?php

namespace Vietiso\Core\Database\Model\Traits;

use Vietiso\Core\Database\Attributes\Scope;
use Vietiso\Core\Database\Model\Builder;

trait SoftDeletes
{
    protected function onlyTrashed()
    {

    }

    protected function withTrashed()
    {

    }

    protected function restore(): void
    {
    }
}