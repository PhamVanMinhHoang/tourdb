<?php

namespace Vietiso\Modules\Payment\Models;

use Vietiso\Core\Context\Context;
use Vietiso\Core\Database\Attributes\Event;
use Vietiso\Core\Database\Model\Casts\AsString;
use Vietiso\Core\Database\Model\Model;
use Vietiso\Core\Snowflake\Facade\Snowflake;
use Vietiso\Modules\Common\Casts\PriceCast;

class Payment extends Model
{
    protected string $table = 'payments';

    protected bool $incrementing = false;

    protected array $casts = [
        'id' => AsString::class,
        'price' => PriceCast::class
    ];

    public function newUniqueId()
    {
        return Snowflake::id();
    }

    #[Event('creating')]
    public static function createToPaymentMethod(Model $model)
    {
        if (empty($model->created_user_id) && !empty($userId = Context::get('user.user_id'))) {
            $model->created_user_id = $userId;
        }
    }
}