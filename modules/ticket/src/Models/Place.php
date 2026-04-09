<?php

namespace Vietiso\Modules\Ticket\Models;

use Vietiso\Modules\Common\Casts\ImageCast;
use Vietiso\Core\Database\Attributes\Event;
use Vietiso\Core\Database\Model\Model;
use Vietiso\Core\Context\Context;

class Place extends Model
{
    protected string $table = 'places';

    protected ?string $primaryKey = 'id';

    protected bool $incrementing = true;

    protected array $casts = [
        'image' => ImageCast::class,
        'logo' => ImageCast::class,
        'banner' => ImageCast::class,
    ];

    #[Event('creating')]
    public static function createPlace(Model $model)
    {
        if (empty($model->business_id)) {
            $user = Context::get('user');
            $business_id = $user['business_id'];
            $model->business_id = $business_id;
        }

        if (empty($model->created_user_id)) {
            $user = Context::get('user');
            $created_user_id = $user['user_id'];
            $model->created_user_id = $created_user_id;
        }
    }
}
