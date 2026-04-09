<?php

use Vietiso\Core\App;
use Vietiso\Core\Support\Str;

spl_autoload_register(function ($class) {
    if (strpos($class, 'Vietiso\Modules') === 0) {
        $segments = array_slice(explode("\\", $class), 2);
        if (!empty($segments)) {
            $segments[0] = join_paths('', 'modules', Str::snake($segments[0]), 'src');
            $file = App::root() . join_paths(join_paths(...$segments) . '.php');
            if (file_exists($file)) {
                require $file;
            } else {
                throw new \Error("Class \"$class\" not found (expected file: $file)");
            }
        }
    }
});