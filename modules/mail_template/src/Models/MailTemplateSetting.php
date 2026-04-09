<?php

namespace Vietiso\Modules\MailTemplate\Models;

use Vietiso\Core\Database\Model\Model;

class MailTemplateSetting extends Model
{
    protected string $table = 'email_settings';
    protected ?string $primaryKey = 'id';

    protected $fillable = [
        'key',
        'value',
        'created_at',
        'updated_at',
    ];

    protected array $casts = [
        'id' => 'int',
        'key' => 'string',
        'value' => 'string',
    ];
}
