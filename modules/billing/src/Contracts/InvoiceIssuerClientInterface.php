<?php

namespace Vietiso\Modules\Billing\Contracts;

interface InvoiceIssuerClientInterface
{
    /**
     * Phát hành hóa đơn/vé điện tử
     */
    public function issue(array $invoiceData, int $signType, ?array $user = null, ?array $publishInvoiceData = null): array;

    /**
     * Lấy mẫu hóa đơn/vé điện tử
     */
    public function getTemplates(): array;

    /**
     * Lấy thông tin chi tiết hóa đơn/vé điện tử
     */
    public function getInvoice(string $transactionId): array;

    /**
     * Xem hóa đơn đã phát hành
     */
    public function viewIssuedInvoice(string $transactionId): array;
}