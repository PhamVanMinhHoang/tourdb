<?php

namespace Vietiso\Core\Http;

use Swoole\Http\Response as SwooleResponse;
use Swoole\Http\Request as SwooleRequest;
use Vietiso\Core\Server\Attributes\Event;
use Vietiso\Core\Server\AbstractServer;
use Vietiso\Core\Coroutine\Coroutine;
use Swoole\Server as SwooleServer;

class Server extends AbstractServer
{
    public function createServer(array $configs): SwooleServer
    {
        $swooleServer = new \Swoole\Http\Server(
            $configs['host'],
            $configs['port'],
            $configs['mode'],
            $configs['socket_type'],
        );
        $swooleServer->set($configs['configs']);
        return $swooleServer;
    }

    #[Event('Start')]
    public function onStart(): void
    {
        $url = config('app.url');
        \Termwind\render(<<<HTML
            <div>
                <div class="text-green">Start running on [$url]</div>
                <div class="font-bold text-yellow">Press Ctr+C to stop the server</div>
            </div>
        HTML);
    }

    #[Event('Request')]
    public function onRequest(SwooleRequest $swooleRequest, SwooleResponse $swooleResponse): void
    {
        Coroutine::defer([$this, 'terminateRequest']);
        $request = $this->app->get('request');
        $request->initRequest($swooleRequest);
        $response = $this->app->get('route.dispatcher')->handle($request);
        $response->prepare($request);
        $response->send($swooleResponse);
    }

    #[Event('WorkerStart')]
    public function onWorkerStart(): void
    {
    }

    #[Event('Task')]
    public function onTask(SwooleServer $server, int $taskId, int $workerId, array $data): void
    {
        [$task, $data] = $data;
        $task = $this->app->make($task);
        $data = $task->process($taskId, $workerId, $data);
        if (!is_null($data)) {
            $server->finish($data);
            $task->finish($taskId, $data);
        }
    }

    #[Event('ManagerStart')]
    public function onManagerStart(): void
    {
    }
}