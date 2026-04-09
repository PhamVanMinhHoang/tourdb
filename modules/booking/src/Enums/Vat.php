<?php

namespace Vietiso\Modules\Booking\Enums;

enum Vat: int
{
    case NOT_INCLUDED = 0;
    case NOT_YET_INCLUDED = 1;
    case INCLUDED = 2;

    public function getTitle(string $langId = 'en'): string
    {
        $title = [
            'en' => [
                self::NOT_INCLUDED->value => 'Giá không bao gồm thuế VAT',
                self::NOT_YET_INCLUDED->value => 'Giá chưa bao gồm thuế VAT',
                self::INCLUDED->value => 'Giá đã bao gồm thuế VAT',
            ],
            'vi' => [
                self::NOT_INCLUDED->value => 'Giá không bao gồm thuế VAT',
                self::NOT_YET_INCLUDED->value => 'Giá chưa bao gồm thuế VAT',
                self::INCLUDED->value => 'Giá đã bao gồm thuế VAT',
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