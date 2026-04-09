<?php

namespace Vietiso\Core\Pool;

use Vietiso\Core\Coroutine\Channel;
use Vietiso\Core\Coroutine\Timer;
use Vietiso\Core\Log\Log;
use RuntimeException;

class Pool implements PoolInterface
{
    protected Channel $channel;

    protected int $currentConnections = 0;

    protected int $timerId = 0;
    
    public function __construct(
        protected ConnectionFactoryInterface $factory,
        protected PoolOptionInterface $option
    )
    {
        $this->channel = new Channel($option->getMaxConnections());
        $this->heartbeat();
    }

    public function get(): object
    {
        return $this->getConnection();
    }

    public function release(object $connection): void
    {
        $this->factory->reset($connection);
        $this->channel->push($connection);
    }

    public function getConnectionsInChannel(): int
    {
        return $this->channel->length();
    }

    public function getCurrentConnections(): int
    {
        return $this->currentConnections;
    }

    public function flush(): void
    {
        $num = $this->getConnectionsInChannel();

        if ($num > 0) {
            while ($this->currentConnections > $this->option->getMinConnections() && $conn = $this->channel->pop(0.001)) {
                try {
                    $conn->close();
                } catch (\Throwable $exception) {
                    Log::error((string) $exception);
                } finally {
                    --$this->currentConnections;
                    --$num;
                }

                if ($num <= 0) {
                    // Ignore connections queued during flushing.
                    break;
                }
            }
        }
    }

    /**
     * Kiểm tra và làm mới connection nếu cần.
     */
    protected function heartbeat(): void
    {
        if ($this->option->getHeartbeat() > 0) {
            $this->timerId = Timer::interval(function () {
                $connections = $this->getConnectionsInChannel();
                for ($i = 0; $i < $connections; $i++) {
                    $connection = $this->channel->pop(0.001);
                    if (!is_object($connection)) {
                        break;
                    }

                    try {
                        if (
                            $this->factory->getLastQueryTime($connection) > $this->option->getMaxIdleTime()
                            || !$this->factory->ping($connection)
                        ) {
                            $this->factory->destroy($connection);
                            --$this->currentConnections;
                        } else {
                            $this->channel->push($connection, 0.001);
                        }
                    } catch (\Throwable $th) {
                        Log::error($th);
                    }
                }

                try {
                    while ($this->currentConnections < $this->option->getMinConnections()) {
                        $connection = $this->factory->create();
                        ++$this->currentConnections;
                        $this->channel->push($connection, 0.001);
                    }
                } catch (\Throwable $th) {
                    Log::error($th);
                }
            }, $this->option->getHeartbeat() * 1000);
        }
    }

    protected function getConnection(): object
    {
        $num = $this->getConnectionsInChannel();

        try {
            if ($num === 0 && $this->currentConnections < $this->option->getMaxConnections()) {
                ++$this->currentConnections;
                return $this->factory->create();
            }
        } catch (\Throwable $throwable) {
            --$this->currentConnections;
            throw $throwable;
        }

        $connection = $this->channel->pop($this->option->getWaitTimeout());
        if ($connection === false) {
            throw new RuntimeException('Connection pool exhausted. Cannot establish new connection before wait_timeout.');
        }
        return $connection;
    }

    public function __destruct()
    {
        if ($this->timerId) {
            Timer::clear($this->timerId);
        }
    }
}