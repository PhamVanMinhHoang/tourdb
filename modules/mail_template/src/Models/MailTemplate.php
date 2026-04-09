<?php

namespace Vietiso\Modules\MailTemplate\Models;

use Vietiso\Core\Context\Context;
use Vietiso\Core\Database\Attributes\Event;
use Vietiso\Core\Database\Model\Model;
use Vietiso\Modules\Common\Traits\Sortable;

class MailTemplate extends Model
{
    use Sortable;
    protected string $table = 'mail_templates';
    protected ?string $primaryKey = 'id';
    protected bool $incrementing = true;

    protected array $casts = [
        // 'id' => AsString::class,
    ];

    #[Event('creating')]
    public static function createMailTemplate(Model $model)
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

    #[Event('updating')]
    public static function updateMailTemplate(Model $model)
    {
        if (Context::has('user.user_id')) {
            $model->updated_user_id = Context::get('user.user_id');
        }
    }
}