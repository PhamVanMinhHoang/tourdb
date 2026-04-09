<?php

namespace Vietiso\Modules\Billing\DTO;

use Vietiso\Core\BaseDTO\BaseDTO;
use Vietiso\Core\Date\Date;
use Vietiso\Modules\Billing\Enums\InvoiceStatusEnum;
use Vietiso\Modules\Billing\Enums\InvoiceTypeEnum;

class InvoiceDTO extends BaseDTO 
{
    public int $booking_id;

    public int $business_id;

    public InvoiceStatusEnum $status;

    public ?string $business_name = null;

    public ?string $business_tax_code = null;

    // Số tiền sau vat và sau discount
    public float $total_amount;

    // Số tiền trước vat và sau discount
    public float $total_amount_before_tax;

    public float $total_discount;

    // Invoice type
    public InvoiceTypeEnum $inv_type;

    // Ngày hạch toán
    public Date $accounting_date;

    // Ngày phải trả
    public Date $due_date;
}
