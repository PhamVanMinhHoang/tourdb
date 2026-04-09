<?php

namespace Vietiso\Modules\Country\Models;

use Vietiso\Core\Database\Model\Model;

class Country extends Model
{
    protected string $table = 'countries';
    protected ?string $primaryKey = 'id';
    protected bool $incrementing = false;
}
