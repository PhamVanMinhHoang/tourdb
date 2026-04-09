<?php

namespace Vietiso\Modules\Common\Models;

use Vietiso\Core\Database\Model\Model;
use Vietiso\Modules\Common\Casts\ImageCast;

class Airline extends Model
{
    protected string $table = 'airlines';

    protected array $casts = [
        'image' => ImageCast::class,
    ];
}