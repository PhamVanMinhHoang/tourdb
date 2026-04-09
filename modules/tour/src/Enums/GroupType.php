<?php

namespace Vietiso\Modules\Tour\Enums;

use Vietiso\Core\Support\EnumUtil;

enum GroupType: int
{
    use EnumUtil;

    case ADULT = 0;
    case CHILD = 1;
}
