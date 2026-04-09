<?php

namespace Vietiso\Modules\Payment\Configs;

class OnePayConfig implements PaymentConfigInterface
{
    public function __construct(
        protected string $payment_url,
        protected string $query_url,
        protected string $callback_url,
        protected string $merchant_id,
        protected string $access_code,
        protected string $secure_secret,
        protected string $user,
        protected string $password,
        protected bool $isDefault,
    ) {}
    public function getPaymentUrl(): string
    {
        return $this->payment_url;
    }
    public function getQueryUrl(): string
    {
        return $this->query_url;
    }
    public function getCallbackUrl(): string
    {
        return $this->callback_url;
    }
    public function getMerchantId(): string
    {
        return $this->merchant_id;
    }
    public function getAccessCode(): string
    {
        return $this->access_code;
    }
    public function getSecureSecret(): string
    {
        return $this->secure_secret;
    }
    public function getUser(): string
    {
        return $this->user;
    }
    public function getPassword(): string
    {
        return $this->password;
    }
    public function isDefault(): bool
    {
        return $this->isDefault;
    }
    public function toArray(): array
    {
        return [
            'payment_url'   => $this->payment_url,
            'query_url'     => $this->query_url,
            'callback_url'  => $this->callback_url,
            'merchant_id'   => $this->merchant_id,
            'access_code'   => $this->access_code,
            'secure_secret' => $this->secure_secret,
            'user'          => $this->user,
            'password'      => $this->password,
            'isDefault'     => $this->isDefault,
            // 'icon' => config('app.url') . '/assets/payment/images/icon-qr.png'
        ];
    }
}
