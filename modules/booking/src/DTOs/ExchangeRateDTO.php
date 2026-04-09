<?php

namespace Vietiso\Modules\Booking\DTOs;

use Vietiso\Core\ValidatedDTO\Rules\Required;
use Vietiso\Core\ValidatedDTO\Rules\TypeFloat;
use Vietiso\Core\ValidatedDTO\Rules\TypeInteger;
use Vietiso\Core\ValidatedDTO\ValidatedDTO;

class ExchangeRateDTO extends ValidatedDTO
{
    #[Required()]
    #[TypeInteger()]
    public $currency_id;

    #[Required()]
    #[TypeFloat()]
    public $exchange_rate;
}