<?php

namespace Vietiso\Core\Websocket\Server\Events;

use Swoole\WebSocket\Server;
use Vietiso\Core\Http\Request;

interface OnOpenInterface
{
    public function onOpen(Server $server, Request $request): void;
}