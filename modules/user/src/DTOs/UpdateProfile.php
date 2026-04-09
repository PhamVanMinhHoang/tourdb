<?php

namespace Vietiso\Modules\User\DTOs;

use Vietiso\Core\ValidatedDTO\Rules\Email;
use Vietiso\Core\ValidatedDTO\Rules\Phone;
use Vietiso\Core\ValidatedDTO\Rules\Required;
use Vietiso\Core\ValidatedDTO\Rules\TypeString;
use Vietiso\Core\ValidatedDTO\ValidatedDTO;

class UpdateProfile extends ValidatedDTO
{
    #[Required()]
    #[TypeString()]
    public $avatar;

    #[Required()]
    #[TypeString()]
    public $name;

    #[Required()]
    #[Email()]
    public $email;

    #[Required()]
    #[Phone('vn')]
    public $phone;

    #[Required()]
    #[Phone('vn')]
    public $zalo_phone;

    #[Required()]
    #[TypeString()]
    public $position;

    #[Required()]
    #[TypeString()]
    public $password;
}