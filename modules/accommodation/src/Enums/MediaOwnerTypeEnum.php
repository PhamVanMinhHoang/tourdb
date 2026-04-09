<?php

namespace Vietiso\Modules\Accommodation\Enums;

use Vietiso\Core\Support\EnumUtil;

enum MediaOwnerTypeEnum: string
{
    use EnumUtil;

    case ACCOMMODATION = 'accommodation';
    case ROOM = 'room';
    case REVIEW = 'review';
}
