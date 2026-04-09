<?php

namespace Vietiso\Modules\Province\Models;

use Vietiso\Core\Database\Model\Model;

class Province extends Model
{
    protected string $table = 'provinces';

    protected ?string $primaryKey = 'id';

    protected bool $incrementing = false;
}