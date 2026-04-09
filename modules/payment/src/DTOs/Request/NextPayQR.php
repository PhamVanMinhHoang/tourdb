<?php

namespace Vietiso\Modules\Payment\DTOs\Request;

use Vietiso\Core\ValidatedDTO\Rules\Required;
use Vietiso\Core\ValidatedDTO\Rules\TypeBoolean;
use Vietiso\Core\ValidatedDTO\Rules\TypeString;
use Vietiso\Core\ValidatedDTO\Rules\Url;
use Vietiso\Core\ValidatedDTO\ValidatedDTO;
use Vietiso\Modules\Payment\Configs\NextPayQRConfig;

class NextPayQR extends ValidatedDTO
{
    #[Required()]
    #[Url()]
    public $payment_url;

    #[Required()]
    #[TypeString()]
    public $merchant_id;

    #[Required()]
    #[TypeString()]
    public $secret;

    #[Required()]
    #[TypeString()]
    public $muid;

    #[Required()]
    #[TypeBoolean()]
    public $is_default;

    public function toConfig(): NextPayQRConfig
    {
        return new NextPayQRConfig(
            $this->merchant_id,
            $this->payment_url,
            $this->muid,
            $this->secret,
            $this->is_default,
        );
    }
}
