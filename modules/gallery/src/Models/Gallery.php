<?php

namespace Vietiso\Modules\Gallery\Models;

use Vietiso\Core\Context\Context;
use Vietiso\Core\Database\Attributes\Accessor;
use Vietiso\Core\Database\Attributes\Event;
use Vietiso\Core\Database\Attributes\Mutator;
use Vietiso\Core\Database\Model\Model;
use Vietiso\Modules\Common\Casts\ImageCast;

class Gallery extends Model
{
    protected string $table = 'galleries';

    protected ?string $primaryKey = 'id';

    protected bool $incrementing = true;

    protected array $casts = [
        'image' => ImageCast::class,
    ];

    #[Event('creating')]
    public static function createGallery(Model $model)
    {
        if (empty($model->created_user_id)) {
            $user = Context::get('user');
            $created_user_id = $user['user_id'];
            $model->created_user_id = $created_user_id;
        }
    }
}
