<?php

namespace Vietiso\Modules\Ward\DTOs;

use Vietiso\Core\ValidatedDTO\Rules\TypeEnum;
use Vietiso\Core\ValidatedDTO\Rules\Nullable;
use Vietiso\Core\ValidatedDTO\Rules\Required;
use Vietiso\Core\ValidatedDTO\Rules\TypeFloat;
use Vietiso\Core\ValidatedDTO\Rules\TypeInteger;
use Vietiso\Core\ValidatedDTO\Rules\TypeList;
use Vietiso\Core\ValidatedDTO\Rules\TypeString;
use Vietiso\Core\ValidatedDTO\ValidatedDTO;
use Vietiso\Modules\Common\Enums\Language;

class WardDTO extends ValidatedDTO
{
    #[Nullable]
    #[TypeList(SyncWard::class)]
    public $wards;
}

class SyncWard extends ValidatedDTO
{
    #[Required()]
    #[TypeInteger()]
    public $parent_code;

    #[Required()]
    #[TypeInteger()]
    public $code;

    #[Required()]
    #[TypeString()]
    public $name;

    #[Required()]
    #[TypeString()]
    public $slug;

    #[Required()]
    #[TypeString()]
    public $type;

    #[Required()]
    #[TypeString()]
    public $name_with_type;

    #[Required()]
    #[TypeString()]
    public $path;

    #[Required()]
    #[TypeString()]
    public $path_with_type;

    #[Required()]
    #[TypeEnum(Language::class)]
    public $lang_id;
}
