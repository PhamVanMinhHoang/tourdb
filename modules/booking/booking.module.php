<?php

use Vietiso\Modules\Booking\Controllers\BookingController;
use Vietiso\Modules\Booking\Controllers\BookingTicketController;
use Vietiso\Modules\Booking\Controllers\ReportController;
use Vietiso\Modules\Booking\Providers\BookingProvider;

return [
    'name' => 'Quản lý booking',

    'controllers' => [
        BookingController::class,
        BookingTicketController::class,
        ReportController::class,
    ],

    'providers' => [
        BookingProvider::class,
    ],
];
