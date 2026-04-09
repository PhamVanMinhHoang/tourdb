<?php

namespace Vietiso\Modules\Billing\Repositories\Contracts;

use Vietiso\Core\Pagination\Paginator;
use Vietiso\Modules\Billing\DTO\InvoiceDTO;
use Vietiso\Modules\Billing\Models\Invoice;
use Vietiso\Modules\Common\Services\BaseServiceInterface;

interface InvoiceRepositoryInterface extends BaseServiceInterface
{
    /**
     * Tạo hóa đơn nhưng không phát hành hóa đơn đến misa.
     */
    public function createInvoice(InvoiceDTO $invoiceDTO): ?Invoice;

    /**
     * Lấy danh sách invoice theo business_id
     * Chỉ lấy các cột: id, inv_date, inv_number, inv_type, status, business_name, total_amount, business_tax_code, business_name
     * Có phân trang
     * Có thể lọc theo: inv_number
     * Tìm kiếm theo: business_tax_code, business_name
     */
    public function getInvoicesByBusinessId(int $businessId, array $filters, int $perPage, int $page): Paginator;
}