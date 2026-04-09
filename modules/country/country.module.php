<?php

use Vietiso\Modules\Country\Controllers\CountryController;
use Vietiso\Modules\Country\Providers\CountryServiceProvider;

return [
    'name' => 'Quản lý quốc gia',
    'controllers' => [
        CountryController::class
    ],

    'middlewares' => [
        // Add any middlewares if needed
    ],

    'providers' => [
        CountryServiceProvider::class,
    ]

];
