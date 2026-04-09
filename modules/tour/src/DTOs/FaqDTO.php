<?php

namespace Vietiso\Modules\Tour\DTOs;

use Vietiso\Core\ValidatedDTO\Rules\Exists;
use Vietiso\Core\ValidatedDTO\Rules\Required;
use Vietiso\Core\ValidatedDTO\Rules\TypeInteger;
use Vietiso\Core\ValidatedDTO\Rules\TypeString;
use Vietiso\Core\ValidatedDTO\ValidatedDTO;
use Vietiso\Modules\Tour\Models\Tour;

class FaqDTO extends ValidatedDTO
{
    #[Required()]
    #[TypeInteger()]
    #[Exists(Tour::class)]
    public $tour_id;

    #[Required()]
    #[TypeString()]
    public $question;

    #[Required()]
    #[TypeString()]
    public $answer;
}
