<?php

namespace Vietiso\Modules\Billing\DTO;

use Vietiso\Core\BaseDTO\BaseDTO;
use Vietiso\Core\Date\Date;
use Vietiso\Modules\Tour\Enums\CustomerType;

class DetailInvoiceTicketDTO extends BaseDTO 
{
    public ?string $place_logo = null;

    public ?string $place_title = null;

    public ?string $place_phone = null;

    public ?string $place_address = null;

    public ?string $business_code = null;

    public int $invoice_id;

    /**
     * Loại khách hàng
     */
    public ?CustomerType $customer_type = null;

    /**
     * Thời gian sử dụng.
     */
    public ?Date $use_date = null;

    /**
     * Ngày thanh toán
     */
    public ?Date $payment_date = null;

    /**
     * Danh sách item trong hóa đơn
     * @var InvoiceItemDTO[]
     */
    public iterable $items;

    /**
     * Tổng giá tiền sau discount và thuế.
     */
    public float $total_price = 0;

    public float $total_vat = 0;

    public float $total_discount = 0;

    public int $total_quantity;

    public string $qr_code;

    public function toArray(): array
    {
        $results = parent::toArray();
        $results['payment_date'] = $this->payment_date?->format('Y-m-d H:i:s');
        $results['use_date'] = $this->use_date?->format('Y-m-d H:i:s');
        return $results;
    }
}
