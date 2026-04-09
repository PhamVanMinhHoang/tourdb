<?php

namespace Vietiso\Modules\Setting\DTOs;

use Vietiso\Core\ValidatedDTO\ValidatedDTO;
use Vietiso\Core\ValidatedDTO\Rules\Nullable;
use Vietiso\Core\ValidatedDTO\Rules\TypeString;
use Vietiso\Core\ValidatedDTO\Rules\TypeInteger;
use Vietiso\Core\ValidatedDTO\Rules\TypeAssociativeArray;

/**
 * DTO cho update business profile
 */
class UpdateBusinessDTO extends ValidatedDTO
{
    #[Nullable]
    #[TypeString]
    public $companyname;

    #[Nullable]
    #[TypeString]
    public $brand_name;

    #[Nullable]
    #[TypeString]
    public $business_code;

    #[Nullable]
    #[TypeString]
    public $legal_representation;

    #[Nullable]
    #[TypeString]
    public $position;

    #[Nullable]
    #[TypeString]
    public $position_en;

    #[Nullable]
    #[TypeString]
    public $contact_phone;

    #[Nullable]
    #[TypeString]
    public $zalo_phone;

    #[Nullable]
    #[TypeString]
    public $contact_email;

    #[Nullable]
    #[TypeString]
    public $address;

    #[Nullable]
    #[TypeString]
    public $description;

    #[Nullable]
    #[TypeString]
    public $intro;

    #[Nullable]
    #[TypeString]
    public $city_id;

    #[Nullable]
    #[TypeString]
    public $key_market;

    #[Nullable]
    #[TypeString]
    public $potential_market;

    #[Nullable]
    #[TypeString]
    public $personnel;

    #[Nullable]
    #[TypeString]
    public $title_personnel;

    #[Nullable]
    #[TypeAssociativeArray]
    public $social;
}
