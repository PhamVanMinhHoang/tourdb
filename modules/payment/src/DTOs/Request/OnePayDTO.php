<?php

namespace Vietiso\Modules\Payment\DTOs\Request;

use Vietiso\Core\ValidatedDTO\Rules\Nullable;
use Vietiso\Core\ValidatedDTO\Rules\Required;
use Vietiso\Core\ValidatedDTO\Rules\TypeBoolean;
use Vietiso\Core\ValidatedDTO\Rules\TypeInteger;
use Vietiso\Core\ValidatedDTO\Rules\TypeString;
use Vietiso\Core\ValidatedDTO\Rules\Url;
use Vietiso\Core\ValidatedDTO\ValidatedDTO;
use Vietiso\Modules\Payment\Configs\OnePayConfig;

class OnePayDTO extends ValidatedDTO
{
    #[Required()]
    #[Url()]
    public $payment_url;

    #[Nullable()]
    #[Url()]
    public $query_url;

    #[Required()]
    #[Url()]
    public $callback_url;

    #[Required()]
    #[TypeString()]
    public $merchant_id;

    #[Required()]
    #[TypeString()]
    public $access_code;

    #[Required()]
    #[TypeString()]
    public $secure_secret;

    #[Nullable()]
    #[TypeString()]
    public $user;

    #[Nullable()]
    #[TypeString()]
    public $password;

    #[Nullable()]
    #[TypeInteger()]
    public $is_default;

    public function toConfig(): OnePayConfig
    {
        return new OnePayConfig(
            $this->payment_url,
            $this->query_url,
            $this->callback_url,
            $this->merchant_id,
            $this->access_code,
            $this->secure_secret,
            $this->user,
            $this->password,
            $this->is_default,
        );
    }
}
