<?php

namespace Vietiso\Modules\Tour\DTOs;

use Vietiso\Core\ValidatedDTO\Rules\Bail;
use Vietiso\Core\ValidatedDTO\Rules\Exists;
use Vietiso\Core\ValidatedDTO\Rules\Required;
use Vietiso\Core\ValidatedDTO\Rules\TypeInteger;
use Vietiso\Core\ValidatedDTO\Rules\TypeString;
use Vietiso\Core\ValidatedDTO\ValidatedDTO;
use Vietiso\Modules\Tour\Models\Tour;

class TourGalleryDTO extends ValidatedDTO
{
    #[Bail]
    #[Required()]
    #[TypeInteger()]
    #[Exists(Tour::class, 'id')]
    public $tour_id;

    #[Required()]
    #[TypeString()]
    public $image;
    
    #[Required()]
    #[TypeString()]
    public $title;
}
