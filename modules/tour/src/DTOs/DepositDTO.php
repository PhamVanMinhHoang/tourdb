<?php

namespace Vietiso\Modules\Tour\DTOs;

use Vietiso\Core\ValidatedDTO\Rules\Max;
use Vietiso\Core\ValidatedDTO\Rules\Min;
use Vietiso\Core\ValidatedDTO\Rules\Required;
use Vietiso\Core\ValidatedDTO\Rules\TypeInteger;
use Vietiso\Core\ValidatedDTO\ValidatedDTO;

class DepositDTO extends ValidatedDTO
{
    #[Required]
    #[TypeInteger]
    #[Min(0)]
    #[Max(100)]
    public $deposit = 0;
}