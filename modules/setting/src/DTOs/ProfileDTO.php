<?php

namespace Vietiso\Modules\Setting\DTOs;

use Vietiso\Core\ValidatedDTO\ValidatedDTO;
use Vietiso\Core\ValidatedDTO\Rules\Nullable;
use Vietiso\Core\ValidatedDTO\Rules\TypeString;
use Vietiso\Core\ValidatedDTO\Rules\TypeInteger;
use Vietiso\Core\ValidatedDTO\Rules\Email;
use Vietiso\Core\ValidatedDTO\Rules\TypeList;
use Vietiso\Core\ValidatedDTO\Rules\Required;

// DTO cho Profile data
class ProfileDTO extends ValidatedDTO
{
    #[Nullable]
    #[TypeInteger]
    public $id;

    #[Nullable]
    #[TypeInteger]
    public $business_id;

    #[Nullable]
    #[TypeString]
    public $name;

    #[Nullable]
    #[Email]
    public $email;

    #[Nullable]
    #[TypeString]
    public $phonenumber;

    #[Nullable]
    #[TypeString]
    public $position;

    #[Nullable]
    #[TypeString]
    public $image;

    #[Nullable]
    #[TypeInteger]
    public $subscribe_news;

    #[Nullable]
    #[TypeList]
    public $more_information;

    #[Nullable]
    #[TypeString]
    public $zalo_phone;
}

// DTO cho update profile field
class UpdateProfileFieldDTO extends ValidatedDTO
{
    #[Required]
    #[TypeString]
    public $p_field;

    #[Required]
    public $value;

    #[Nullable]
    #[TypeString]
    public $old_password;

    #[Nullable]
    #[TypeInteger]
    public $p_field_id;
}
