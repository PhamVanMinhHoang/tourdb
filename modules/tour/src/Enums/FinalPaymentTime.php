<?php

namespace Vietiso\Modules\Tour\Enums;

use Vietiso\Core\Support\EnumUtil;

enum FinalPaymentTime: int
{
    use EnumUtil;

    case BEFORE_SERVICE = 0;
    case ON_FIRST_DAY_OF_TRIP = 1;
    case BEFORE_TRIP_END = 2;
    case AT_TRIP_END = 3;
    case AFTER_TRIP = 4;

    public function getTitle(string $langId = 'en'): string
    {
        $title = [
            'en' => [
                self::BEFORE_SERVICE->value => 'Trước khi sử dụng dịch vụ',
                self::ON_FIRST_DAY_OF_TRIP->value => 'Ngày đầu tiên của chuyến du lịch',
                self::BEFORE_TRIP_END->value => 'Trước khi kết thúc chuyến tham quan',
                self::AT_TRIP_END->value => 'Khi kết thúc chuyến tham quan',
                self::AFTER_TRIP->value => 'Sau khi đi tham quan',
            ],
            'vi' => [
                self::BEFORE_SERVICE->value => 'Trước khi sử dụng dịch vụ',
                self::ON_FIRST_DAY_OF_TRIP->value => 'Ngày đầu tiên của chuyến du lịch',
                self::BEFORE_TRIP_END->value => 'Trước khi kết thúc chuyến tham quan',
                self::AT_TRIP_END->value => 'Khi kết thúc chuyến tham quan',
                self::AFTER_TRIP->value => 'Sau khi đi tham quan',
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
