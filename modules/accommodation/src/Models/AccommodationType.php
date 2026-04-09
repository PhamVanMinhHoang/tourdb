<?php

namespace Vietiso\Modules\Accommodation\Models;

use Vietiso\Core\Database\Model\Model;

class AccommodationType extends Model
{
    protected string $table = 'accommodation_types';
    protected ?string $primaryKey = 'id';
}