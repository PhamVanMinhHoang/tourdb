<?php

namespace Vietiso\Modules\Billing\Repositories\Implements;

use Vietiso\Core\Pagination\Paginator;
use Vietiso\Modules\Billing\Models\Invoice;
use Vietiso\Modules\Billing\DTO\InvoiceDTO;
use Vietiso\Modules\Billing\Repositories\Contracts\InvoiceRepositoryInterface;
use Vietiso\Modules\Common\Services\BaseService;

class InvoiceRepository extends BaseService implements InvoiceRepositoryInterface
{
    protected string $model = Invoice::class;

    /**
     * Lấy danh sách invoice theo business_id
     * Chỉ lấy các cột: id, inv_date, inv_number, inv_type, status, business_name, total_amount, business_tax_code, business_name
     * Có phân trang
     * Có thể lọc theo: inv_number
     * Tìm kiếm theo: business_tax_code, business_name
     */
    public function getInvoicesByBusinessId(int $businessId, array $filters, int $perPage, int $page): Paginator
    {
        $query = $this->model()
//            ->where('supplier_id', $businessId)
            ->select(
                'id', 'inv_date',
                'inv_number', 'inv_type',
                'status', 'business_name',
                'total_amount', 'business_tax_code'
            );

        if (!empty($filters['search'])) {
            $query->where('inv_number', '%'.$filters['search'].'%')
                ->orWhere('business_tax_code', '%'.$filters['search'].'%', 'like')
                ->orWhere('business_name', '%'.$filters['search'].'%', 'like');
        }

        return $query->paginate($perPage, $page);
    }

    public function createInvoice(InvoiceDTO $invoiceDTO): ?Invoice
    {
        return $this->model()->create($invoiceDTO);
    }
}