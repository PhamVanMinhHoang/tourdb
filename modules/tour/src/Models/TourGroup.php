<?php

namespace Vietiso\Modules\Tour\Models;

use Vietiso\Core\Database\Model\Casts\AsBoolean;
use Vietiso\Core\Database\Model\Casts\AsString;
use Vietiso\Core\Database\Model\Model;
use Vietiso\Core\Snowflake\Facade\Snowflake;

class TourGroup extends Model
{
    protected string $table = 'tour_groups';

    protected ?string $primaryKey = 'id';

    protected bool $incrementing = false;

    protected array $casts = [
        'id' => AsString::class,
        'tour_id' => AsString::class,
    ];

    public function newUniqueId()
    {
        return Snowflake::id();
    }
}