<?php

namespace Vietiso\Modules\Booking\DTOs;

use Vietiso\Core\BaseDTO\BaseDTO;
use Vietiso\Modules\Booking\Enums\TypeService;
use Vietiso\Modules\Common\Enums\PriceType;

class BookingItemDTO extends BaseDTO
{
    public int $booking_id;

    public int $business_id;

    public TypeService $type_service;

    public int $entity_id;

    public int $quantity;

    public int $extra_quantity = 0;

    public float $price_nett = 0;

    public float $price_sale_after_tax = 0;

    public float $price_sale_before_tax = 0;

    public float $price_nett_extra = 0;

    public float $price_sale_extra = 0;

    public float $discount = 0;

    public float $total_sale_before_tax;

    public float $total_sale_after_tax;

    public float $tax;

    public float $tax_included;

    public int $currency_id = 1299;

    public PriceType $price_type = PriceType::INDIVIDUAL;
}