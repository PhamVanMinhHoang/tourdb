<?php

namespace Vietiso\Modules\Tour\DTOs;

use Vietiso\Core\ValidatedDTO\Rules\Required;
use Vietiso\Core\ValidatedDTO\Rules\TypeEnum;
use Vietiso\Core\ValidatedDTO\ValidatedDTO;
use Vietiso\Modules\Tour\Enums\FinalPaymentTime;

class FinalPaymentTimeDTO extends ValidatedDTO
{
    #[Required]
    #[TypeEnum(FinalPaymentTime::class)]
    public $final_payment_time = 0;
}