<?php

namespace Vietiso\Modules\Tour\DTOs;

use Vietiso\Core\ValidatedDTO\Rules\Required;
use Vietiso\Core\ValidatedDTO\Rules\TypeList;
use Vietiso\Core\ValidatedDTO\ValidatedDTO;

class SortItineraryDTO extends ValidatedDTO
{
    #[Required()]
    #[TypeList()]
    public $itinerary_ids;
}