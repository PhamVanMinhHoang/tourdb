<?php

namespace Vietiso\Modules\Payment\Configs;

class NextPayQRConfig implements PaymentConfigInterface
{
    public function __construct(
        protected string $merchantId,
        protected string $paymentUrl,
        protected string $muid,
        protected string $secret,
        protected bool $isDefault
    ) {}

    public function isDefault(): bool
    {
        return $this->isDefault;
    }

    public function getMerchantId(): string
    {
        return $this->merchantId;
    }

    public function getPaymentUrl(): string
    {
        return $this->paymentUrl;
    }

    public function getSecret(): string
    {
        return $this->secret;
    }

    public function getMuid(): string
    {
        return $this->muid;
    }

    public function toArray(): array
    {
        return [
            'merchant_id' => $this->merchantId,
            'payment_url' => $this->paymentUrl,
            'muid' => $this->muid,
            'secret' => $this->secret,
            'is_default' => $this->isDefault,
            'icon' => config('app.url') . '/assets/payment/images/icon-qr.png'
        ];
    }
}
