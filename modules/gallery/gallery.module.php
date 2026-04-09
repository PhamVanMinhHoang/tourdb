<?php

use Vietiso\Modules\Gallery\Controllers\GalleryController;
use Vietiso\Modules\Gallery\Providers\GalleryServiceProvider;

return [
    'name' => 'Quản lý thư viện ảnh',

    'controllers' => [
        GalleryController::class
    ],

    'providers' => [
        GalleryServiceProvider::class
    ]
];
