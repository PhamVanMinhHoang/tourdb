<?php

namespace Vietiso\Modules\Ticket\Models;

use Vietiso\Core\Database\Model\Casts\AsString;
use Vietiso\Core\Database\Model\Model;
use Vietiso\Core\Snowflake\Facade\Snowflake;

class TicketHighlight extends Model
{
    protected string $table = 'ticket_highlights';
    protected ?string $primaryKey = 'id';
    protected bool $incrementing = false;
    public bool $timestamps = false;
    protected array $casts = [
        'id' => AsString::class
    ];

    public function newUniqueId()
    {
        return Snowflake::id();
    }
}
