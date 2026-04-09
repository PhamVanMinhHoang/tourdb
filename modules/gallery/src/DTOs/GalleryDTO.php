<?php

namespace Vietiso\Modules\Gallery\DTOs;

use Vietiso\Core\ValidatedDTO\Rules\Image;
use Vietiso\Core\ValidatedDTO\Rules\TypeEnum;
use Vietiso\Core\ValidatedDTO\Rules\Nullable;
use Vietiso\Core\ValidatedDTO\Rules\Required;
use Vietiso\Core\ValidatedDTO\Rules\Size;
use Vietiso\Core\ValidatedDTO\Rules\TypeFloat;
use Vietiso\Core\ValidatedDTO\Rules\TypeInteger;
use Vietiso\Core\ValidatedDTO\Rules\TypeList;
use Vietiso\Core\ValidatedDTO\Rules\TypeString;
use Vietiso\Core\ValidatedDTO\ValidatedDTO;
use Vietiso\Modules\Common\Enums\Language;

class GalleryDTO extends ValidatedDTO
{
    #[Required()]
    #[TypeString()]
    public $module;

    #[Required()]
    #[TypeInteger()]
    public $module_id;

    #[Required()]
    #[Image()]
    #[Size('5MB')]
    public $image;

    #[Nullable()]
    #[TypeString()]
    public $title;

    #[Nullable()]
    #[TypeString()]
    public $description;

    #[Nullable()]
    #[TypeEnum(Language::class)]
    public $lang_id;
}