<?php

namespace Vietiso\Modules\Country\DTOs;

use Vietiso\Core\ValidatedDTO\Rules\TypeEnum;
use Vietiso\Core\ValidatedDTO\Rules\Nullable;
use Vietiso\Core\ValidatedDTO\Rules\Required;
use Vietiso\Core\ValidatedDTO\Rules\TypeFloat;
use Vietiso\Core\ValidatedDTO\Rules\TypeInteger;
use Vietiso\Core\ValidatedDTO\Rules\TypeList;
use Vietiso\Core\ValidatedDTO\Rules\TypeString;
use Vietiso\Core\ValidatedDTO\ValidatedDTO;
use Vietiso\Modules\Common\Enums\Language;

class CountryDTO extends ValidatedDTO
{
    #[Nullable]
    #[TypeList(SyncCountry::class)]
    public $countries;
}

class SyncCountry extends ValidatedDTO
{
    #[Required()]
    #[TypeString()]
    public $name;

    #[Required()]
    #[TypeString()]
    public $slug;

    #[Required()]
    #[TypeInteger()]
    public $code;

    #[Required()]
    #[TypeString()]
    public $country_code;

    #[Required()]
    #[TypeString()]
    public $currency_name;

    #[Required()]
    #[TypeString()]
    public $currency_symbol;

    #[Required()]
    #[TypeString()]
    public $region;

    #[Required()]
    #[TypeString()]
    public $lat;

    #[Required()]
    #[TypeString()]
    public $lng;

    #[Required()]
    #[TypeString()]
    public $flag_png;

    #[Required()]
    #[TypeString()]
    public $flag_svg;

    #[Required()]
    #[TypeEnum(Language::class)]
    public $lang_id;
}
