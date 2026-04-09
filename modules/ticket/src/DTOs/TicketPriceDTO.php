<?php

namespace Vietiso\Modules\Ticket\DTOs;

use Vietiso\Core\ValidatedDTO\Rules\TypeEnum;
use Vietiso\Core\ValidatedDTO\Rules\Nullable;
use Vietiso\Core\ValidatedDTO\Rules\Required;
use Vietiso\Core\ValidatedDTO\Rules\TypeFloat;
use Vietiso\Core\ValidatedDTO\Rules\TypeInteger;
use Vietiso\Core\ValidatedDTO\Rules\TypeList;
use Vietiso\Core\ValidatedDTO\Rules\TypeString;
use Vietiso\Core\ValidatedDTO\ValidatedDTO;
use Vietiso\Modules\Common\Enums\Language;

class TicketPriceDTO extends ValidatedDTO
{
    #[Required()]
    #[TypeInteger()]
    public $place_object_id;

    #[Required()]
    #[TypeString()]
    public $sale_date;

    #[Required()]
    #[TypeFloat()]
    public $price_individual = 0;

    #[Nullable()]
    #[TypeFloat()]
    public $price_group = 0;

    #[Nullable()]
    #[TypeFloat()]
    public $price_travel_agent = 0;

    #[Nullable()]
    #[TypeEnum(Language::class)]
    public $lang_id;

    #[Required()]
    #[TypeInteger()]
    public $type_week;

    #[Nullable()]
    #[TypeInteger()]
    public $quantity;

    #[Nullable()]
    #[TypeInteger()]
    public $is_locked = 0;

    #[Nullable()]
    #[TypeInteger()]
    public $is_default = 0;
}
