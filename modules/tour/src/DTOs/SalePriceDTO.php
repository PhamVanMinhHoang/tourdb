<?php

namespace Vietiso\Modules\Tour\DTOs;

use Vietiso\Core\ValidatedDTO\Rules\Exists;
use Vietiso\Core\ValidatedDTO\Rules\Required;
use Vietiso\Core\ValidatedDTO\Rules\TypeEnum;
use Vietiso\Core\ValidatedDTO\Rules\TypeFloat;
use Vietiso\Core\ValidatedDTO\ValidatedDTO;
use Vietiso\Modules\Tour\Enums\TourClassification;
use Vietiso\Modules\Tour\Models\TourGroup;

class SalePriceDTO extends ValidatedDTO
{
    #[Required()]
    #[TypeEnum(TourClassification::class)]
    public $level_id;

    #[Required()]
    #[Exists(TourGroup::class)]
    public $group_id;

    #[Required()]
    #[TypeFloat()]
    public $price_nett;

    #[Required()]
    #[TypeFloat()]
    public $price_retail;

    #[Required()]
    #[TypeFloat()]
    public $price_agent;

    #[Required()]
    #[TypeFloat()]
    public $price_alliance;
}