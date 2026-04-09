<?php

namespace Vietiso\Modules\Booking\Models;

use Vietiso\Core\Context\Context;
use Vietiso\Core\Database\Attributes\Event;
use Vietiso\Core\Database\Model\Casts\AsString;
use Vietiso\Core\Database\Model\Model;
use Vietiso\Core\Snowflake\Facade\Snowflake;
use Vietiso\Modules\Common\Casts\PriceCast;

class BookingItem extends Model
{
    protected string $table = 'booking_items';

    protected bool $incrementing = false;

    protected array $casts = [
        'id' => AsString::class,
        'tax' => PriceCast::class,
        'discount' => PriceCast::class,
        'price_nett' => PriceCast::class,
        'price_sale_before_tax' => PriceCast::class,
        'price_sale_after_tax' => PriceCast::class,
        'price_nett_extra' => PriceCast::class,
        'price_sale_extra' => PriceCast::class,
        'total_sale_before_tax' => PriceCast::class,
        'total_sale_after_tax' => PriceCast::class,
    ];

    public function newUniqueId()
    {
        return Snowflake::id();
    }

    #[Event('creating')]
    public static function createBookingItem(Model $model)
    {
        $user = Context::get('user');
        if (!empty($user)) {
            $business_id = $user['business_id'];
            $model->business_id = $business_id;
        }
    }
}