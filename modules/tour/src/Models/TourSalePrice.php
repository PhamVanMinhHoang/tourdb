<?php

namespace Vietiso\Modules\Tour\Models;

use Vietiso\Core\Context\Context;
use Vietiso\Core\Database\Attributes\Event;
use Vietiso\Core\Database\Model\Casts\AsString;
use Vietiso\Core\Database\Model\Model;
use Vietiso\Core\Snowflake\Facade\Snowflake;
use Vietiso\Modules\Common\Casts\PriceCast;

class TourSalePrice extends Model
{
    protected string $table = 'tour_sale_prices';

    protected bool $incrementing = false;

    protected array $casts = [
        'id' => AsString::class,
        'sale_date_id' => AsString::class,
        'group_id' => AsString::class,
        'price_nett' => PriceCast::class,
        'price_retail' => PriceCast::class,
        'price_agent' => PriceCast::class,
        'price_alliance' => PriceCast::class,
    ];

    public function newUniqueId()
    {
        return Snowflake::id();
    }

    #[Event('creating')]
    public static function createTourSalePrice(Model $model)
    {
        if (empty($model->created_user_id)) {
            $user = Context::get('user');
            $created_user_id = $user['user_id'];
            $model->created_user_id = $created_user_id;
        }
    }
}