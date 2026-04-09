<?php

namespace Vietiso\Modules\Ticket\Models;

use Vietiso\Core\Context\Context;
use Vietiso\Core\Database\Attributes\Event;
use Vietiso\Core\Database\Model\Casts\AsString;
use Vietiso\Core\Database\Model\Model;
use Vietiso\Core\Snowflake\Facade\Snowflake;
use Vietiso\Modules\Common\Casts\PriceCast;

class TicketPrice extends Model
{
    protected string $table = 'ticket_prices';
    protected ?string $primaryKey = 'id';
    protected bool $incrementing = false;

    protected array $casts = [
        'id'                    => AsString::class,
        'ticket_price_id'       => AsString::class,
        'price_individual'      => PriceCast::class,
        'price_group'           => PriceCast::class,
        'price_travel_agent'    => PriceCast::class,
    ];

    public function newUniqueId()
    {
        return Snowflake::id();
    }

    #[Event('creating')]
    public static function createTicketPrice(Model $model)
    {
        if (empty($model->created_user_id)) {
            $user = Context::get('user');
            $created_user_id = $user['user_id'];
            $model->created_user_id = $created_user_id;
        }
    }
}
