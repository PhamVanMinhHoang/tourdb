<?php

namespace Vietiso\Core\Database;

use Vietiso\Core\Database\Exception\ConnectionNotFoundException;
use Vietiso\Core\Coroutine\Coroutine;
use Vietiso\Core\Pool\PoolInterface;
use Vietiso\Core\Pool\Pool;

class ConnectionManager implements ConnectionManagerInterface
{
    /** @var ConnectionInterface[] */
    protected array $connections = [];

    protected array $configs = [];

    protected ?string $defaultConnection = null;

    /** @var PoolInterface[] */
    protected array $pools = [];

    public function addConnection(string $name, array $config): void
    {
        $this->configs[$name] = $config;
    }

    public function getConnection(?string $name = null): ConnectionInterface
    {
        $name = is_null($name) ? $this->defaultConnection : $name;
        $config = $this->getConfig($name);
        if (
            !empty($config['pool_options'])
            && !$this->hasConnectionInCouroutine($name)
        ) {
            $connection = $this->getConnectionInPool($name);
            $this->setConnectionInCouroutine($name, $connection);
            return $connection;
        }

        return $this->getConnectionInCouroutine($name);
    }

    public function getConfig(?string $name = null): ?array
    {
        $name = is_null($name) ? $this->defaultConnection : $name;
        return $this->configs[$name] ?? null;
    }

    public function setDefaultConnection(string $defaultConnection): static
    {
        $this->defaultConnection = $defaultConnection;
        return $this;
    }

    public function getDefaultConnection(): ?string
    {
        return $this->defaultConnection;
    }

    public function disconnect(): void
    {
        $cid = Coroutine::id();
        if (!empty($this->connections[$cid])) {
            foreach ($this->connections[$cid] as $connection) {
                $connection->disconnect();
            }
            unset($this->connections[$cid]);
        }
    }

    public function release(): void
    {
        $cid = Coroutine::id();
        if (!empty($this->connections[$cid])) {
            foreach ($this->connections[$cid] as $name => $connection) {
                $this->pools[$name]->release($connection);
            }
            unset($this->connections[$cid]);
        }
    }

    protected function getConnectionInPool(string $name): ConnectionInterface
    {
        if (empty($this->pools[$name])) {
            $config = $this->getConfig($name);
            $poolFactory = new ConnectionFactory($config);
            $this->pools[$name] = new Pool($poolFactory, $config['pool_options']);
        }
        
        $connection = $this->pools[$name]->get();
        Coroutine::defer([$this, 'release']);
        return $connection;
    }

    protected function hasConnectionInCouroutine(string $name): bool
    {
        return isset($this->connections[Coroutine::id()][$name]);
    }

    protected function setConnectionInCouroutine(string $name, ConnectionInterface $connection): void
    {
        $this->connections[Coroutine::id()][$name] = $connection;
    }

    protected function getConnectionInCouroutine(string $name): ConnectionInterface
    {
        if ($this->hasConnectionInCouroutine($name)) {
            return $this->connections[Coroutine::id()][$name];
        }

        if (isset($this->configs[$name])) {
            $connection = new Connection($this->configs[$name]);
            $this->setConnectionInCouroutine($name, $connection);
            Coroutine::defer([$this, 'disconnect']);
            return $connection;
        }

        throw new ConnectionNotFoundException("Database connection configuration for '$name' not found.");
    }
}