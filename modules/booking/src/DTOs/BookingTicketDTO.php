<?php

namespace Vietiso\Modules\Booking\DTOs;

use Vietiso\Core\ValidatedDTO\Rules\Date;
use Vietiso\Core\ValidatedDTO\Rules\Exists;
use Vietiso\Core\ValidatedDTO\Rules\Nullable;
use Vietiso\Core\ValidatedDTO\Rules\Required;
use Vietiso\Core\ValidatedDTO\Rules\TypeEnum;
use Vietiso\Core\ValidatedDTO\Rules\TypeFloat;
use Vietiso\Core\ValidatedDTO\Rules\TypeInteger;
use Vietiso\Core\ValidatedDTO\Rules\TypeList;
use Vietiso\Core\ValidatedDTO\Rules\TypeString;
use Vietiso\Core\ValidatedDTO\ValidatedDTO;
use Vietiso\Modules\Payment\Enums\PaymentType;
use Vietiso\Modules\Common\Enums\PriceType;
use Vietiso\Modules\Ticket\Models\Counter;

class BookingTicketDTO extends ValidatedDTO
{
    #[Required()]
    #[TypeList(BookingTicketPriceDTO::class)]
    public $ticket_prices;

    #[Nullable]
    #[TypeInteger()]
    public $customer_id = 0;

    #[Required()]
    #[TypeEnum(PaymentType::class)]
    public $payment_type;

    #[Required()]
    #[TypeEnum(PriceType::class)]
    public $price_type = PriceType::INDIVIDUAL;

    #[Nullable()]
    #[TypeInteger()]
    public $business_id;

    #[Nullable()]
    #[TypeString()]
    public $business_tax_code;

    #[Nullable()]
    #[TypeString()]
    public $business_name;

    #[Nullable()]
    #[TypeString()]
    public $business_address;

    #[Nullable()]
    #[TypeString()]
    public $business_phone;

    #[Nullable()]
    #[TypeString()]
    public $business_email;

    #[Nullable()]
    #[TypeFloat()]
    public $discount = 0;

    #[Nullable()]
    #[Date('Y-m-d')]
    public $usage_date;

    #[Nullable()]
    #[Exists(Counter::class, 'id')]
    public $counter_id = null;
}