<?php

use Vietiso\Modules\Ward\Controllers\WardController;
use Vietiso\Modules\Ward\Providers\WardServiceProvide;

return [
    'name' => 'Quản lý xã/phường',

    'controllers' => [
        WardController::class
    ],

    'providers' => [
        WardServiceProvide::class,
    ]
];
