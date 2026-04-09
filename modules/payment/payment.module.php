<?php

use Vietiso\Modules\Common\Middlewares\AuthMiddleware;
use Vietiso\Modules\Payment\Controllers\OnepayController;
use Vietiso\Modules\Payment\Providers\PaymentProvider;
use Vietiso\Modules\Payment\Controllers\PaymentController;
use Vietiso\Modules\Payment\Controllers\PaymentMethodController;
use Vietiso\Modules\Payment\Providers\OnepayProvider;
use Vietiso\Modules\Payment\Providers\PaymentUrlProvider;

// Một booking có thể nhiều invoice
// Mỗi invoice có thể có nhiều payment

return [
    'name' => 'Payment module',

    'controllers' => [
        PaymentController::class,
        PaymentMethodController::class,
        OnepayController::class,
    ],

    'providers' => [
        PaymentProvider::class,
        OnepayProvider::class,
        PaymentUrlProvider::class,
    ],

    'middlewares' => [
        AuthMiddleware::class
    ]
];
