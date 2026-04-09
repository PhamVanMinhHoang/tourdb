<?php

namespace Vietiso\Modules\Ticket\Enums;

enum Highlight: int
{
    case CONFIRM_24H = 1;
    case REFUND_FREE_24H = 2;
    case FIXED_BY_DATE = 3;
    case QR_CODE = 4;
    case PAYMENT_ONLINE = 5;

    public function getTitle(string $langId = 'vi'): string
    {
        $title = [
            'en' => [
                self::CONFIRM_24H->value => 'Confirmed within 24 hours',
                self::REFUND_FREE_24H->value => 'Free cancellation within 24 hours',
                self::FIXED_BY_DATE->value => 'Fixed day tickets',
                self::QR_CODE->value => 'Present e-ticket',
                self::PAYMENT_ONLINE->value => 'Online payment',
            ],
            'vi' => [
                self::CONFIRM_24H->value => 'Xác nhận trong 24h',
                self::REFUND_FREE_24H->value => 'Hoàn huỷ miễn phí trong 24h',
                self::FIXED_BY_DATE->value => 'Vé theo ngày cố định',
                self::QR_CODE->value => 'Xuất trình vé điện tử',
                self::PAYMENT_ONLINE->value => 'Thanh toán online',
            ],
        ];
        return $title[$langId][$this->value];
    }
}
