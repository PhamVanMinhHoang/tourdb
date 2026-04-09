<?php

namespace Vietiso\Modules\Tour\Enums;

enum TourClassification: int
{
    case FIRST_CLASS = 3;
    case SUPERIOR_CLASS = 4;
    case DELUXE_CLASS = 5;
    case SUITES_CLASS = 6;

    public function getTitle(string $langId = 'en'): string
    {
        $title = [
            'en' => [
                self::FIRST_CLASS->value => 'First Class (3*)',
                self::SUPERIOR_CLASS->value => 'Superior class (4*)',
                self::DELUXE_CLASS->value => 'Deluxe class (5*)',
                self::SUITES_CLASS->value => 'Suites class (6*)',
            ],
            'vi' => [
                self::FIRST_CLASS->value => 'First Class (3*)',
                self::SUPERIOR_CLASS->value => 'Superior class (4*)',
                self::DELUXE_CLASS->value => 'Deluxe class (5*)',
                self::SUITES_CLASS->value => 'Suites class (6*)',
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
