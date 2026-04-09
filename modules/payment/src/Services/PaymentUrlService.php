<?php

namespace Vietiso\Modules\Payment\Services;

use Vietiso\Modules\Common\Services\BaseService;

class PaymentUrlService extends BaseService implements PaymentUrlServiceInterface
{
    /**
     * Build base frontend URL
     */
    protected function baseUrl(): string
    {
        return rtrim(env('URL_FRONT_END'), '/');
    }

    /**
     * Thành công
     */
    public function buildUrlSuccess(string $langId, string $secureHash, string $transactionId): string
    {
        $url = $this->baseUrl() . "/$langId/payment-success/$secureHash/$transactionId";
        return $url;
    }

    /**
     * Hủy giao dịch
     */
    public function buildUrlCancelled(string $langId, int $bookingId, string $paymentMethod): string
    {
        $url = $this->baseUrl() . "/$langId/payment-information?booking_id=$bookingId&payment_method=$paymentMethod";
        return $url;
    }
}