<?php

namespace Vietiso\Modules\Billing\Controllers;

use Vietiso\Core\Http\JsonResponse;
use Vietiso\Core\Http\Request;
use Vietiso\Core\Http\Response;
use Vietiso\Core\Route\Attributes\Get;
use Vietiso\Core\Route\Attributes\Group;
use Vietiso\Core\Route\Attributes\Post;
use Vietiso\Modules\Billing\Contracts\InvoiceServiceInterface;
use Vietiso\Modules\Billing\Models\Invoice;
use Vietiso\Modules\Booking\Services\BookingItemServiceInterface;
use Vietiso\Modules\Common\Helpers\Crypto;
use Vietiso\Modules\Common\Middlewares\AuthMiddleware;

#[Group(
    prefix: 'api/invoices',
    middlewares: [AuthMiddleware::class]
)]
class InvoiceController
{
    public function __construct(
        protected InvoiceServiceInterface $invoiceService,
        protected BookingItemServiceInterface $bookingItemService
    ) {}

    #[Get(
        uri: '/',
        description: 'Danh sách hóa đơn/vé điện tử theo business_id',
    )]
    public function index(Request $request): JsonResponse
    {
        $filters = $request->all();
        $invoices = $this->invoiceService->list($filters);

        return Response::json([
            'success' => true,
            'data' => $invoices
        ]);
    }

    #[Post(
        uri: 'check-invoice-ticket',
        description: 'Kiểm tra hóa đơn vé điện tử',
    )]
    public function checkInvoiceTicket(Request $request): JsonResponse
    {
        $qrCode = $request->input('qr_code');
        if ($invoiceId = Crypto::decrypt($qrCode)) {
            $invoice = Invoice::find($invoiceId);
            return Response::json([
                'message' => 'Thành công',
                'result' => 'success',
                'booking_id' => $invoice->booking_id,
            ]);
        }

        return Response::json([
            'result' => 'error',
            'message' => 'Hóa đơn không hợp lệ',
        ], 500);
    }
}