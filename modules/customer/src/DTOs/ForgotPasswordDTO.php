<?php

namespace Vietiso\Modules\Customer\DTOs;

use Vietiso\Core\App;
use Vietiso\Core\ValidatedDTO\Rules\Custom;
use Vietiso\Core\ValidatedDTO\Rules\Email;
use Vietiso\Core\ValidatedDTO\Rules\Required;
use Vietiso\Core\ValidatedDTO\ValidatedDTO;
use Vietiso\Modules\Customer\Services\Interfaces\CustomerServiceInterface;

class ForgotPasswordDTO extends ValidatedDTO
{
    #[Required]
    #[Email]
    #[Custom('checkEmailExist', 'The email does not exist.')]
    public $email;

    public static function checkEmailExist(mixed &$value): bool
    {
        return App::service(CustomerServiceInterface::class)->checkExistEmail($value);
    }
}