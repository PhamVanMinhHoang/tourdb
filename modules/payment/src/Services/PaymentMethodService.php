<?php

namespace Vietiso\Modules\Payment\Services;

use Vietiso\Core\Context\Context;
use Vietiso\Core\Database\Model\Collection;
use Vietiso\Modules\Common\Services\BaseService;
use Vietiso\Modules\Payment\Configs\PaymentConfigInterface;
use Vietiso\Modules\Payment\Enums\PaymentType;
use Vietiso\Modules\Payment\Models\PaymentMethod;

class PaymentMethodService extends BaseService implements PaymentMethodServiceInterface
{
    protected string $model = PaymentMethod::class;

    /**
     * Cập nhật hoặc thêm mới cấu hình payment.
     */
    public function upsertConfig(PaymentType $paymentType, PaymentConfigInterface $paymentConfig): bool
    {
        $paymentMethod = $this->model()
            ->where('payment_type_id', $paymentType)
            ->where('business_id', Context::get('user.business_id'))
            ->first();

        if ($paymentMethod) {
            return $this->update($paymentMethod->id, [
                'config' => $paymentConfig
            ]);
        }

        return $this->insert([
            'payment_type_id' => $paymentType,
            'config' => $paymentConfig
        ]);
    }

    /**
     * Lấy cấu hình payment của doanh nghiệp.
     */
    public function getConfig(int $businessId, PaymentType $paymentType): ?PaymentConfigInterface
    {
        $paymentMethod = $this->model()
            ->where('payment_type_id', $paymentType)
            ->where('business_id', $businessId)
            ->whereNull('deleted_at')
            ->first();

        return $paymentMethod?->config;
    }

    /**
     * Lấy danh sách phương thức thanh toán của doanh nghiệp.
     */
    public function getPaymentMethods(int $businessId, string $langId = 'en'): Collection
    {
        $methods = $this->model()
            ->where('business_id', $businessId)
            ->whereNull('deleted_at')
            ->get();
        $methods = $methods->map(function ($method) use ($langId) {
            /**
             * @var PaymentConfigInterface
             */
            $config = $method->config;
            $method->config = $config->toArray();
            $method->title = PaymentType::tryFrom($method->payment_type_id)->getTitle($langId);
            return $method;
        });
        return $methods;
    }

    public function getPaymentMethodByPaymentType(int $businessId, PaymentType $paymentType): ?PaymentMethod
    {
        return $this->model()
            ->where('business_id', $businessId)
            ->whereNull('deleted_at')
            ->where('payment_type_id', $paymentType)
            ->first();
    }

    /**
     * Lấy phương thức thanh toán
     */
    public function getArrayPaymentType(
        int $paymentMethodId,
        int $businessId,
        string $langId = 'en'
    ): ?array {
        $query = $this->model()
            ->select('payment_type_id')
            ->whereNull('deleted_at')
            ->where('business_id', $businessId)
            ->where('id', $paymentMethodId)
            ->first();
        $arr_payment_type = PaymentType::toArray($langId, $query->payment_type_id);
        return $arr_payment_type;
    }
}