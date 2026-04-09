<?php

namespace Vietiso\Core\Cache;

use Vietiso\Core\Database\ConnectionManagerInterface;
use Vietiso\Core\Container\ContainerInterface;
use Vietiso\Core\Cache\Drivers\DatabaseDriver;
use Vietiso\Core\Config\RepositoryInterface;
use Vietiso\Core\Support\Manager;
use Carbon\Traits\Macro;
use Vietiso\Core\Cache\Drivers\FileDriver;

class CacheManager extends Manager
{
    use Macro;

    protected RepositoryInterface $config;

    protected ConnectionManagerInterface $database;

    protected ?string $prefix = null;

    public function __construct(protected ContainerInterface $container)
    {
        $this->config = $this->container->get('config');
        $this->database = $this->container->get('database');
        $this->prefix = $this->config->get('cache.prefix');
    }

    public function getDefaultDriver(): string
    {
        return config('cache.default', 'file');
    }

    public function createDatabaseDriver()
    {
        $dataBaseConfig = $this->config->get('cache.stores.database');
        $connection = $this->database->getConnection($dataBaseConfig['connection']);
        $marshaller = $this->container::make($dataBaseConfig['marshaller']);
        return new DatabaseDriver(
            $connection,
            $dataBaseConfig['table'],
            $marshaller,
            $this->prefix,
        );
    }

    public function createFileDriver()
    {
        $fileConfig = $this->config->get('cache.stores.file');
        $marshaller = $this->container::make($fileConfig['marshaller']);
        return new FileDriver(
            $fileConfig['path'],
            $this->prefix,
            $marshaller
        );
    }

    public function createRedisCache()
    {
        
    }
}