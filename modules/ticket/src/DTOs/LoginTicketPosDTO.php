<?php

namespace Vietiso\Modules\Ticket\DTOs;

use Vietiso\Core\ValidatedDTO\Rules\Required;
use Vietiso\Core\ValidatedDTO\Rules\TypeString;
use Vietiso\Core\ValidatedDTO\ValidatedDTO;

class LoginTicketPosDTO extends ValidatedDTO
{
    #[Required()]
    #[TypeString()]
    public $identifier;
}