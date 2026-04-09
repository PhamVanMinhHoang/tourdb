<?php

namespace Vietiso\Modules\Payment\Controllers;

use Vietiso\Core\Context\Context;
use Vietiso\Core\Coroutine\Coroutine;
use Vietiso\Core\Http\Request;
use Vietiso\Core\Http\Response;
use Vietiso\Core\Route\Attributes\Get;
use Vietiso\Core\Route\Attributes\Group;
use Vietiso\Modules\Billing\Contracts\InvoiceServiceInterface;
use Vietiso\Modules\Booking\Services\BookingServiceInterface;
use Vietiso\Modules\Common\Middlewares\AuthMiddleware;
use Vietiso\Modules\MailTemplate\Services\MailTemplateServiceInterface;
use Vietiso\Modules\Payment\Enums\PaymentStatus;
use Vietiso\Modules\Payment\Helpers\Onepay\CreateInvoice;
use Vietiso\Modules\Payment\Helpers\Onepay\VerifyVpcSecureHash;
use Vietiso\Modules\Payment\Services\OnepayServiceInterface;
use Vietiso\Modules\Payment\Services\PaymentServiceInterface;
use Vietiso\Modules\Payment\Services\PaymentUrlServiceInterface;
use Vietiso\Modules\Ticket\Services\TicketServiceInterface;

#[Group(
    prefix: 'api/onepay'
)]
class OnepayController
{
    public function __construct(
        protected OnepayServiceInterface $onepayService,
        protected BookingServiceInterface $bookingService,
        protected InvoiceServiceInterface $invoiceService,
        protected PaymentServiceInterface $paymentService,
        protected TicketServiceInterface $ticketService,
        protected MailTemplateServiceInterface $mailTemplateService,
        protected PaymentUrlServiceInterface $paymentUrlService,
    ) {}

    #[Get(
        uri: 'create',
        excludedMiddlewares: [AuthMiddleware::class],
        description: 'Tạo invoice và redirect sang OnePay (dùng để test)'
    )]
    public function redirectToGateway(Request $request)
    {
        $business_id = 23275;
        Context::put('user.business_id', $business_id);

        $paymentUrl = $this->onepayService->createPaymentUrl($request->all());

        return Response::json([
            'status'      => 'success',
            'message'     => 'Successfully created onepay payment link',
            'payment_url' => $paymentUrl,
        ], 200);
    }

    #[Get(
        uri: 'callback',
        excludedMiddlewares: [AuthMiddleware::class],
        description: 'OnePay callback (sau khi thanh toán xong)'
    )]
    public function callback(Request $request)
    {
        $result         = $this->onepayService->handleCallback($request->fullUrl(), $request->all());
        $booking_id     = (int) $result['data']['user_BookingId'];
        $payment_method = (int) $result['data']['user_PaymentMethod'];
        $lang_id        = $result['data']['user_LangId'];

        if ($result['success']) {
            $vpc_secureHash = $result['data']['vpc_SecureHash'];
            $transaction_id = $result['data']['vpc_TransactionNo'];
            $invoice_id     = (int) $result['data']['user_InvoiceId'];
            $payment_id     = (int) $result['data']['user_PaymentId'];
            $place_id       = (int) $result['data']['user_PlaceId'];
            $business_id    = (int) $result['data']['user_BusinessId'];
            if (
                !empty($booking_id)
                && !empty($invoice_id)
                && !empty($payment_id)
                && !empty($transaction_id)
            ) {
                $bookingTicket = $this->bookingService->getOne($booking_id);

                // Cập nhật trạng thái invoice
                $invoice = $this->invoiceService->getOne($invoice_id);
                if ($invoice) {
                    Coroutine::defer(function () use ($invoice) {
                        $this->invoiceService->issueTicketInvoice($invoice, 'OnePay');
                    });
                }

                // Cập nhật trạng thái payment
                $payment = $this->paymentService->getOne($payment_id);
                if ($payment) {
                    $this->paymentService->updateStatusPaymentTicket($payment, PaymentStatus::PAID, $transaction_id);
                }

                Coroutine::defer(function () use ($business_id, $bookingTicket, $invoice_id, $place_id, $lang_id) {
                    $pdf = $this->ticketService->generatePdf([
                        'business_id'   => $business_id,
                        'booking_id'    => $bookingTicket->id,
                        'invoice_id'    => $invoice_id,
                        'place_id'      => $place_id,
                    ]);

                    $this->mailTemplateService->sendMailBookingTicket([
                        'lang_id'       => $lang_id,
                        'type'          => 'booking_ticket',
                        'email'         => $bookingTicket->email,
                        'business_id'   => $business_id,
                        'booking_id'    => $bookingTicket->id,
                        'invoice_id'    => $invoice_id,
                        'place_id'      => $place_id,
                        'pdf'           => $pdf,
                    ]);
                });
            }
            $redirectUrl = $this->paymentUrlService->buildUrlSuccess($lang_id, $vpc_secureHash, $transaction_id);
        } else {
            $redirectUrl = $this->paymentUrlService->buildUrlCancelled($lang_id, $booking_id, $payment_method);
        }
        return Response::redirect($redirectUrl);
    }

    #[Get(
        uri: 'query/{orderRef}',
        excludedMiddlewares: [AuthMiddleware::class],
        description: 'Check lại trạng thái giao dịch đã thanh toán'
    )]
    public function queryBookingStatus(string $orderRef)
    {
        $result = $this->onepayService->queryTransaction($orderRef);
        if ($result['vpc_TxnResponseCode'] === '0' && $result['vpc_Message'] === 'Approved') {
            return Response::json([
                'status'  => 'success',
                'message' => 'Payment successful',
                'data'    => $result,
            ], 200);
        }

        return Response::json([
            'status'  => 'error',
            'message' => $result['vpc_Message'] ?? 'Payment failed',
            'data'    => $result,
        ], 400);
    }
}