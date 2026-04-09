<?php

namespace Vietiso\Modules\Tour\Enums;

use Vietiso\Core\Support\EnumUtil;

enum CustomerType: int
{
    use EnumUtil;

    case RETAIL = 1;
    case AGENT = 2;
    case ALLIANCE = 3;
}
