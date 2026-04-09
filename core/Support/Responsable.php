<?php

namespace Vietiso\Core\Support;

use Vietiso\Core\Http\Response;

interface Responsable
{
    public function toResponse(): Response;
}