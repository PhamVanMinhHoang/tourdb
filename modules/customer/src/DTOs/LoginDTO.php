<?php

namespace Vietiso\Modules\Customer\DTOs;

use Vietiso\Core\ValidatedDTO\Rules\Email;
use Vietiso\Core\ValidatedDTO\Rules\Regex;
use Vietiso\Core\ValidatedDTO\Rules\Required;
use Vietiso\Core\ValidatedDTO\ValidatedDTO;

class LoginDTO extends ValidatedDTO
{
    #[Required]
    #[Email]
    public $email;

    #[Required]
    #[Regex(
        "/^(?=.*[a-z])(?=.*[A-Z]).{8,}$/",
        "Mật khẩu ít nhất 8 kí tự, bao gồm ít nhất 1 chữ hoa và 1 chữ thường."
    )]
    public $password;
}