<?php

namespace Vietiso\Modules\Payment\Configs;

class NextPayOnlineConfig implements PaymentConfigInterface
{
    public function __construct(
        // protected string $password,
        protected bool $is_default
    ) {}

    public function isDefault(): bool
    {
        return $this->is_default;
    }

    public function toArray(): array
    {
        return [
            // 'password' => $this->password,
            'is_default' => $this->is_default,
            // 'icon' => config('app.url') . '/assets/payment/images/icon-sdk.png'
        ];
    }
}
