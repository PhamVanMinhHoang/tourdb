<?php

namespace Vietiso\Modules\Ward\Models;

use Vietiso\Core\Database\Model\Model;

class Ward extends Model
{
    protected string $table = 'wards';
    protected ?string $primaryKey = 'id';
    protected bool $incrementing = false;
}
