<?php

namespace Vietiso\Modules\Common\DTOs;

use Vietiso\Core\ValidatedDTO\Rules\File;
use Vietiso\Core\ValidatedDTO\Rules\MimeType;
use Vietiso\Core\ValidatedDTO\Rules\Required;
use Vietiso\Core\ValidatedDTO\Rules\Size;
use Vietiso\Core\ValidatedDTO\Rules\TypeString;
use Vietiso\Core\ValidatedDTO\ValidatedDTO;

class UploadOfficeFileDTO extends ValidatedDTO
{
    #[Required('Vui lòng upload file.')]
    #[File()]
    #[Size('10MB', 'Bạn chỉ được upload file dưới :size')]
    #[MimeType([
        'application/msword',
        'application/pdf',
        'application/vnd.ms-excel',
    ])]
    public $file;

    #[Required('Vui lòng nhập tên folder.')]
    #[TypeString('Tên folder phải là kiểu string')]
    public $folder;
}