<?php

namespace Vietiso\Modules\Tour\DTOs;

use Vietiso\Core\ValidatedDTO\Rules\Nullable;
use Vietiso\Core\ValidatedDTO\Rules\Required;
use Vietiso\Core\ValidatedDTO\Rules\TypeBoolean;
use Vietiso\Core\ValidatedDTO\Rules\TypeEnum;
use Vietiso\Core\ValidatedDTO\Rules\TypeInteger;
use Vietiso\Core\ValidatedDTO\Rules\TypeList;
use Vietiso\Core\ValidatedDTO\Rules\TypeString;
use Vietiso\Core\ValidatedDTO\ValidatedDTO;
use Vietiso\Modules\Common\Enums\Language;
use Vietiso\Modules\Tour\Enums\TourFormat;

class SyncTourDTO extends ValidatedDTO
{
    #[Required]
    #[TypeString()]
    public $trip_code;

    #[Required()]
    #[TypeString()]
    public $title;

    #[Nullable]
    #[TypeString()]
    public $image;

    #[Required()]
    #[TypeInteger()]
    public $number_day;

    #[Required()]
    #[TypeInteger()]
    public $number_night;

    #[Required()]
    #[TypeString()]
    public $from_country;

    #[Required()]
    #[TypeString()]
    public $from_city;

    #[Nullable]
    #[TypeInteger()]
    public $deposit;

    #[Nullable]
    #[TypeString()]
    public $note;

    #[Nullable]
    #[TypeString]
    public $highlight;

    #[Nullable]
    #[TypeString]
    public $included;

    #[Nullable]
    #[TypeString]
    public $excluded;

    #[Nullable]
    #[TypeString]
    public $cancellation_policy;

    #[Nullable]
    #[TypeBoolean]
    public $share_agent;

    #[Required]
    #[TypeEnum(Language::class)]
    public $lang_id;

    #[Nullable]
    #[TypeList(SyncItinerary::class)]
    public $itineraries;

    #[Required]
    #[TypeEnum(TourFormat::class)]
    public $tour_format;

    #[Required]
    #[TypeInteger]
    public $business_id;
}

class SyncItinerary extends ValidatedDTO
{
    #[Nullable]
    #[TypeInteger]
    public $day;

    #[Nullable]
    #[TypeString]
    public $title;

    #[Nullable]
    #[TypeString]
    public $content;

    #[Nullable]
    #[TypeString]
    public $image;

    #[Nullable]
    #[TypeList]
    public $meal_ids;

    #[Nullable]
    #[TypeList]
    public $city_ids;
}
