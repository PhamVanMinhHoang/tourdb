<?php

namespace Vietiso\Modules\User\DTOs;

use Vietiso\Core\ValidatedDTO\Rules\Email;
use Vietiso\Core\ValidatedDTO\Rules\Required;
use Vietiso\Core\ValidatedDTO\Rules\TypeString;
use Vietiso\Core\ValidatedDTO\ValidatedDTO;

class LoginDTO extends ValidatedDTO
{
    #[Required()]
    #[Email()]
    public $user_name;

    #[Required()]
    #[TypeString()]
    public $user_password;
}
