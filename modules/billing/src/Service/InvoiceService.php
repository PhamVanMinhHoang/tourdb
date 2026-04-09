<?php

namespace Vietiso\Modules\Billing\Service;

use Exception;
use Vietiso\Core\Context\Context;
use Vietiso\Core\Log\Log;
use Vietiso\Modules\Billing\Enums\InvoiceStatusEnum;
use Vietiso\Core\Date\Date;
use Vietiso\Modules\Common\Helpers\Crypto;
use Vietiso\Modules\Billing\Contracts\InvoiceBuilderInterface;
use Vietiso\Modules\Billing\Contracts\InvoiceIssuerClientInterface;
use Vietiso\Modules\Billing\Contracts\InvoiceServiceInterface;
use Vietiso\Modules\Billing\DTO\DetailInvoiceTicketDTO;
use Vietiso\Modules\Billing\DTO\InvoiceDTO;
use Vietiso\Modules\Billing\DTO\InvoiceItemDTO;
use Vietiso\Modules\Billing\Models\Invoice;
use Vietiso\Modules\Billing\Repositories\Contracts\InvoiceRepositoryInterface;
use Vietiso\Modules\Booking\Services\BookingItemServiceInterface;
use Vietiso\Modules\Booking\Services\BookingServiceInterface;
use Vietiso\Modules\Ticket\Services\Contracts\PlaceServiceInterface;

class InvoiceService implements InvoiceServiceInterface
{
    public function __construct(
        protected InvoiceIssuerClientInterface $client,
        protected InvoiceBuilderInterface $builder,
        protected BookingServiceInterface $bookingService,
        protected BookingItemServiceInterface $bookingItemService,
        protected InvoiceRepositoryInterface $repository,
        protected PlaceServiceInterface $placeService,
    ) {}

    /**
     * Xử lý khi phát hành hóa đơn lỗi
     */
    public function handleFailedInvoice(int $invoiceId, $errorCode, $errorMessage): array
    {
        $this->repository->update($invoiceId, [
            'status' => InvoiceStatusEnum::FAILED->value,
            'error_code' => $errorCode,
            'error_message' => $errorMessage,
            'updated_at' => Date::now(),
        ]);
        Log::error("Failed to issue invoice ID {$invoiceId}: [{$errorCode}] {$errorMessage}");

        return ['success' => false, 'message' => "Failed to issue invoice: [{$errorCode}] {$errorMessage}"];
    }

    /**
     * Lấy danh sách invoice từ DB
     * Gọi InvoiceRepository
     * @param array $filters
     * @return array
     * @throws Exception
     */
    public function list(array $filters): array
    {
        $businessId = Context::get('user.business_id');
        $perPage = $filters['per_page'] ?? 15;
        $page = $filters['page'] ?? 1;
        $invoices = $this->repository->getInvoicesByBusinessId($businessId, $filters, $perPage, $page);
        $invoices->getData()->map(function ($item) {
            $item->status_label = InvoiceStatusEnum::tryFrom((int)$item->status)?->getLabels() ?? '';
            $item->invoice_issuance_status = $item->inv_number ? 'Đã cấp mã' : 'Chưa cấp mã';
            $item->document_creation_status = $item->inv_number ? 'Đã lập đầy đủ' : 'Chưa lập';
            return $item;
        });
        return $invoices->toArray();
    }

    public function createInvoice(InvoiceDTO $invoiceDTO): ?Invoice
    {
        return $this->repository->createInvoice($invoiceDTO);
    }

