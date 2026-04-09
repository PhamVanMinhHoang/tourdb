<?php

namespace Vietiso\Modules\Tour\DTOs;

use Vietiso\Core\ValidatedDTO\Rules\Min;
use Vietiso\Core\ValidatedDTO\Rules\Required;
use Vietiso\Core\ValidatedDTO\Rules\TypeFloat;
use Vietiso\Core\ValidatedDTO\ValidatedDTO;

class PriceSingleRoomDTO extends ValidatedDTO
{
    #[Required]
    #[TypeFloat()]
    #[Min(0)]
    public $price = 0;
}