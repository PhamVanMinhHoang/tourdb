<?php

use Vietiso\Core\App;
use Vietiso\Core\Watcher\Event;
use Vietiso\Core\Watcher\Watcher;

$basePath = dirname(__FILE__, 2);

require "$basePath/core/constants.php";
require "$basePath/core/functions.php";
require "$basePath/vendor/autoload.php";

App::getInstance()->setBasePath($basePath);

$config = require "$basePath/config/watcher.php";
$watcher = Watcher::create((bool) $config['use_polling']);
if ($config['use_polling']) {
    /** @var \Vietiso\Core\Watcher\Drivers\Polling $watcher */
    $watcher->setTimeInterval(!empty($config['interval']) ? $config['interval'] : 300);
}

foreach ($config['paths'] as $item) {
    $regex = join('|', array_map(function ($regex) {
        return "($regex)";
    }, $item['regex'] ?? []));
    $watcher->add($item['path'], !empty($regex) ? $regex : null);
}

$watcher->on([Event::CHANGE, Event::ADD, Event::ADD_DIR, Event::UNLINK], function ($event, $path) {
    echo "Reload - $path";
})
->run();