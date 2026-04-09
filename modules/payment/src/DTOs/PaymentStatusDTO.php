<?php

namespace Vietiso\Modules\Payment\DTOs;

use Vietiso\Core\BaseDTO\BaseDTO;
use Vietiso\Core\Date\Date;
use Vietiso\Modules\Payment\Enums\PaymentStatus;

class PaymentStatusDTO extends BaseDTO
{
    public PaymentStatus $status;

    public ?string $transactionCode = null;

    public ?Date $transactionDate = null;
}
