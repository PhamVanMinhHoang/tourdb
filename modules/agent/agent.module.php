<?php

use Vietiso\Modules\Agent\Controllers\AgentController;
use Vietiso\Modules\Agent\Controllers\SupplierController;
use Vietiso\Modules\Common\Middlewares\AuthMiddleware;

return [
    'name' => 'Quản lý agent',

    'controllers' => [
        AgentController::class,
        SupplierController::class
    ],

    'middlewares' => [
        AuthMiddleware::class
    ]
];