<?php

namespace Vietiso\Modules\Ticket\Enums;

enum TypeCounter: int
{
    case ONLINE = 1;
    case OFFLINE = 2;

    public function getTitle(string $langId): string
    {
        $title = [
            'vi' => [
                self::ONLINE->value     => 'Quầy online',
                self::OFFLINE->value    => 'Quầy offine',

            ],
            'en' => [
                self::ONLINE->value     => 'Online counter',
                self::OFFLINE->value    => 'Offine counter',

            ],
        ];
        return $title[$langId][$this->value];
    }
}