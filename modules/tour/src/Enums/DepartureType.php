<?php

namespace Vietiso\Modules\Tour\Enums;

use Vietiso\Core\Support\EnumUtil;

enum DepartureType: int
{
    use EnumUtil;

    case PLANNED_NOT_CONFIRMED = 0;
    case ON_REQUEST = 1;
    case GUARANTEED = 2;
    case CANCELED = 3;

    public function getTitle(string $langId = 'en'): string
    {
        $title = [
            'en' => [
                self::PLANNED_NOT_CONFIRMED->value => 'Có kế hoạch – Chưa đảm bảo ngày khởi hành',
                self::ON_REQUEST->value => 'Theo yêu cầu – Phải kiểm tra ngày khởi hành',
                self::GUARANTEED->value => 'Đảm bảo – Khởi hành 100% đúng ngày đặt',
                self::CANCELED->value => 'Đã đóng – Đã hết chỗ',
            ],
            'vi' => [
                self::PLANNED_NOT_CONFIRMED->value => 'Có kế hoạch – Chưa đảm bảo ngày khởi hành',
                self::ON_REQUEST->value => 'Theo yêu cầu – Phải kiểm tra ngày khởi hành',
                self::GUARANTEED->value => 'Đảm bảo – Khởi hành 100% đúng ngày đặt',
                self::CANCELED->value => 'Đã đóng – Đã hết chỗ',
            ],
        ];
        return $title[$langId][$this->value];
    }

    public static function toArray(string $langId = 'en'): array
    {
        $all = [];
        foreach (static::cases() as $item) {
            $all[] = [
                'value' => $item->value,
                'label' => $item->getTitle($langId),
            ];
        }

        return $all;
    }
}
