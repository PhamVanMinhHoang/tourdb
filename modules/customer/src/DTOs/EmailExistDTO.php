<?php

namespace Vietiso\Modules\Customer\DTOs;

use Vietiso\Core\ValidatedDTO\Rules\Email;
use Vietiso\Core\ValidatedDTO\Rules\Required;
use Vietiso\Core\ValidatedDTO\ValidatedDTO;

class EmailExistDTO extends ValidatedDTO
{
    #[Required]
    #[Email]
    public $email;
}