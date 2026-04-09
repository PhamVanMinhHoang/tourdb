<?php

use Vietiso\Modules\MailTemplate\Controllers\MailTemplateController;
use Vietiso\Modules\MailTemplate\Controllers\MailTemplateSettingController;
use Vietiso\Modules\MailTemplate\Providers\MailTemplateProvider;

return [
    'name' => 'Quản lý mail template',
    'controllers' => [
        MailTemplateSettingController::class,
        MailTemplateController::class,
    ],
    'providers' => [
        MailTemplateProvider::class,
    ]
];