    public function issueTicketInvoice(Invoice $invoice, string $paymentMethodName): bool
    {
        // Nếu đã có invoice và đã được phát hành thì không làm gì nữa
        if ($invoice && $invoice->status === InvoiceStatusEnum::PUBLISHED->value) {
            return true;
        }

        $booking = $this->bookingService->find($invoice->booking_id);

        $general_data = [
            'ref_id' => $invoice->id,
            'invSeries'  => config('misa.default_inv_series'), // Mẫu vé điện tử in sẵn mệnh giá
            'invoiceName' => 'Vé dịch vụ in sẵn mệnh giá',
            'currencyCode' => 'VND',
            'exchangeRate' => 1,
            'paymentMethodName' => $paymentMethodName,
            'business_name' => $booking->business_name ?? "Khách Hàng",
            'business_tax_code' => $booking->business_tax_code ?: '',
            'business_address' => $booking->business_address ?: '',
            'business_email' => $booking->business_email ?: '',
            'total_price' => $booking->total_price,
        ];

        $bookingItems = $this->bookingItemService->getBookingTicketItemsByBookingId($invoice->booking_id);
        $bookingItems = $bookingItems->map(function ($bookingItem) {
            // Tạo từng dòng item với dữ liệu từ bookingItem
            // item_type: luôn bằng 1 (Hàng hóa thường)
            // $item['price_sale'] là giá đã bao gồm VAT và chiết khấu
            // $item['discount] là số tiền chiết khấu trên 1 đơn vị (nếu có)
            // vat_rate_name = $item['tax'] . '%'
            // unit_price_oc: là giá chưa VAT, chưa chiết khấu,
            // tính toán unit_price_oc từ $item['price_sale'] và $item['discount] và $item['vat']
            return [
                'item_type' => 1,
                'name' => "Vé {$bookingItem['title']}",
                'unit' => 'Vé',
                'qty' => $bookingItem['quantity'],
                'unit_price_oc' => $bookingItem['price_sale_before_tax'] + $bookingItem['discount'],
                'discount_oc' => $bookingItem['discount'],
                'vat_rate_name' => "{$bookingItem['tax']}%",
            ];
        });

        // Dựng dữ liệu hóa đơn
        $data = $this->builder->buildForPayment($general_data, $bookingItems->toArray());

        // Gọi API phát hành hóa đơn
        $res = $this->client->issue($data, 2, [
            'name' => $booking->full_name,
            'email' => $booking->email,
        ]);
        Log::info('MISA issue invoice response: ' . json_encode($res));

        if ($res['success']) {
            $publishInvoiceResult = json_decode($res['publishInvoiceResult'], true);
            $errorCode = $publishInvoiceResult[0]['ErrorCode'] ?? null;
            $errorMessage = $publishInvoiceResult[0]['DescriptionErrorCode'] ?? null;

            if ($errorCode === null || $errorCode === '') {
                $tranId = $publishInvoiceResult[0]['TransactionID'] ?? null;
                $invNumber = $publishInvoiceResult[0]['InvNo'] ?? null;
                $invDate = $publishInvoiceResult[0]['InvDate'] ?? null;

                // Lấy link xem hóa đơn từ MISA
                $viewRes = $this->client->viewIssuedInvoice($tranId);
                $view_url = $viewRes['data'] ?? null;

                // Cập nhật trạng thái hóa đơn trong hệ thống
                $this->repository->update($invoice->id, [
                    'inv_number' => $invNumber,
                    'inv_date' => $invDate ? Date::parse($invDate) : null,
                    'status' => InvoiceStatusEnum::PUBLISHED,
                    'view_url' => $view_url,
                    'tran_id' => $tranId,
                ]);
                $res['view_url'] = $view_url;
                return true;
            }
        } else {
            // Xử lý khi phát hành hóa đơn lỗi: $res['success'] === false
            $errorCode = $res['errorCode'] ?? null;
            $errorMessage = $res['descriptionErrorCode'] ?? 'Unknown error';
        }

        $this->handleFailedInvoice($invoice->id, $errorCode, $errorMessage);
        return false;
    }

    /**
     * Chi tiết hóa đơn để xuất in vé.
     */
    public function detailTicketInvoice(int $invoiceId): DetailInvoiceTicketDTO
    {
        $invoice = $this->repository->find($invoiceId);
        $bookingItems = $this->bookingItemService
            ->getBookingTicketItemsByBookingId($invoice->booking_id);

        $invoiceItems = $bookingItems->map(function ($bookingItem) {
            return InvoiceItemDTO::fromArray([
                'name' => $bookingItem['title'],
                'quantity' => $bookingItem['quantity'],
                'discount' => $bookingItem['discount'],
                'price' => $bookingItem['price_sale_after_tax'],
                'amount' => $bookingItem['price_sale_after_tax'] * $bookingItem['quantity'],
                'vat_value' => $bookingItem['price_sale_after_tax'] - $bookingItem['price_sale_before_tax'],
            ]);
        });

        $ticketPriceId = $bookingItems->first()->entity_id;
        $place = $this->placeService->getPlaceByTicketPriceId($ticketPriceId);

        return DetailInvoiceTicketDTO::fromArray([
            'place_logo' => $place->logo,
            'place_title' => $place->title,
            'place_phone' => $place->phone,
            'place_address' => $place->address,
            'invoice_id' => $invoice->id,
            'customer_name' => null,
            'use_date' => null,
            'payment_date' => Date::parse($invoice->created_at),
            'items' => $invoiceItems,
            'total_price' => $invoice->total_amount,
            'total_vat' => $invoiceItems->sum('vat_value'),
            'total_discount' => $invoiceItems->sum('discount'),
            'total_quantity' => $invoiceItems->sum('quantity'),
            'qr_code' => Crypto::encrypt($invoice->id),
        ]);
    }

    /**
     * Chi tiết thông tin 1 hóa đơn.
     */
    public function getOne(int $invoiceId): ?Invoice
    {
        return Invoice::where('id', $invoiceId)
            ->first();
    }

    /**
     * Chi tiết thông tin 1 hóa đơn theo booking ID.
     */
    public function getInvoiceByBookingId(int $booking_id): ?Invoice
    {
        return $this->repository->model()
            ->where('booking_id', $booking_id)
            ->first();
    }

    /**
     * Cập nhật trạng thái invoice.
     */
    public function updateStatusInvoice(
        Invoice $invoice,
        InvoiceStatusEnum $invoiceStatusEnum
    ): bool {
        $invoice = $this->repository->model()
            ->where('id', $invoice->id)
            ->first();
        if ($invoice) {
            // cập nhật trạng thái
            $invoice->status = $invoiceStatusEnum;
            return $invoice->save();
        }
        return false;
    }
}