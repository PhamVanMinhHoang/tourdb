<?php

namespace Vietiso\Modules\Common\Enums;

enum TypeWeek: int
{
    case WEEKDAY = 1;
    case WEEKKEND = 2;

    public function getTitle(string $langId = 'en'): string
    {
        $title = [
            'en' => [
                self::WEEKDAY->value => 'Weekday',
                self::WEEKKEND->value => 'Weekend',
            ],
            'vi' => [
                self::WEEKDAY->value => 'Trong tuần',
                self::WEEKKEND->value => 'Cuối tuần',
            ],
        ];
        return $title[$langId][$this->value];
    }

    public static function getArrayField(?int $value = null): array|string|null
    {
        $fields = [
            self::WEEKDAY->value  => 'weekday',
            self::WEEKKEND->value => 'weekend',
        ];

        // Nếu truyền vào $value thì trả về string tương ứng
        if ($value !== null) {
            return $fields[$value] ?? null;
        }

        // Nếu không truyền thì trả về cả mảng
        return $fields;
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