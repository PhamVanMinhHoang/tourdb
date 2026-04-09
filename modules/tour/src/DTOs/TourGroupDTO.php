<?php

namespace Vietiso\Modules\Tour\DTOs;

use Vietiso\Core\ValidatedDTO\Rules\Exists;
use Vietiso\Core\ValidatedDTO\Rules\Required;
use Vietiso\Core\ValidatedDTO\Rules\TypeEnum;
use Vietiso\Core\ValidatedDTO\Rules\TypeInteger;
use Vietiso\Core\ValidatedDTO\Rules\TypeString;
use Vietiso\Core\ValidatedDTO\ValidatedDTO;
use Vietiso\Modules\Tour\Enums\GroupType;
use Vietiso\Modules\Tour\Models\Tour;
use Vietiso\Modules\Tour\Rules\RangeGroup;

class TourGroupDTO extends ValidatedDTO
{
    #[Required()]
    #[TypeString()]
    public $name;

    #[Required()]
    #[TypeInteger()]
    #[Exists(Tour::class)]
    public $tour_id;

    #[Required()]
    #[TypeInteger()]
    #[RangeGroup()]
    public $from;
    
    #[Required()]
    #[TypeInteger()]
    public $to;

    #[Required()]
    #[TypeEnum(GroupType::class)]
    public $group_type;
}