<?php

namespace Vietiso\Modules\Setting\DTOs;

use Vietiso\Core\ValidatedDTO\ValidatedDTO;
use Vietiso\Core\ValidatedDTO\Rules\Nullable;
use Vietiso\Core\ValidatedDTO\Rules\TypeString;
use Vietiso\Core\ValidatedDTO\Rules\TypeInteger;
use Vietiso\Core\ValidatedDTO\Rules\Required;

/**
 * DTO cho update business profile field
 */
class UpdateBusinessFieldDTO extends ValidatedDTO
{
    #[Required]
    #[TypeString]
    public $p_field;

    #[Required]
    public $value;

    #[Nullable]
    #[TypeInteger]
    public $p_field_id;

    #[Nullable]
    #[TypeString]
    public $value_3;

    #[Nullable]
    #[TypeString]
    public $is_td;
}
