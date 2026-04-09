<?php

namespace Vietiso\Modules\Cruise\Models;

use Vietiso\Core\Database\Model\Model;

class Cruise extends Model
{
    protected string $table = 'cruises';

    protected ?string $primaryKey = 'id';

    protected array $fillable = [
        'title',
        'slug',
        'rating',
        'province',
        'district',
        'address',
        'email',
        'phone',
        'website',
        'introduction',
        'status',
        'cover_image',
        'logo',
        'order_no',
        'is_active',
    ];


    protected array $casts = [
        'cover_image' => 'json',
        'logo'        => 'json',
    ];

    public function getFillable(): array
    {
        return $this->fillable;
    }
}
