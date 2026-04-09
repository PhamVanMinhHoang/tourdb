<?php

namespace Vietiso\Core\Context;

use Vietiso\Core\Collection\Arr;
use Vietiso\Core\Coroutine\Coroutine;

class Context
{
    protected static $pool = [];

    public static function get($key): mixed
    {
        if(static::has($key)) {
            $cid = Coroutine::id();
            return Arr::get(static::$pool[$cid], $key);
        }

        return null;
    }

    public static function has(string $key): bool
    {
        $cid = Coroutine::id();
        if ($cid < 0) {
            return false;
        }

        return Arr::has(static::$pool[$cid] ?? [], $key);
    }

    public static function put(string $key, mixed $item): void
    {
        $cid = Coroutine::id();
        if ($cid > 0) {
            if (empty(static::$pool[$cid])) {
                static::$pool[$cid] = [];
            }
            Arr::set(static::$pool[$cid], $key, $item);
        }
    }

    public static function push(string $key, mixed $item): void
    {
        $cid = Coroutine::id();
        if ($cid > 0) {
            if (!isset(static::$pool[$cid][$key])) {
                static::$pool[$cid][$key] = [];
            }
            static::$pool[$cid][$key][] = $item;
        }
    }

    public static function delete($key = null): void
    {
        $cid = Coroutine::id();

        if ($cid > 0) {
            if (is_null($key)) {
                unset(static::$pool[$cid]);
                return;
            }

            Arr::forget(static::$pool[$cid], [$key]);
        }
    }
}
