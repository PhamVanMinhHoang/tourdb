<?php

namespace Vietiso\Modules\Billing\DTO;

use Vietiso\Core\BaseDTO\BaseDTO;

class InvoiceItemDTO extends BaseDTO 
{
    public string $name;

    public int $quantity;

    public float $discount = 0;

    public float $price;

    public float $amount;
}
