<?php

namespace Vietiso\Modules\Booking\Enums;

enum CustomerType: int
{
    case CUSTOMER = 5;
    case AGENT = 6;
    case SUPPLIER = 7;

    public function getTitle(Vat $tourType, string $langId = 'en'): string
    {
        $title = [
            'en' => [
                self::CUSTOMER => 'Customer',
                self::AGENT => 'Agent',
                self::SUPPLIER => 'Supplier',
            ],
            'vi' => [
                self::CUSTOMER => 'Khách hàng',
                self::AGENT => 'Đại lý',
                self::SUPPLIER => 'Nhà cung cấp',
            ],
        ];
        return $title[$langId][$tourType->value];
    }
}