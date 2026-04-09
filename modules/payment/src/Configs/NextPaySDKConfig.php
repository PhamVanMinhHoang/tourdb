<?php

namespace Vietiso\Modules\Payment\Configs;

class NextPaySDKConfig implements PaymentConfigInterface
{
    public function __construct(
        protected string $userId,
        protected string $password,
        protected bool $isDefault
    ) {}

    public function isDefault(): bool
    {
        return $this->isDefault;
    }

    public function toArray(): array
    {
        return [
            'user_id' => $this->userId,
            'password' => $this->password,
            'is_default' => $this->isDefault,
            'icon' => config('app.url') . '/assets/payment/images/icon-sdk.png'
        ];
    }
}
