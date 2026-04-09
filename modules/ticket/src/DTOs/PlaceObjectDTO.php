<?php

namespace Vietiso\Modules\Ticket\DTOs;

use Vietiso\Core\ValidatedDTO\Rules\Image;
use Vietiso\Core\ValidatedDTO\Rules\TypeEnum;
use Vietiso\Core\ValidatedDTO\Rules\Nullable;
use Vietiso\Core\ValidatedDTO\Rules\Numeric;
use Vietiso\Core\ValidatedDTO\Rules\Required;
use Vietiso\Core\ValidatedDTO\Rules\Size;
use Vietiso\Core\ValidatedDTO\Rules\TypeFloat;
use Vietiso\Core\ValidatedDTO\Rules\TypeInteger;
use Vietiso\Core\ValidatedDTO\Rules\TypeList;
use Vietiso\Core\ValidatedDTO\Rules\TypeString;
use Vietiso\Core\ValidatedDTO\ValidatedDTO;
use Vietiso\Modules\Common\Enums\Language;

class PlaceObjectDTO extends ValidatedDTO
{
    #[Required()]
    #[TypeInteger()]
    public $place_id;

    #[Required()]
    #[TypeString()]
    public $title;

    #[Nullable()]
    #[TypeString()]
    public $description;

    #[Nullable()]
    #[TypeInteger()]
    public $is_default = 0;

    #[Nullable()]
    #[TypeEnum(Language::class)]
    public $lang_id;

    #[Nullable()]
    #[Image()]
    #[Size('5MB')]
    #[TypeString()]
    public $image;
}
