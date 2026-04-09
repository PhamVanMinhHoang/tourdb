<?php

namespace Vietiso\Modules\Cruise\DTOs;

use Vietiso\Core\ValidatedDTO\ValidatedDTO;
use Vietiso\Core\ValidatedDTO\Rules\Required;

class CruiseDTO extends ValidatedDTO
{
    #[Required('Vui lòng nhập tên tàu.')]
    public $title;

    public $slug;

    public $banner;
    public $rating;
    public $address;
    public $description;
    public $total_cabin;
    public $area;
    public $capacity;
    public $price;
    public $logo;
    public $email;
    public $phone;
    public $is_active;
    public $user_id;
    public $order_no;
    public $created_at;
    public $updated_at;
    public $deleted_at;
}
