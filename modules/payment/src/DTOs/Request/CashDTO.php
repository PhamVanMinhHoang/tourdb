<?php

namespace Vietiso\Modules\Payment\DTOs\Request;

use Vietiso\Core\ValidatedDTO\Rules\Required;
use Vietiso\Core\ValidatedDTO\Rules\TypeBoolean;
use Vietiso\Core\ValidatedDTO\Rules\TypeString;
use Vietiso\Core\ValidatedDTO\ValidatedDTO;
use Vietiso\Modules\Payment\Configs\CashConfig;

class CashDTO extends ValidatedDTO
{
    #[Required()]
    #[TypeString()]
    public $description;

    #[Required()]
    #[TypeString()]
    public $address;

    #[Required()]
    #[TypeBoolean()]
    public $is_default;

    public function toConfig(): CashConfig
    {
        return new CashConfig(
            $this->description,
            $this->address,
            $this->is_default
        );
    }
}
