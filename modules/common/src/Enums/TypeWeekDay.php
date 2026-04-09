<?php

namespace Vietiso\Modules\Common\Enums;

enum TypeWeekDay: int
{
    case MONDAY = 1;
    case TUESDAY = 2;
    case WEDNESDAY = 3;
    case THURSDAY = 4;
    case FRIDAY = 5;
    case SATURDAY = 6;
    case SUNDAY = 7;

    public function getTitle(string $langId = 'en'): string
    {
        $title = [
            'en' => [
                self::MONDAY->value => 'Monday',
                self::TUESDAY->value => 'Tuesday',
                self::WEDNESDAY->value => 'Wednesday',
                self::THURSDAY->value => 'Thursday',
                self::FRIDAY->value => 'Friday',
                self::SATURDAY->value => 'Saturday',
                self::SUNDAY->value => 'Sunday',
            ],
            'vi' => [
                self::MONDAY->value => 'Thứ Hai',
                self::TUESDAY->value => 'Thứ Ba',
                self::WEDNESDAY->value => 'Thứ Tư',
                self::THURSDAY->value => 'Thứ Năm',
                self::FRIDAY->value => 'Thứ Sáu',
                self::SATURDAY->value => 'Thứ Bảy',
                self::SUNDAY->value => 'Chủ Nhật',
            ],
        ];
        return $title[$langId][$this->value];
    }

    public static function toArray(string $langId): array
    {
        $results = [];
        foreach (static::cases() as $item) {
            $results[] = [
                'label' => $item->getTitle($langId),
                'value' => $item->value,
            ];
        }
        return $results;
    }
}
