<?php

namespace Vietiso\Modules\Payment\Services;

use Vietiso\Modules\Common\Services\BaseServiceInterface;

interface PaymentUrlServiceInterface extends BaseServiceInterface
{
    /**
     * Thành công
     */
    public function buildUrlSuccess(string $langId, string $secureHash, string $transactionId): string;

    /**
     * Hủy giao dịch
     */
    public function buildUrlCancelled(string $langId, int $bookingId, string $paymentMethod): string;
}