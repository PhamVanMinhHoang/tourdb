<?php

namespace Vietiso\Modules\Tour\Enums;

use Vietiso\Core\Support\EnumUtil;

enum Meal: int
{
    use EnumUtil;

    case BREAKFAST = 1;
    case LUNCH = 2;
    case DINNER = 3;

    public function getTitle(string $langId = 'en'): string
    {
        $title = [
            'en' => [
                self::BREAKFAST->value => 'Breakfast',
                self::LUNCH->value => 'Lunch',
                self::DINNER->value => 'Dinner',
            ],
            'vi' => [
                self::BREAKFAST->value => 'Bữa sáng',
                self::LUNCH->value => 'Bữa trưa',
                self::DINNER->value => 'Bữa tối',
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
                'checked' => false
            ];
        }

        return $all;
    }
}
