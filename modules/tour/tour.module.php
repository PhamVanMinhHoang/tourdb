<?php

use Vietiso\Modules\Tour\Controllers\TourController;
use Vietiso\Modules\Tour\Providers\TourServiceProvider;

return [
    'name' => 'Quản lý tour',

    'controllers' => [
        TourController::class
    ],

    'providers' => [
        TourServiceProvider::class
    ]
];