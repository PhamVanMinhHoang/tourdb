<?php

namespace Vietiso\Modules\Payment;

use Vietiso\Modules\Payment\Enums\PaymentType;
use Vietiso\Modules\Payment\Handlers\PaymentHandlerInterface;

interface PaymentInterface
{
    public function driver(PaymentType $paymentType): ?PaymentHandlerInterface;
}
