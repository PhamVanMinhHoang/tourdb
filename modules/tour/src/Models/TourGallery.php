<?php

namespace Vietiso\Modules\Tour\Models;

use Vietiso\Core\Database\Model\Casts\AsString;
use Vietiso\Core\Database\Model\Model;
use Vietiso\Core\Snowflake\Facade\Snowflake;
use Vietiso\Modules\Common\Casts\ImageCast;

class TourGallery extends Model
{
    protected string $table = 'tour_galleries';

    protected ?string $primaryKey = 'id';

    protected bool $incrementing = false;

    protected array $casts = [
        'id' => AsString::class,
        'image' => ImageCast::class,
        'tour_id' => AsString::class,
    ];

    public function newUniqueId()
    {
        return Snowflake::id();
    }

}