<?php

namespace Vietiso\Modules\Booking\DTOs;

use Vietiso\Core\ValidatedDTO\Rules\Exists;
use Vietiso\Core\ValidatedDTO\Rules\Min;
use Vietiso\Core\ValidatedDTO\Rules\Required;
use Vietiso\Core\ValidatedDTO\Rules\TypeInteger;
use Vietiso\Core\ValidatedDTO\ValidatedDTO;
use Vietiso\Modules\Ticket\Models\TicketPrice;

class BookingTicketPriceDTO extends ValidatedDTO
{
    #[Required()]
    #[Exists(TicketPrice::class)]
    public $ticket_price_id;

    #[Required()]
    #[TypeInteger()]
    #[Min(1)]
    public $quantity;
}
