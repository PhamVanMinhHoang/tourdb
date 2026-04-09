<?php

namespace Vietiso\Modules\Booking\DTOs;

use Vietiso\Core\ValidatedDTO\Rules\Email;
use Vietiso\Core\ValidatedDTO\Rules\Exists;
use Vietiso\Core\ValidatedDTO\Rules\Nullable;
use Vietiso\Core\ValidatedDTO\Rules\Phone;
use Vietiso\Core\ValidatedDTO\Rules\Required;
use Vietiso\Core\ValidatedDTO\Rules\TypeEnum;
use Vietiso\Core\ValidatedDTO\Rules\TypeInteger;
use Vietiso\Core\ValidatedDTO\Rules\TypeList;
use Vietiso\Core\ValidatedDTO\Rules\TypeString;
use Vietiso\Core\ValidatedDTO\ValidatedDTO;
use Vietiso\Modules\Booking\Enums\CustomerType;
use Vietiso\Modules\Tour\Models\Currency;

class BookingDTO extends ValidatedDTO
{
    #[Required]
    #[TypeEnum(CustomerType::class)]
    public $customer_type;

    #[Required]
    #[TypeInteger]
    public $customer_id;

    #[Nullable]
    #[Email]
    public $email;

    #[Nullable]
    #[Phone()]
    public $phone;

    #[Nullable]
    #[TypeString()]
    public $notes;

    #[Required]
    #[Exists(Currency::class)]
    public $currency_id;

    #[Required]
    #[TypeList]
    public $exchange_rate;

    #[Required]
    #[TypeList(ExchangeRateDTO::class)]
    public $list_exchange_rate;

    #[Nullable]
    #[TypeString]
    public $note;

    #[Nullable]
    #[TypeInteger]
    public $user_assign_id = 0;

    #[Nullable]
    #[TypeString]
    public $promotion_code;
}
