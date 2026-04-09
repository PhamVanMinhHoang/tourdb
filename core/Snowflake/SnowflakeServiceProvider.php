<?php

namespace Vietiso\Core\Snowflake;

use Godruoyi\Snowflake\Snowflake;
use Vietiso\Core\Container\ServiceProvider;
use Vietiso\Core\Server\Facade\Server;

class SnowflakeServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton('snowflake', function () {
            $config = config('snowflake');
            $snowflake = new Snowflake($config['datacenter'], Server::workerId());
            $resolver = $config['resolver'];
            $snowflake->setStartTimeStamp($config['start_time_stamp'] * 1000);
            $snowflake->setSequenceResolver(new $resolver);
            return $snowflake;
        });
    }
}