<?php

namespace Vietiso\Core\Support;

interface Queryable extends \Stringable
{
    public function getBindings(): array;

    public function toSql(): string;
}