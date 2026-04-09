<?php

namespace Vietiso\Modules\Accommodation\DTOs;
use Vietiso\Core\ValidatedDTO\Rules\Email;
use Vietiso\Core\ValidatedDTO\Rules\Exists;
use Vietiso\Core\ValidatedDTO\Rules\Image;
use Vietiso\Core\ValidatedDTO\Rules\Nullable;
use Vietiso\Core\ValidatedDTO\Rules\Required;
use Vietiso\Core\ValidatedDTO\Rules\Size;
use Vietiso\Core\ValidatedDTO\Rules\TypeInteger;
use Vietiso\Core\ValidatedDTO\Rules\TypeList;
use Vietiso\Core\ValidatedDTO\Rules\TypeString;
use Vietiso\Core\ValidatedDTO\ValidatedDTO;
use Vietiso\Modules\Accommodation\Models\AccommodationType;
use Vietiso\Modules\Accommodation\Models\Media;
use Vietiso\Modules\Accommodation\Models\SocialMediaType;
use Vietiso\Modules\Accommodation\Models\WebsiteType;
use Vietiso\Modules\Province\Models\Province;
use Vietiso\Modules\Ward\Models\Ward;

class UpdateAccommodationDTO extends ValidatedDTO
{
    /**
     * Validation rules for the accommodation data.
     */
    #[Image(message: 'The logo must be an image.')]
    #[Size('5MB')]
    public $logo;

    #[Required]
    #[Exists(AccommodationType::class)]
    public $type_id;

    #[Required]
    #[TypeString]
    public $name;

    #[Required]
    #[Email]
    public $email;

    #[Nullable]
    #[TypeInteger]
    public $star_class;

    #[Nullable]
    #[TypeString]
    public $description;

    #[Nullable]
    #[TypeInteger]
    public $phone;

    #[Required]
    #[Exists(WebsiteType::class)]
    public $website_type_id;

    #[Nullable]
    #[TypeString]
    public $website_host;

    #[Nullable]
    #[Exists(Province::class, 'code')]
    public $province_code;

    #[Nullable]
    #[Exists(Ward::class, 'code')]
    public $ward_code;

    #[Nullable]
    #[Image(message: 'The logo must be an image.')]
    #[Size('5MB')]
    public $cover_photo;

    #[TypeList(syncSocials::class)]
    public $socials;

    #[Nullable]
    #[TypeString]
    public $address_line;

}

class syncSocials extends ValidatedDTO
{
    #[Required]
    #[Exists(SocialMediaType::class, 'id')]
    public $social_type_id;

    #[Required]
    #[TypeString]
    public $url;
}