<?php

namespace Vietiso\Modules\Customer\DTOs;

use Vietiso\Core\App;
use Vietiso\Core\ValidatedDTO\Rules\Custom;
use Vietiso\Core\ValidatedDTO\Rules\Email;
use Vietiso\Core\ValidatedDTO\Rules\Regex;
use Vietiso\Core\ValidatedDTO\Rules\Required;
use Vietiso\Core\ValidatedDTO\Rules\TypeString;
use Vietiso\Core\ValidatedDTO\ValidatedDTO;
use Vietiso\Modules\Customer\Services\Interfaces\CustomerServiceInterface;

class RegisterCustomerDTO extends ValidatedDTO
{
    #[Required]
    #[Email]
    #[Custom('checkEmailRegisted', 'The email has been registered.')]
    public $email;

    #[Required]
    #[TypeString]
    public $full_name;

    #[Required]
    #[TypeString]
    public $phone;

    #[Required]
    #[Regex(
        "/^(?=.*[a-z])(?=.*[A-Z]).{8,}$/",
        "Mật khẩu ít nhất 8 kí tự, bao gồm ít nhất 1 chữ hoa và 1 chữ thường."
    )]
    public $password;

    public static function checkEmailRegisted(mixed &$value): bool
    {
        return !App::service(CustomerServiceInterface::class)->checkExistEmail($value);
    }
}