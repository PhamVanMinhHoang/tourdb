<?php

namespace Vietiso\Modules\Ticket\Models;

use Vietiso\Core\Context\Context;
use Vietiso\Core\Database\Attributes\Accessor;
use Vietiso\Core\Database\Attributes\Event;
use Vietiso\Core\Database\Attributes\Mutator;
use Vietiso\Core\Database\Model\Casts\AsString;
use Vietiso\Core\Database\Model\Model;
use Vietiso\Core\Snowflake\Facade\Snowflake;
use Vietiso\Modules\Common\Casts\ImageCast;
use Vietiso\Modules\Common\Traits\Sortable;

class Ticket extends Model
{
    use Sortable;
    protected string $table = 'tickets';
    protected ?string $primaryKey = 'id';
    protected bool $incrementing = false;
    protected array $casts = [
        'id'                    => AsString::class,
        'ticket_id'             => AsString::class,
        'image'                 => ImageCast::class,
        'place_object_image'    => ImageCast::class,
    ];

    public function newUniqueId()
    {
        return Snowflake::id();
    }

    #[Event('creating')]
    public static function createTicket(Model $model)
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
