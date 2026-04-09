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
use Vietiso\Core\ValidatedDTO\ValidatedDTO;
use Vietiso\Modules\Common\Enums\Language;

class TicketDTO extends ValidatedDTO
{
    #[Required()]
    #[TypeString()]
    public $title;

    #[Nullable()]
    #[TypeString()]
    public $slug;

    #[Required()]
    #[TypeInteger()]
    public $place_id;

    // #[Required()]
    // #[TypeInteger()]
    // public $business_id;

    #[Nullable()]
    #[TypeString()]
    public $code;

    #[Required()]
    #[TypeString()]
    public $intro;

    #[Nullable()]
    #[TypeString()]
    public $inclusion;

    #[Nullable()]
    #[TypeString()]
    public $exclusion;

    #[Nullable()]
    #[TypeString()]
    public $other_info;

    #[Required()]
    #[TypeString()]
    public $refund_policy;

    #[Required()]
    #[TypeString()]
    public $cancellation_policy;

    #[Nullable()]
    #[TypeString()]
    public $notes;

    #[Nullable()]
    // #[TypeList()]
    public $highlight = [];

    #[Nullable()]
    #[TypeEnum(Language::class)]
    public $lang_id;

    #[Nullable()]
    #[Image()]
    #[Size('5MB')]
    public $image;

    #[Nullable()]
    #[TypeInteger()]
    public $is_locked = 0;
}
