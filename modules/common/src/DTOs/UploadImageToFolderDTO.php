<?php

namespace Vietiso\Modules\Common\DTOs;

use Vietiso\Core\ValidatedDTO\Rules\TypeString;

class UploadImageToFolderDTO extends UploadImageDTO
{
    #[TypeString('Tên folder phải là kiểu string')]
    public $folder;
}