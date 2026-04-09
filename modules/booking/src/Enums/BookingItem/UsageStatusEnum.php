<?php

namespace Vietiso\Modules\Booking\Enums\BookingItem;

enum UsageStatusEnum: int
{
    case USED = 1;
    case UNUSED = 0;

    public function getLabels(string $langId = 'en'): string
    {
        $labels = [
            'en' => [
                self::USED->value => 'Used',
                self::UNUSED->value => 'Unused',
            ],
            'vi' => [
                self::USED->value => 'Đã sử dụng',
                self::UNUSED->value => 'Chưa sử dụng',
            ],
        ];
        return $labels[$langId][$this->value];
    }
}
