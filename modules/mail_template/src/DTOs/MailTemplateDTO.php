<?php

namespace Vietiso\Modules\MailTemplate\DTOs;

use Vietiso\Core\ValidatedDTO\ValidatedDTO;
use Vietiso\Core\ValidatedDTO\Rules\Required;
use Vietiso\Core\ValidatedDTO\Rules\Email;
use Vietiso\Core\ValidatedDTO\Rules\Nullable;
use Vietiso\Core\ValidatedDTO\Rules\TypeEnum;
use Vietiso\Core\ValidatedDTO\Rules\TypeInteger;
use Vietiso\Core\ValidatedDTO\Rules\TypeString;
use Vietiso\Modules\Common\Enums\Language;

class MailTemplateDTO extends ValidatedDTO
{
    #[Nullable]
    #[TypeInteger()]
    public $business_id;

    #[Required("Vui lòng nhập tên mẫu mail")]
    #[TypeString()]
    public $title;

    #[Required('Vui lòng nhập loại mẫu mail')]
    #[TypeString()]
    public $type;

    #[Required('Vui lòng nhập tiêu đề mẫu mail')]
    #[TypeString()]
    public $subject;

    #[Required('Vui lòng nhập nội dung mẫu mail')]
    #[TypeString()]
    public $content;

    #[Required('Vui lòng nhập tên mail gửi')]
    #[TypeString()]
    public $from_name;

    #[Required('Vui lòng nhập địa chỉ mail gửi')]
    #[TypeString()]
    #[Email('Mail không đúng định dạng')]
    public $from_email;

    #[Required('Vui lòng chọn ngôn ngữ mẫu mail')]
    #[TypeEnum(Language::class)]
    public $lang_id;
}