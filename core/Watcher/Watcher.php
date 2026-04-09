<?php

namespace Vietiso\Core\Watcher;

use Vietiso\Core\Watcher\Drivers\DriverInterface;
use Vietiso\Core\Watcher\Drivers\FSEvents;
use Vietiso\Core\Watcher\Drivers\Inotify;
use Vietiso\Core\Watcher\Drivers\Polling;

class Watcher
{
    public static function create(bool $polling = false): DriverInterface
    {
        if (!$polling) {
            $os = PHP_OS;
            if (stripos($os, 'Linux') !== false) {
                return new Inotify();
            }
            
            if (stripos($os, 'Darwin') !== false) {
                return new FSEvents();
            }
        }

        return new Polling();
    }
}