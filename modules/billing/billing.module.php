<?php

use Vietiso\Modules\Billing\Controllers\InvoiceController;
use Vietiso\Modules\Billing\Providers\BillingServiceProvider;

// Một booking có thể nhiều invoice
// Mỗi invoice có thể có nhiều payment

return [
    'name' => 'Dịch vụ Hóa đơn/Vé điện tử',
    'controllers' => [
        InvoiceController::class,
    ],
    'providers'  => [
        BillingServiceProvider::class
    ],
];