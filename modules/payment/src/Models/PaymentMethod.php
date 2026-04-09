<?php

namespace Vietiso\Modules\Payment\Models;

use Vietiso\Core\Context\Context;
use Vietiso\Core\Database\Attributes\Event;
use Vietiso\Core\Database\Model\Casts\AsSerialize;
use Vietiso\Core\Database\Model\Casts\AsString;
use Vietiso\Core\Database\Model\Model;
use Vietiso\Core\Snowflake\Facade\Snowflake;

class PaymentMethod extends Model
{
    protected string $table = 'payment_methods';

    protected bool $incrementing = false;

    protected array $casts = [
        'id' => AsString::class,
        'config' => AsSerialize::class
    ];

    public function newUniqueId()
    {
        return Snowflake::id();
    }

    #[Event('creating')]
    public static function createToPaymentMethod(Model $model)
    {
        if (empty($model->business_id)) {
            $model->business_id = Context::get('user.business_id');
        }

        if (empty($model->created_user_id)) {
            $model->created_user_id = Context::get('user.user_id');
        }
    }
}