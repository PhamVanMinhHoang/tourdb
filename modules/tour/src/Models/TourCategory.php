<?php

namespace Vietiso\Modules\Tour\Models;

use Vietiso\Core\Context\Context;
use Vietiso\Core\Database\Attributes\Event;
use Vietiso\Core\Database\Model\Casts\AsString;
use Vietiso\Core\Database\Model\Model;
use Vietiso\Core\Snowflake\Facade\Snowflake;

class TourCategory extends Model
{
    protected string $table = 'tour_categories';

    protected ?string $primaryKey = 'id';

    protected bool $incrementing = false;

    protected array $casts = [
        'id' => AsString::class,
        'translation_of' => AsString::class
    ];

    public function newUniqueId()
    {
        return Snowflake::id();
    }

    #[Event('creating')]
    public static function createTour(Model $model)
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