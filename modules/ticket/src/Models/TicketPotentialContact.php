<?php

namespace Vietiso\Modules\Ticket\Models;

use Vietiso\Core\Database\Model\Model;

class TicketPotentialContact extends Model
{
    protected string $table = 'ticket_potential_contacts';
    protected ?string $primaryKey = null;
    protected bool $incrementing = false;
    public bool $timestamps = false;
}