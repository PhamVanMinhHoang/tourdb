<?php

namespace Vietiso\Modules\Payment\Configs;

use Vietiso\Core\Container\Inject;
use Vietiso\Core\Http\Request;

class NextPayPOSConfig implements PaymentConfigInterface
{
    #[Inject(Request::class)]
    protected $request;

    public function __construct(
        protected string $tmnCode,
        protected string $paymentUrl,
        protected string $secret,
        protected bool $isDefault,
        protected string $version = '2.1.0'
    ) {}

    public function isDefault(): bool
    {
        return $this->isDefault;
    }

    public function getPaymentUrl(): string
    {
        return $this->merchantId;
    }

    public function toArray(): array
    {
        return [
            'merchant_id' => $this->merchantId,
            'payment_url' => $this->paymentUrl,
            'secret' => $this->secret,
            'is_default' => $this->isDefault,
        ];
    }
}
