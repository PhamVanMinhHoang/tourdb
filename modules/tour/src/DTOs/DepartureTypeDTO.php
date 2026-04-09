<?php

namespace Vietiso\Modules\Tour\DTOs;

use Vietiso\Core\ValidatedDTO\Rules\Required;
use Vietiso\Core\ValidatedDTO\Rules\TypeEnum;
use Vietiso\Core\ValidatedDTO\ValidatedDTO;
use Vietiso\Modules\Tour\Enums\DepartureType;

class DepartureTypeDTO extends ValidatedDTO
{
    #[Required]
    #[TypeEnum(DepartureType::class)]
    public $departure_type;
}