<?php

use Vietiso\Modules\Common\Middlewares\AuthMiddleware;
use Vietiso\Modules\Setting\Controllers\SettingController;

return [
    'name' => 'Quản lý cài đặt',

    'controllers' => [
        SettingController::class
    ],

    'middlewares' => [
        AuthMiddleware::class
    ]
];
