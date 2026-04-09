<?php

namespace Vietiso\Modules\Payment\Services;

use Vietiso\Modules\Common\Services\BaseServiceInterface;

interface OnepayServiceInterface extends BaseServiceInterface
{
    /**
     * Tạo link thanh toán OnePay
     */
    public function createPaymentUrl(array $payload): string;

    /**
     * Xử lý callback từ OnePay và verify chữ ký
     */
    public function handleCallback(string $fullUrl, array $payload): array;

    /**
     * Check lại giao dịch vừa thanh toán
     */
    public function queryTransaction(string $merchTxnRef): array;
}