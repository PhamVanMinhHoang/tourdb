<?php

namespace Vietiso\Core\Server;

use Vietiso\Core\Server\Attributes\Event;
use Swoole\Server as SwooleServer;
use Vietiso\Core\Context\Context;
use ReflectionClass;
use Vietiso\Core\App;

abstract class AbstractServer
{
    protected SwooleServer $swooleServer;

    public function __construct(protected App $app, array $configs)
    {
        $this->swooleServer = $this->createServer($configs);

        $reflectionClass = new ReflectionClass($this);
        $methods = $reflectionClass->getMethods();
        foreach ($methods as $method) {
            $eventAttribute = $method->getAttributes(Event::class);
            if (!empty($eventAttribute)) {
                $event = $eventAttribute[0]->newInstance();
                $this->swooleServer->on((string) $event, [$this, $method->getName()]);
            }
        }
    }

    abstract public function createServer(array $configs): SwooleServer;

    public function start(): bool
    {
        return $this->swooleServer->start();
    }

    public function task(string $task, mixed $data, int $taskWorkerIndex = -1): int|false
    {
        return $this->swooleServer->task([$task, $data], $taskWorkerIndex);
    }

    public function taskWait(string $task, mixed $data, float $timeout = 0.5, int $taskWorkerIndex = -1): int|false
    {
        return $this->swooleServer->taskwait([$task, $data], $timeout, $taskWorkerIndex);
    }

    public function taskWaitMulti(array $tasks, float $timeout = 0.5): bool|array
    {
        return $this->swooleServer->taskWaitMulti($tasks, $timeout);
    }

    public function taskCo(array $tasks, float $timeout = 0.5): bool|array
    {
        return $this->swooleServer->taskCo($tasks, $timeout);
    }

    public function workerId(): int
    {
        return $this->swooleServer->worker_id;
    }

    public function terminateRequest(): void
    {
        $terminateRequest = $this->app->getTerminateRequest();
        if (!empty($terminateRequest)) {
            $terminateRequest($this->app);
        }
        $this->app->forgetScopedInstances();
        Context::delete();
    }

    public function __call(string $method, array $args = []): mixed
    {
        return $this->swooleServer->{$method}(...$args);
    }
}