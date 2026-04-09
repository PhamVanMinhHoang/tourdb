<?php

namespace Vietiso\Modules\User\DTOs;

use Vietiso\Core\ValidatedDTO\Rules\Email;
use Vietiso\Core\ValidatedDTO\Rules\Phone;
use Vietiso\Core\ValidatedDTO\Rules\Required;
use Vietiso\Core\ValidatedDTO\ValidatedDTO;

class RegisterDTO extends ValidatedDTO
{
    #[Required()]
    public $business_code;

    #[Required()]
    public $companyname;

    #[Required()]
    public $fullname;

    #[Required()]
    #[Email()]
    public $email_user;

    #[Required()]
    #[Phone()]
    public $phone_user;
}