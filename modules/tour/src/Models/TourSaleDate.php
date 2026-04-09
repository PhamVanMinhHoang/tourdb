<?php

namespace Vietiso\Modules\Tour\Models;

use Vietiso\Core\Context\Context;
use Vietiso\Core\Database\Attributes\Event;
use Vietiso\Core\Database\Model\Casts\AsString;
use Vietiso\Core\Database\Model\Model;
use Vietiso\Core\Snowflake\Facade\Snowflake;
use Vietiso\Modules\Tour\Casts\TimeWithoutSeconds;

class TourSaleDate extends Model
{
    protected string $table = 'tour_sale_dates';

    protected bool $incrementing = false;

    protected array $casts = [
        'id' => AsString::class,
        'tour_id' => AsString::class,
        'departure_time' => TimeWithoutSeconds::class,
        'arrival_time' => TimeWithoutSeconds::class,
        'return_departure_time' => TimeWithoutSeconds::class,
        'return_arrival_time' => TimeWithoutSeconds::class,
    ];

    public function newUniqueId()
    {
        return Snowflake::id();
    }

    #[Event('creating')]
    public static function createTourSaleDate(Model $model)
    {
        if (empty($model->business_id)) {
            $user = Context::get('user');
            $business_id = $user['business_id'];
            $model->business_id = $business_id;
        }

        if (empty($model->created_user_id)) {
            $user = Context::get('user');
            $model->created_user_id = $user['user_id'];
        }
    }

    #[Event('updating')]
    public static function updateTourSaleDate(Model $model)
    {
        if (empty($model->created_user_id)) {
            $user = Context::get('user');
            $model->updated_user_id = $user['user_id'];
        }
    }

    public function withSalePrice()
    {
        $this->sale_prices = TourSalePrice::where('sale_date_id', $this->getKey())
            ->join('tour_groups', 'tour_sale_prices.group_id', 'tour_groups.id')
            ->select('tour_groups.group_type', 'tour_sale_prices.*')
            ->get();
        return $this;
    }
}