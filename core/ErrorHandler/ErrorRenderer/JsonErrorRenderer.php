<?php

namespace Vietiso\Core\ErrorHandler\ErrorRenderer;

use Vietiso\Core\Http\Response;
use Throwable;

class JsonErrorRenderer
{
    public static function render(Throwable $exception): Response
    {
        return Response::json([
            'message' => $exception->getMessage(),
            'exception' => get_class($exception),
            'file' => $exception->getFile(),
            'line' => $exception->getLine(),
            'trace' => $exception->getTrace()
        ])
        ->setStatusCode(500)
        ->setEncodingOptions(JSON_PRETTY_PRINT);
    }
}