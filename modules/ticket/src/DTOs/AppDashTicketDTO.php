<?php

namespace Vietiso\Modules\Ticket\DTOs;

use Vietiso\Core\ValidatedDTO\Rules\Date;
use Vietiso\Core\ValidatedDTO\Rules\Exists;
use Vietiso\Core\ValidatedDTO\Rules\Required;
use Vietiso\Core\ValidatedDTO\ValidatedDTO;
use Vietiso\Modules\Ticket\Models\Place;

class AppDashTicketDTO extends ValidatedDTO
{
    #[Required()]
    #[Exists(Place::class)]
    public $place_id;

    #[Required()]
    #[Date()]
    public $date;
}
