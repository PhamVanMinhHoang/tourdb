<?php

use Vietiso\Modules\Province\Controllers\ProvinceController;

return [
    'name' => 'Quản lý tỉnh/thành phố',

    'controllers' => [
        ProvinceController::class
    ],

    'providers' => [
        Vietiso\Modules\Province\Providers\ProvinceServiceProvider::class,
    ],


];
