<?php

namespace Vietiso\Modules\Ticket\Models;

use Vietiso\Core\Database\Model\Casts\AsString;
use Vietiso\Core\Database\Model\Model;
use Vietiso\Core\Snowflake\Facade\Snowflake;

class TicketObject extends Model
{
    protected string $table = 'ticket_objects';
    protected ?string $primaryKey = null;
    protected bool $incrementing = false;
    public bool $timestamps = false;
}