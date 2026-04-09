<?php

namespace Vietiso\Modules\Payment\Controllers;

use Vietiso\Core\Http\Response;
use Vietiso\Core\Route\Attributes\Group;
use Vietiso\Core\Route\Attributes\Post;
use Vietiso\Modules\Billing\Contracts\InvoiceServiceInterface;
use Vietiso\Modules\Payment\DTOs\Request\PaymentDTO;
use Vietiso\Modules\Payment\Enums\PaymentStatus;
use Vietiso\Modules\Payment\Services\PaymentServiceInterface;

#[Group(
    prefix: 'api/payment'
)]
class PaymentController
{
    public function __construct(
        protected PaymentServiceInterface $paymentService,
        protected InvoiceServiceInterface $invoiceService,
    ) {}

    #[Post(
        uri: 'ticket',
        description: 'Tạo một đơn thanh toán ticket.'
    )]
    public function createPaymentTicket(PaymentDTO $paymentDTO)
    {
        $results = $this->paymentService->createPaymentTicket(
            $paymentDTO,
            PaymentStatus::PAID
        );

        if (!empty($results)) {
            [$invoice, $payment] = $results;
            return Response::json([
                'message' => 'Create payment successful.',
                'payment' => $payment,
                'invoice' => $invoice,
            ]);
        }

        return Response::json([
            'message' => 'Create payment failed.'
        ], 500);
    }
}