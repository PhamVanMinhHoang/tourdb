<?php

namespace Vietiso\Modules\Payment\Enums;

use Vietiso\Core\Context\Context;
use Vietiso\Modules\Payment\Configs\PaymentConfigInterface;
use Vietiso\Modules\Payment\Models\PaymentMethod;

enum PaymentType: int
{
    case NEXTPAY_QR = 0;
    case CASH = 1;
    case NEXTPAY_SDK = 2;
    case NEXTPAY_ONLINE = 3;
    case ONEPAY = 4;

    public function getTitle(string $langId): string
    {
        $title = [
            'en' => [
                self::NEXTPAY_QR->value     => 'NextPay QR',
                self::CASH->value           => 'Cash',
                self::NEXTPAY_SDK->value    => 'NextPay SDK',
                self::NEXTPAY_ONLINE->value => 'NextPay Online',
                self::ONEPAY->value         => 'OnePay',
            ],
            'vi' => [
                self::NEXTPAY_QR->value     => 'NextPay QR',
                self::CASH->value           => 'Tiền mặt',
                self::NEXTPAY_SDK->value    => 'NextPay SDK',
                self::NEXTPAY_ONLINE->value => 'NextPay trực tuyến',
                self::ONEPAY->value         => 'OnePay',
            ],
        ];
        return $title[$langId][$this->value];
    }

    public static function toArray(string $langId = 'en', ?int $value = null): array
    {
        // Nếu truyền value, trả về 1 item
        if ($value !== null) {
            $case = static::tryFrom($value);
            if ($case) {
                return [
                    'value' => $case->value,
                    'title' => $case->getTitle($langId),
                ];
            }
            return [];
        }
        // Nếu không truyền value, trả về toàn bộ
        $all = [];
        foreach (static::cases() as $item) {
            $all[] = [
                'value' => $item->value,
                'title' => $item->getTitle($langId),
            ];
        }
        return $all;
    }


    public function getConfig(): ?PaymentConfigInterface
    {
        $paymentMethod = PaymentMethod::where('business_id', Context::get('user.business_id'))
            ->where('payment_type_id', $this->value)
            ->first();
        return $paymentMethod?->config;
    }

    // Gom nhóm các phương thức thanh toán theo loại (Cash, QRcode, Card )
    public function getGroupType(): string
    {
        return match ($this) {
            self::CASH => 'Cash',
            self::NEXTPAY_QR => 'QRcode',
            self::NEXTPAY_SDK, self::NEXTPAY_ONLINE, self::ONEPAY => 'Card',
        };
    }

    // Lấy màu theo nhóm loại
    public function getGroupColor(): string
    {
        return match ($this->getGroupType()) {
            'Cash' => '#8B5CF6',       //
            'QRcode' => '#EF4444',    //
            'Card' => '#60A5FA',       //
            default => '#9E9E9E',       // Grey
        };
    }
}