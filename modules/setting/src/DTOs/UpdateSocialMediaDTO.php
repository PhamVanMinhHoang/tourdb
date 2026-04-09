<?php

namespace Vietiso\Modules\Setting\DTOs;

use Vietiso\Core\ValidatedDTO\ValidatedDTO;
use Vietiso\Core\ValidatedDTO\Rules\Required;

/**
 * DTO cho update social media
 */
class UpdateSocialMediaDTO extends ValidatedDTO
{
    #[Required]
    public $platform;

    #[Required]
    public $value;
}
