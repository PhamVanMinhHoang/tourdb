<?php


use Vietiso\Modules\Accommodation\Controllers\AccommodationController;
use Vietiso\Modules\Accommodation\Controllers\AccommodationTypeController;
use Vietiso\Modules\Accommodation\Controllers\SocialMediaTypeController;
use Vietiso\Modules\Accommodation\Providers\AccommodationServiceProvider;

return [
    'name' => 'Quản lý Cơ sở lưu trú',

    'controllers' => [
        AccommodationController::class,
        AccommodationTypeController::class,
        SocialMediaTypeController::class
    ],

    'providers' => [
        AccommodationServiceProvider::class,
    ]

];