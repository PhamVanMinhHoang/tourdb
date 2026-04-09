<?php

namespace Vietiso\Modules\Ticket\Models;

use Vietiso\Core\Database\Model\Model;

class CounterPotentialContact extends Model
{
    protected string $table = 'counter_potential_contacts';

    protected ?string $primaryKey = null;

    protected bool $incrementing = false;

    public bool $timestamps = false;
}