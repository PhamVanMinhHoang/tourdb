<?php

namespace Vietiso\Modules\Payment\Handlers;

use Vietiso\Modules\Payment\DTOs\PaymentStatusDTO;

interface PaymentHandlerInterface
{
    public function pay(int $bookingId, float $amount, string $description = ''): mixed;

    public function check(int $bookingId, float $amount): PaymentStatusDTO;

    public function cancel(int $bookingId, float $amount): bool;
}