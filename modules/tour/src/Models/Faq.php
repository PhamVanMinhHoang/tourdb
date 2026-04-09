<?php

namespace Vietiso\Modules\Tour\Models;

use Vietiso\Core\Context\Context;
use Vietiso\Core\Database\Attributes\Event;
use Vietiso\Core\Database\Model\Casts\AsString;
use Vietiso\Core\Database\Model\Model;
use Vietiso\Core\Snowflake\Facade\Snowflake;

class Faq extends Model
{
    protected string $table = 'tour_faqs';

    protected bool $incrementing = false;

    protected array $casts = [
        'id' => AsString::class,
        'tour_id' => AsString::class,
    ];

    public function newUniqueId()
    {
        return Snowflake::id();
    }

    #[Event('creating')]
    public static function createTour(Model $model)
    {
        $user = Context::get('user');
        $created_user_id = $user['user_id'];
        $model->created_user_id = $created_user_id;
    }
}