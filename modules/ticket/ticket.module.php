<?php

use Vietiso\Modules\Ticket\Controllers\CounterController;
use Vietiso\Modules\Ticket\Controllers\PlaceObjectController;
use Vietiso\Modules\Ticket\Controllers\PlaceController;
use Vietiso\Modules\Ticket\Controllers\PosController;
use Vietiso\Modules\Ticket\Controllers\StaffController;
use Vietiso\Modules\Ticket\Controllers\TicketController;
use Vietiso\Modules\Ticket\Controllers\TicketObjectController;
use Vietiso\Modules\Ticket\Controllers\TicketPriceController;
use Vietiso\Modules\Ticket\Providers\CounterPotentialContactProvider;
use Vietiso\Modules\Ticket\Providers\CounterProvider;
use Vietiso\Modules\Ticket\Providers\PlaceObjectServiceProvider;
use Vietiso\Modules\Ticket\Providers\PlaceProvider;
use Vietiso\Modules\Ticket\Providers\TicketObjectServiceProvider;
use Vietiso\Modules\Ticket\Providers\TicketPotentialContactProvider;
use Vietiso\Modules\Ticket\Providers\TicketPriceServiceProvider;
use Vietiso\Modules\Ticket\Providers\TicketProvider;
use Vietiso\Modules\Ticket\WSControllers\TicketPosController;

return [
    'name' => 'Quản lý vé',

    'controllers' => [
        TicketController::class,
        TicketObjectController::class,
        CounterController::class,
        PlaceObjectController::class,
        PlaceController::class,
        TicketPriceController::class,
        StaffController::class,
        PosController::class
    ],

    'providers' => [
        TicketProvider::class,
        TicketObjectServiceProvider::class,
        PlaceProvider::class,
        TicketPotentialContactProvider::class,
        CounterProvider::class,
        CounterPotentialContactProvider::class,
        PlaceObjectServiceProvider::class,
        TicketPriceServiceProvider::class,
    ],

    'websocket_controllers' => [
        TicketPosController::class
    ]
];