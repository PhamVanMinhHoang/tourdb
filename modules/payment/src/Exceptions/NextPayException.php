<?php

namespace Vietiso\Modules\Payment\Exceptions;

class NextPayException extends \Exception
{
    public function __construct(string $message, int $code = 0)
    {
        parent::__construct($message, $code);
    }
}