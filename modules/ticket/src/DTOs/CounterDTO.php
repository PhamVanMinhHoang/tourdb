<?php

namespace Vietiso\Modules\Ticket\DTOs;

use Vietiso\Core\ValidatedDTO\Rules\Image;
use Vietiso\Core\ValidatedDTO\Rules\TypeEnum;
use Vietiso\Core\ValidatedDTO\Rules\Nullable;
use Vietiso\Core\ValidatedDTO\Rules\Required;
use Vietiso\Core\ValidatedDTO\Rules\Size;
use Vietiso\Core\ValidatedDTO\Rules\TypeFloat;
use Vietiso\Core\ValidatedDTO\Rules\TypeInteger;
use Vietiso\Core\ValidatedDTO\Rules\TypeList;
use Vietiso\Core\ValidatedDTO\Rules\TypeString;
use Vietiso\Core\ValidatedDTO\Rules\Unique;
use Vietiso\Core\ValidatedDTO\ValidatedDTO;
use Vietiso\Modules\Common\Enums\Language;
use Vietiso\Modules\Ticket\Models\Counter;

class CounterDTO extends ValidatedDTO
{

    #[Required()]
    #[TypeInteger()]
    public $place_id;

    #[Nullable()]
    #[Image()]
    #[Size('5MB')]
    public $image;

    #[Required]
    #[TypeString()]
    public $title;

    #[Nullable()]
    #[TypeString()]
    public $description;

    #[Nullable()]
    #[TypeString()]
    public $location;

    #[Nullable()]
    #[TypeString()]
    public $ip_mask;

    #[Nullable()]
    #[TypeEnum(Language::class)]
    public $lang_id;

    #[Nullable()]
    #[TypeInteger()]
    public $is_active = 0;
}