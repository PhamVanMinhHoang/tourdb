<?php

namespace Vietiso\Core\Database;

use Vietiso\Core\Pool\ConnectionFactoryInterface;

class ConnectionFactory implements ConnectionFactoryInterface
{
    public function __construct(protected array $config) {}

    public function create(): object
    {
        return new Connection($this->config);
    }

    public function destroy(object $client): void
    {
        $client->disconnect();
    }

    public function ping(object $client): bool
    {
        return $client->ping();
    }

    public function reset(object $client): void
    {
        if ($client->inTransaction()) {
            $client->rollBack();
        }
    }

    public function getLastQueryTime(object $client): int
    {
        return $client->getLastQueryTime();
    }
}
