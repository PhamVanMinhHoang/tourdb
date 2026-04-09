<?php

namespace Vietiso\Modules\Payment\Configs;

use Vietiso\Core\Support\Arrayable;

interface PaymentConfigInterface extends Arrayable
{
    public function isDefault(): bool;
}