<?php


use Vietiso\Modules\Customer\Controllers\CustomerController;
use Vietiso\Modules\Customer\Providers\CustomerServiceProvider;

return [
    'name' => 'Quản lý khách hàng',

    'controllers' => [
        CustomerController::class,
    ],

    'providers' => [
        CustomerServiceProvider::class,
    ]

];