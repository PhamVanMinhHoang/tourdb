<?php

namespace Vietiso\Modules\Tour\DTOs;

use Vietiso\Core\ValidatedDTO\Rules\Exists;
use Vietiso\Core\ValidatedDTO\Rules\Nullable;
use Vietiso\Core\ValidatedDTO\Rules\Required;
use Vietiso\Core\ValidatedDTO\Rules\TypeEnum;
use Vietiso\Core\ValidatedDTO\Rules\TypeFloat;
use Vietiso\Core\ValidatedDTO\Rules\TypeInteger;
use Vietiso\Core\ValidatedDTO\Rules\TypeString;
use Vietiso\Core\ValidatedDTO\ValidatedDTO;
use Vietiso\Modules\Tour\Enums\CustomerType;
use Vietiso\Modules\Tour\Models\TourGroup;

class DefaultGroupPriceDTO extends ValidatedDTO
{
    #[Required]
    #[TypeInteger]
    #[Exists(TourGroup::class)]
    public $group_id;

    #[Nullable]
    #[TypeInteger]
    public $sale_date_id = 0;

    #[Required]
    #[TypeEnum(CustomerType::class)]
    public $customer_type;
    
    #[Nullable]
    #[TypeFloat]
    public $price = 0;

    #[Nullable]
    #[TypeInteger]
    public $level_id = 0;
}