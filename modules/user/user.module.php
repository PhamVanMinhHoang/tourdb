<?php

use Vietiso\Modules\User\Controllers\UserController;

return [
    'name' => 'Quản lý user',

    'controllers' => [
        UserController::class
    ],

    'socket' => [
        'events' => [

        ],

        'rooms' => [
            \Vietiso\Modules\User\Events\ConnectEvent::class,
        ],

        
    ]
];