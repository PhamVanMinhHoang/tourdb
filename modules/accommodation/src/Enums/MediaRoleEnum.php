<?php

namespace Vietiso\Modules\Accommodation\Enums;

use Vietiso\Core\Support\EnumUtil;

enum MediaRoleEnum: string
{
    use EnumUtil;

    case COVER = 'cover';
    case GALLERY = 'gallery';

}
