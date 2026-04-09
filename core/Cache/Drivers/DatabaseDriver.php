<?php

namespace Vietiso\Core\Cache\Drivers;

use Vietiso\Core\Cache\Marshallers\MarshallerInterface;
use Vietiso\Core\Database\Connection;
use Vietiso\Core\Database\DB;
use DateInterval;
use DateTime;

class DatabaseDriver extends AbstractDriver
{
    protected static bool $booted = false;

    public function __construct(
        protected Connection $connection,
        protected string $table,
        MarshallerInterface $marshaller,
        ?string $prefix = null,
    ) {
        parent::__construct($marshaller, $prefix);
        $this->ensureDirectoryExists();
    }

    protected function ensureDirectoryExists(): void
    {
        if (static::$booted) {
            return;
        }

        $hasTable = $this->connection
            ->query()
            ->from(DB::raw('information_schema.tables'))
            ->whereRaw('table_schema = DATABASE()')
            ->where('table_name', $this->connection->getPrefix() . $this->table)
            ->exists();
        if (!$hasTable) {
            $this->createCacheTable();
        }
        static::$booted = true;
    }

    protected function createCacheTable()
    {
        $driver = $this->connection->getAttribute(\PDO::ATTR_DRIVER_NAME);
        $table = $this->connection->getPrefix() . $this->table;
        if ($driver === 'mysql') {
            return $this->connection->statement("
                create table $table (
                    `key` varchar(255) not null primary key,
                    `item` longblob not null,
                    `lifetime` integer,
                    `time` integer
                ) engine=InnoDB;
            ");
        }

        if ($driver === 'pgsql') {
            return $this->connection->statement("
                create table $table (
                    `key` varchar(255) not null primary key,
                    `item` longblob not null,
                    `lifetime` integer,
                    `time` integer
                )
            ");
        }

        if ($driver === 'sqlite') {
            return $this->connection->statement("
                create table $table (
                    `key` varchar(255) not null primary key,
                    `item` longblob not null,
                    `lifetime` integer,
                    `time` integer
                )
            ");
        }
    }

    public function get(string $key, mixed $default = null): mixed
    {
        $item = $this->connection
            ->query()
            ->table($this->table)
            ->where('key', $this->getKey($key))
            ->first();
        
        if (!empty($item)) {
            if (time() < $item['lifetime'] + $item['time']) {
                return $this->marshaller->unmarshall($item['item']);
            }
            $this->delete($key);
        }

        return $default;
    }

    public function set(string $key, mixed $value, null|int|DateInterval $ttl = null): bool
    {
        return $this->connection
            ->query()
            ->table($this->table)
            ->updateOrInsert(
                ['key' => $this->getKey($key)],
                [
                    'item' => $this->marshaller->marshall($value),
                    'lifetime' => $this->ttlToInt($ttl),
                    'time' => time(),
                ]
            );
    }

    public function delete(string $key): bool
    {
        return (bool) $this->connection
            ->query()
            ->table($this->table)
            ->where('key', $this->getKey($key))
            ->delete();
    }

    public function clear(): bool
    {
        return (bool) $this->connection
            ->query()
            ->table($this->table)
            ->truncate();
    }

    public function getMultiple(iterable $keys, mixed $default = null): iterable
    {
        $keysWithPrefix = array_map([$this, 'getKey'], iterator_to_list($keys));
        $items = $this->connection
            ->query()
            ->table($this->table)
            ->whereIn('key', $keysWithPrefix)
            ->get();
        
        $items = $items->map(function ($item) {
            $item['key'] = chop($item['key'], $this->prefix);
            return $item;
        });

        $results = [];
        foreach ($keys as $key) {
            $results[$key] = $default;
        }

        foreach ($items as $item) {
            $key = $item['key'];
            if (!isset($results[$key])) {
                continue;
            }

            if (time() > $item['lifetime'] + $item['time']) {
                $results[$key] = $this->marshaller->unmarshall($item['item']);
            }
            $this->delete($key);
        }
        return $results;
    }

    public function setMultiple(iterable $values, null|int|\DateInterval $ttl = null): bool
    {
        return $this->connection->transaction(function () use (&$values, $ttl) {
            foreach ($values as $key => $value) {
                $this->set($key, $value, $ttl);
            }
            return true;
        });
    }

    public function deleteMultiple(iterable $keys): bool
    {
        $keys = array_map([$this, 'getKey'], iterator_to_list($keys));
        return (bool) $this->connection
            ->query()
            ->table($this->table)
            ->whereIn('key', $keys)
            ->delete();
    }

    public function has(string $key): bool
    {
        return (bool) $this->connection
            ->query()
            ->table($this->table)
            ->where('key', $this->getKey($key))
            ->exists();
    }
}
