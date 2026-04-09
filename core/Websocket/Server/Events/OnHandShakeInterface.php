<?php

namespace Vietiso\Core\Websocket\Server\Events;

use Vietiso\Core\Http\Request;

interface OnHandShakeInterface
{
    public function onHandShake(Request $request): bool;
}