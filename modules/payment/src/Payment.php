<?php

namespace Vietiso\Modules\Payment;

use Vietiso\Modules\Payment\Handlers\NextPayQRHandler;
use Vietiso\Modules\Payment\Enums\PaymentType;
use Vietiso\Modules\Payment\Handlers\NextPayATMHandler;
use Vietiso\Modules\Payment\Handlers\PaymentHandlerInterface;

class Payment implements PaymentInterface
{
    public function driver(PaymentType $paymentType): ?PaymentHandlerInterface
    {
        return match ($paymentType) {
            PaymentType::NEXTPAY_QR => new NextPayQRHandler($paymentType->getConfig()),
            PaymentType::NEXTPAY_SDK => new NextPayATMHandler($paymentType->getConfig()),
            default => null,
        };
    }
}
