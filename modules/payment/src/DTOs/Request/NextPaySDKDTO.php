<?php

namespace Vietiso\Modules\Payment\DTOs\Request;

use Vietiso\Core\ValidatedDTO\Rules\Required;
use Vietiso\Core\ValidatedDTO\Rules\TypeBoolean;
use Vietiso\Core\ValidatedDTO\Rules\TypeString;
use Vietiso\Core\ValidatedDTO\ValidatedDTO;
use Vietiso\Modules\Payment\Configs\NextPaySDKConfig;

class NextPaySDKDTO extends ValidatedDTO
{
    #[Required()]
    #[TypeString()]
    public $user_id;

    #[Required()]
    #[TypeString()]
    public $password;

    #[Required()]
    #[TypeBoolean()]
    public $is_default;

    public function toConfig(): NextPaySDKConfig
    {
        return new NextPaySDKConfig(
            $this->user_id,
            $this->password,
            $this->is_default
        );
    }
}
