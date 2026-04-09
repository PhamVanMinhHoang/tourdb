<?php

namespace Vietiso\Modules\Tour\DTOs;

use Vietiso\Core\ValidatedDTO\Rules\Bail;
use Vietiso\Core\ValidatedDTO\Rules\Exists;
use Vietiso\Core\ValidatedDTO\Rules\Nullable;
use Vietiso\Core\ValidatedDTO\Rules\Required;
use Vietiso\Core\ValidatedDTO\Rules\TypeInteger;
use Vietiso\Core\ValidatedDTO\Rules\TypeString;
use Vietiso\Core\ValidatedDTO\Rules\TypeList;
use Vietiso\Core\ValidatedDTO\ValidatedDTO;
use Vietiso\Modules\Tour\Models\Tour;

class TourItineraryDTO extends ValidatedDTO
{
    #[Bail]
    #[Required()]
    #[TypeInteger()]
    #[Exists(Tour::class, 'id')]
    public $tour_id;

    #[Nullable()]
    #[TypeString()]
    public $image;
    
    #[TypeString()]
    public $title;

    #[Nullable()]
    #[TypeList()]
    public $meal_ids;

    #[Nullable()]
    #[TypeList()]
    public $city_ids;

    #[TypeString()]
    public $content;
}
