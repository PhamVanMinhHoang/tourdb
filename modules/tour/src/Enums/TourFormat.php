<?php

namespace Vietiso\Modules\Tour\Enums;

use Vietiso\Core\Support\EnumUtil;

enum TourFormat: int
{
    use EnumUtil;

    case PRIVATE = 0;
    case SIC = 1;
    case OUTBOUND = 2;

    public function getTitle(): string
    {
        $title = [
            self::PRIVATE->value => 'Private (FIT)',
            self::SIC->value => 'S.I.C/Group',
            self::OUTBOUND->value => 'Outbound',
        ];
        return $title[$this->value];
    }
}
