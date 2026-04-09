<?php

namespace Vietiso\Modules\Common\Enums;

enum PriceType: int
{
    case INDIVIDUAL = 1;
    case GROUP = 2;
    case TRAVEL_AGENT = 3;

    public function getTitle(string $langId = 'en'): string
    {
        $title = [
            'en' => [
                self::INDIVIDUAL->value => 'Retail',
                self::GROUP->value => 'Group',
                self::TRAVEL_AGENT->value => 'TA',
            ],
            'vi' => [
                self::INDIVIDUAL->value => 'Giá khách lẻ',
                self::GROUP->value => 'Giá khách đoàn',
                self::TRAVEL_AGENT->value => 'Giá đại lý du lịch',
            ],
        ];
        return $title[$langId][$this->value];
    }

    public static function toArray(string $langId): array
    {
        $results = [];
        foreach (static::cases() as $item) {
            $results[] = [
                'value' => $item->value,
                'label' => $item->getTitle($langId),
            ];
        }

        return $results;
    }
}
