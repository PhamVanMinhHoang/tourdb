<?php

namespace Vietiso\Modules\Tour\DTOs;

use Vietiso\Core\ValidatedDTO\Rules\TypeEnum;
use Vietiso\Core\ValidatedDTO\Rules\Nullable;
use Vietiso\Core\ValidatedDTO\Rules\Required;
use Vietiso\Core\ValidatedDTO\Rules\TypeFloat;
use Vietiso\Core\ValidatedDTO\Rules\TypeString;
use Vietiso\Core\ValidatedDTO\ValidatedDTO;
use Vietiso\Modules\Common\Enums\Language;
use Vietiso\Modules\Tour\Enums\TourType;

class TourOverviewDTO extends ValidatedDTO
{
    #[Required()]
    #[TypeEnum(TourType::class)]
    public $tour_type;

    #[Required()]
    #[TypeString()]
    public $title;

    #[Required()]
    #[TypeString()]
    public $slug;

    #[Required()]
    #[TypeString()]
    public $trip_code;

    #[Required()]
    #[TypeFloat()]
    public $number_day;

    #[Required()]
    #[TypeFloat()]
    public $number_night;

    #[Required()]
    #[TypeString()]
    public $image;

    #[Required()]
    #[TypeEnum(Language::class)]
    public $lang_id;

    #[Nullable()]
    #[TypeString()]
    public $program_file = null;

    #[Nullable()]
    #[TypeString()]
    public $transport = null;
}
