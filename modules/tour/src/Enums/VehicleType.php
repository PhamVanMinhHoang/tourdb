<?php

namespace Vietiso\Modules\Tour\Enums;

use Vietiso\Core\Support\EnumUtil;

enum VehicleType: int
{
    use EnumUtil;

    case PLANE = 0;
    case BOAT = 1;
    case CAR = 2;
    case BIKE = 3;
    case MOTORBIKE = 4;

    public function getTitle(string $langId = 'en'): string
    {
        $title = [
            'en' => [
                self::PLANE->value => 'Plane',
                self::BOAT->value => 'Boat',
                self::CAR->value => 'Car',
                self::BIKE->value => 'Bike',
                self::MOTORBIKE->value => 'Motorbike',
            ],
            'vi' => [
                self::PLANE->value => 'Máy bay',
                self::BOAT->value => 'Tàu',
                self::CAR->value => 'Xe ô tô',
                self::BIKE->value => 'Xe đạp',
                self::MOTORBIKE->value => 'Xe máy',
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
