<?php

namespace Vietiso\Modules\Billing\Contracts;

use Exception;
use Vietiso\Modules\Billing\DTO\DetailInvoiceTicketDTO;
use Vietiso\Modules\Billing\DTO\InvoiceDTO;
use Vietiso\Modules\Billing\Enums\InvoiceStatusEnum;
use Vietiso\Modules\Billing\Models\Invoice;

interface InvoiceServiceInterface
{
    /**
     * Lấy danh sách invoice từ DB
     * Gọi InvoiceRepository
     * @param array $filters
     * @return array
     * @throws Exception
     */
    public function list(array $filters): array;

    /**
     * Phát hành ticket invoice cho MISA khi đã tạo invoice.
     */
    public function issueTicketInvoice(Invoice $invoice, string $paymentMethodName): bool;

    /**
     * Tạo invoice.
     */
    public function createInvoice(InvoiceDTO $invoiceDTO): ?Invoice;

    /**
     * Chi tiết hóa đơn vé.
     */
    public function detailTicketInvoice(int $invoiceId): DetailInvoiceTicketDTO;

    /**
     * Chi tiết thông tin 1 hóa đơn.
     */
    public function getOne(int $invoiceId): ?Invoice;

    /**
     * Chi tiết thông tin 1 hóa đơn theo booking ID.
     */
    public function getInvoiceByBookingId(int $booking_id): ?Invoice;

    /**
     * Cập nhật trạng thái invoice.
     */
    public function updateStatusInvoice(
        Invoice $invoice,
        InvoiceStatusEnum $invoiceStatusEnum
    ): bool;
}