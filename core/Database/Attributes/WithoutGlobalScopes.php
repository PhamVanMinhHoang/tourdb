<?php

namespace Vietiso\Core\Database\Attributes;

use Attribute;

#[Attribute(Attribute::TARGET_METHOD)]
class WithoutGlobalScopes
{
    public readonly array $globalScopes;

    public function __construct(array $globalScopes)
    {
        $this->globalScopes = $globalScopes;
    }
}