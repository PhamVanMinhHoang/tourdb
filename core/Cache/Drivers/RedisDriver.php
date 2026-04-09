<?php

namespace Vietiso\Core\Cache\Drivers;

class RedisDriver extends AbstractDriver
{
    public function __construct(
        protected string $connection,
        protected ?string $prefix = null,
    ) {}

    
}