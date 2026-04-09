<?php

namespace Vietiso\Modules\Tour\DTOs;

use Vietiso\Core\ValidatedDTO\Rules\Required;
use Vietiso\Core\ValidatedDTO\Rules\TypeBoolean;
use Vietiso\Core\ValidatedDTO\ValidatedDTO;

class ActiveDTO extends ValidatedDTO
{
    #[Required()]
    #[TypeBoolean()]
    public $is_active;
}
