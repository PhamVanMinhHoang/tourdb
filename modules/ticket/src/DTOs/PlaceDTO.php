<?php

namespace Vietiso\Modules\Ticket\DTOs;

use Vietiso\Core\ValidatedDTO\Rules\Image;
use Vietiso\Core\ValidatedDTO\Rules\TypeEnum;
use Vietiso\Core\ValidatedDTO\Rules\Nullable;
use Vietiso\Core\ValidatedDTO\Rules\Numeric;
use Vietiso\Core\ValidatedDTO\Rules\Required;
use Vietiso\Core\ValidatedDTO\Rules\Size;
use Vietiso\Core\ValidatedDTO\Rules\TypeFloat;
use Vietiso\Core\ValidatedDTO\Rules\TypeInteger;
use Vietiso\Core\ValidatedDTO\Rules\TypeList;
use Vietiso\Core\ValidatedDTO\Rules\TypeString;
use Vietiso\Core\ValidatedDTO\Rules\Unique;
use Vietiso\Core\ValidatedDTO\ValidatedDTO;
use Vietiso\Modules\Common\Enums\Language;
use Vietiso\Modules\Ticket\Models\Place;

class PlaceDTO extends ValidatedDTO
{
    #[Required]
    #[TypeString()]
    #[Unique(Place::class, 'title', 'whereUniquePlace', 'Place title already exists!')]
    public $title;

    public static function whereUniquePlace($query, $value, $values)
    {
        if (isset($values['place'])) {
            $query->where('id', $values['place'], '!=');
        }
    }

    #[Nullable()]
    #[TypeString()]
    public $slug;

    #[Nullable()]
    #[TypeString()]
    public $intro;

    #[Nullable()]
    #[TypeString()]
    public $email;

    #[Nullable()]
    #[TypeString()]
    public $phone;

    #[Required()]
    #[TypeString()]
    public $address;

    #[Required()]
    #[TypeString()]
    public $address_full;

    #[Required()]
    #[TypeInteger()]
    public $country_id;

    #[Nullable()]
    #[TypeInteger()]
    public $province_id;

    #[Nullable()]
    #[TypeInteger()]
    public $ward_id;

    #[Nullable()]
    #[TypeString()]
    public $map_lat;

    #[Nullable()]
    #[TypeString()]
    public $map_lng;

    #[Nullable()]
    #[Image()]
    #[Size('5MB')]
    public $image;

    #[Nullable()]
    #[Image()]
    #[Size('5MB')]
    public $logo;

    #[Nullable()]
    #[Image()]
    #[Size('5MB')]
    public $banner;

    #[Nullable()]
    #[TypeInteger()]
    public $is_top = 0;

    #[Nullable()]
    #[TypeString()]
    public $ms_date;

    #[Nullable()]
    #[TypeString()]
    public $ms_time;

    #[Required()]
    #[TypeString()]
    public $protocol_url;

    #[Required()]
    #[TypeString()]
    public $website_url;

    #[Nullable()]
    #[TypeString()]
    public $link_vr;

    #[Nullable()]
    #[TypeEnum(Language::class)]
    public $lang_id;

    #[Nullable()]
    #[TypeString()]
    public $weekday;

    #[Nullable()]
    #[TypeString()]
    public $weekend;

    #[Nullable()]
    #[TypeString()]
    public $condition_entry;
}