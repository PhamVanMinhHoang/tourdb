<?php

namespace Vietiso\Modules\Payment\DTOs\Request;

use Vietiso\Core\Database\Model\Builder;
use Vietiso\Core\ValidatedDTO\Rules\Bail;
use Vietiso\Core\ValidatedDTO\Rules\Exists;
use Vietiso\Core\ValidatedDTO\Rules\Nullable;
use Vietiso\Core\ValidatedDTO\Rules\Required;
use Vietiso\Core\ValidatedDTO\Rules\TypeFloat;
use Vietiso\Core\ValidatedDTO\Rules\TypeInteger;
use Vietiso\Core\ValidatedDTO\Rules\TypeString;
use Vietiso\Core\ValidatedDTO\ValidatedDTO;
use Vietiso\Modules\Booking\Models\Booking;
use Vietiso\Modules\Common\Models\Currency;
use Vietiso\Modules\Customer\Models\Customer;
use Vietiso\Modules\Payment\Models\PaymentMethod;

#[\AllowDynamicProperties]
class PaymentDTO extends ValidatedDTO
{
    #[Bail]
    #[Required()]
    #[Exists(Booking::class)]
    public $booking_id;

    #[Bail]
    #[Nullable]
    #[Exists(Customer::class, where: 'checkCustomerExist')]
    public $customer_id = 0;

    #[Bail]
    #[Required()]
    #[TypeFloat()]
    public $price;

    #[Bail]
    #[Required()]
    #[Exists(PaymentMethod::class)]
    public $payment_method_id;

    #[Bail]
    #[Nullable]
    #[TypeString()]
    public $transaction_code;

    #[Bail]
    #[Nullable]
    #[TypeInteger()]
    #[Exists(Currency::class)]
    public $currency_id = 1299;

    public static function checkCustomerExist(Builder $query, $value)
    {
        if ($value == 0) {
            $query->orWhereRaw('true');
        }
    }
}