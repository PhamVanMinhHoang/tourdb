<?php

namespace Vietiso\Modules\Tour\Models;

use Vietiso\Core\Database\Model\Casts\AsString;
use Vietiso\Core\Database\Model\Model;
use Vietiso\Core\Snowflake\Facade\Snowflake;

class ItineraryDestination extends Model
{
    protected string $table = 'itinerary_destinations';

    protected bool $incrementing = false;

    protected array $casts = [
        'id' => AsString::class,
        'itinerary_id' => AsString::class,
    ];

    public function newUniqueId()
    {
        return Snowflake::id();
    }
}