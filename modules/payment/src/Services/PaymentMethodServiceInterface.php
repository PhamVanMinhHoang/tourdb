<?php

namespace Vietiso\Modules\Payment\Services;

use Vietiso\Core\Database\Model\Collection;
use Vietiso\Modules\Common\Services\BaseServiceInterface;
use Vietiso\Modules\Payment\Configs\PaymentConfigInterface;
use Vietiso\Modules\Payment\Enums\PaymentType;
use Vietiso\Modules\Payment\Models\PaymentMethod;

interface PaymentMethodServiceInterface extends BaseServiceInterface
{
    /**
     * Cập nhật hoặc thêm mới cấu hình payment.
     */
    public function upsertConfig(PaymentType $paymentType, PaymentConfigInterface $paymentConfig): bool;

    /**
     * Lấy cấu hình payment của doanh nghiệp.
     */
    public function getConfig(int $businessId, PaymentType $paymentType): ?PaymentConfigInterface;

    /**
     * Lấy danh sách phương thức thanh toán của doanh nghiệp.
     */
    public function getPaymentMethods(int $businessId, string $langId = 'en'): Collection;

    /**
     * Lấy phương thức thanh toán theo loại hình thanh toán.
     */
    public function getPaymentMethodByPaymentType(int $businessId, PaymentType $paymentType): ?PaymentMethod;

    /**
     * Lấy phương thức thanh toán
     */
    public function getArrayPaymentType(
        int $paymentMethodId,
        int $businessId,
        string $langId = 'en'
    ): ?array;
}