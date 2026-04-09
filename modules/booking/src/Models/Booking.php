<?php

namespace Vietiso\Modules\Booking\Models;

use Vietiso\Core\Context\Context;
use Vietiso\Core\Database\Attributes\Accessor;
use Vietiso\Core\Database\Attributes\Event;
use Vietiso\Core\Database\Model\Casts\AsJson;
use Vietiso\Core\Database\Model\Casts\AsString;
use Vietiso\Core\Database\Model\Model;
use Vietiso\Core\Snowflake\Facade\Snowflake;
use Vietiso\Modules\Common\Casts\PriceCast;

class Booking extends Model
{
    protected string $table = 'bookings';

    protected bool $incrementing = false;

    protected array $casts = [
        'id' => AsString::class,
        'booking_id' => AsString::class,
        'list_exchange_rate' => AsJson::class,
        'total_price' => PriceCast::class,
        'total_discount' => PriceCast::class,
        'total_deposit' => PriceCast::class,
        'counter_id' => AsString::class,
    ];

    public function newUniqueId()
    {
        return Snowflake::id();
    }

    #[Event('creating')]
    public static function createBooking(Model $model)
    {
        if (Context::has('user.user_id')) {
            $model->created_user_id = Context::get('user.user_id');
        }

        if (Context::has('user.business_id')) {
            $model->business_id = Context::get('user.business_id');
        }
    }

    #[Event('updating')]
    public static function updateBooking(Model $model)
    {
        if (Context::has('user.user_id')) {
            $model->created_user_id = Context::get('user.user_id');
        }
    }
}