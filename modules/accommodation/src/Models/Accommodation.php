<?php

namespace Vietiso\Modules\Accommodation\Models;

use Vietiso\Core\Database\Model\Model;

class Accommodation extends Model
{
    public string $table = 'accommodations';
    public ?string $primaryKey = 'id';
}