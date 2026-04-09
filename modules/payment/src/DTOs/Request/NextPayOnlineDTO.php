<?php

namespace Vietiso\Modules\Payment\DTOs\Request;

use Vietiso\Core\ValidatedDTO\Rules\Nullable;
use Vietiso\Core\ValidatedDTO\Rules\Required;
use Vietiso\Core\ValidatedDTO\Rules\TypeBoolean;
use Vietiso\Core\ValidatedDTO\Rules\TypeInteger;
use Vietiso\Core\ValidatedDTO\Rules\TypeString;
use Vietiso\Core\ValidatedDTO\ValidatedDTO;
use Vietiso\Modules\Payment\Configs\NextPayOnlineConfig;

class NextPayOnlineDTO extends ValidatedDTO
{
    // #[Required()]
    // #[TypeString()]
    // public $password;

    #[Nullable()]
    #[TypeInteger()]
    public $is_default;

    public function toConfig(): NextPayOnlineConfig
    {
        return new NextPayOnlineConfig(
            // $this->password,
            $this->is_default
        );
    }
}
