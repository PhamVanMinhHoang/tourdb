<?php

namespace Vietiso\Modules\Payment\Configs;

class CashConfig implements PaymentConfigInterface
{
    public function __construct(
        protected string $description,
        protected string $address,
        protected bool $isDefault
    ) {}

    public function isDefault(): bool
    {
        return $this->isDefault;
    }

    public function toArray(): array
    {
        return [
            'description' => $this->description,
            'address' => $this->address,
            'is_default' => $this->isDefault,
            'icon' => config('app.url') . '/assets/payment/images/icon-cash.png'
        ];
    }
}
