<?php

use Vietiso\Modules\Common\Controllers\AirlineController;
use Vietiso\Modules\Common\Controllers\CommonController;
use Vietiso\Modules\Common\Providers\CommonServiceProvider;

return [
    'name' => 'Common module',
    'controllers' => [
        CommonController::class,
        AirlineController::class
    ],
    'providers' => [
        CommonServiceProvider::class,
    ]
];
