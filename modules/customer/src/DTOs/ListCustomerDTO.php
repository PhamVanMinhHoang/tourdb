<?php

namespace Vietiso\Modules\Customer\DTOs;

use Vietiso\Core\ValidatedDTO\Rules\Nullable;
use Vietiso\Core\ValidatedDTO\Rules\TypeEnum;
use Vietiso\Core\ValidatedDTO\Rules\TypeInteger;
use Vietiso\Core\ValidatedDTO\ValidatedDTO;
use Vietiso\Modules\Customer\Enums\PriorityLevel;

class ListCustomerDTO extends ValidatedDTO
{
    #[Nullable]
    public $keyword;

    #[Nullable]
    #[TypeEnum(PriorityLevel::class)]
    public $priority;

    #[Nullable]
    #[TypeInteger()]
    public $perPage;

    #[Nullable]
    #[TypeInteger()]
    public $page;

    #[Nullable]
    public $sort;

}