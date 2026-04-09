<?php

namespace Vietiso\Modules\Booking\Controllers;

use Vietiso\Core\Context\Context;
use Vietiso\Core\Coroutine\Coroutine;
use Vietiso\Core\Http\Request;
use Vietiso\Core\Http\Response;
use Vietiso\Core\Route\Attributes\Get;
use Vietiso\Core\Route\Attributes\Group;
use Vietiso\Core\Route\Attributes\Post;
use Vietiso\Core\Route\Attributes\Put;
use Vietiso\Modules\Billing\Contracts\InvoiceServiceInterface;
use Vietiso\Modules\Billing\Enums\InvoiceStatusEnum;
use Vietiso\Modules\Booking\DTOs\BookingTicketDTO;
use Vietiso\Modules\Booking\Models\Booking;
use Vietiso\Modules\Booking\Services\BookingItemServiceInterface;
use Vietiso\Modules\Booking\Services\BookingServiceInterface;
use Vietiso\Modules\Common\Enums\PriceType;
use Vietiso\Modules\Common\Helpers\Company;
use Vietiso\Modules\Common\Helpers\Crypto;
use Vietiso\Modules\Common\Middlewares\AuthMiddleware;
use Vietiso\Modules\Common\Services\CurrencyServiceInterface;
use Vietiso\Modules\Customer\Enums\PriorityLevel;
use Vietiso\Modules\Customer\Repositories\Interfaces\CustomerRepositoryInterface;
use Vietiso\Modules\Customer\Services\Interfaces\CustomerServiceInterface;
use Vietiso\Modules\MailTemplate\Services\MailTemplateServiceInterface;
use Vietiso\Modules\Payment\DTOs\Request\PaymentDTO;
use Vietiso\Modules\Payment\Enums\PaymentStatus;
use Vietiso\Modules\Payment\Enums\PaymentType;
use Vietiso\Modules\Payment\Payon;
use Vietiso\Modules\Payment\Services\OnepayServiceInterface;
use Vietiso\Modules\Payment\Services\PaymentMethodServiceInterface;
use Vietiso\Modules\Payment\Services\PaymentServiceInterface;
use Vietiso\Modules\Payment\Services\PaymentUrlServiceInterface;
use Vietiso\Modules\Ticket\Middlewares\IdentifyCounter;
use Vietiso\Modules\Ticket\Middlewares\ResolvePlaceDomain;
use Vietiso\Modules\Ticket\Repositories\PlaceRepositoryInterface;
use Vietiso\Modules\Ticket\Services\CounterServiceInterface;
use Vietiso\Modules\Ticket\Services\PlaceObjectServiceInterface;
use Vietiso\Modules\Ticket\Services\TicketObjectServiceInterface;
use Vietiso\Modules\Ticket\Services\TicketPriceServiceInterface;
use Vietiso\Modules\Ticket\Services\TicketServiceInterface;

#[Group(
    'api/booking/ticket',
    name: 'bkticket.',
    middlewares: [AuthMiddleware::class]
)]
class BookingTicketController
{
    public function __construct(
        protected BookingServiceInterface $bookingService,
        protected PlaceObjectServiceInterface $placeObjectService,
        protected TicketObjectServiceInterface $ticketObjectService,
        protected TicketPriceServiceInterface $ticketPriceService,
        protected TicketServiceInterface $ticketService,
        protected PaymentServiceInterface $paymentService,
        protected PaymentMethodServiceInterface $paymentMethodService,
        protected InvoiceServiceInterface $invoiceService,
        protected CustomerServiceInterface $customerService,
        protected MailTemplateServiceInterface $mailTemplateService,
        protected CustomerRepositoryInterface $customerRepository,
        protected CurrencyServiceInterface $currencyService,
        protected BookingItemServiceInterface $bookingItemService,
        protected PlaceRepositoryInterface $placeRepository,
        protected OnepayServiceInterface $onepayService,
        protected CounterServiceInterface $counterService,
        protected PaymentUrlServiceInterface $paymentUrlService,
    ) {}

    #[Get(
        uri: '',
        description: 'Danh sách booking ticket'
    )]
    public function listBooking() {}

    #[Post(
        uri: '',
        middlewares: [IdentifyCounter::class],
        description: 'Thêm mới booking ticket offline'
    )]
    public function createBookingOffline(Request $request, BookingTicketDTO $bookingTicketDTO)
    {
        /** @var Counter $counter */
        $counter = Context::get('counter');

        $bookingTicketDTO->usage_date = date('Y-m-d');
        $bookingTicketDTO->counter_id = $counter->id;
        $bookingTicket = $this->bookingService->createBookingTicket($bookingTicketDTO);
        if ($bookingTicket) {
            return Response::json([
                'message' => 'Create booking successful',
                'booking' => $bookingTicket
            ]);
        }

        return Response::json([
            'message' => 'Create booking successful'
        ], 500);
    }

    #[Get(
        uri: '{booking:\d+}/qr-status',
        description: 'Kiểm tra tình trạng booking ticket.'
    )]
    public function checkQRStatusBookingTicket(Booking $booking)
    {
        $paymentStatusDTO = $this->bookingService->checkQRStatusBookingTicket($booking);

        return Response::json([
            'message' => 'Check status booking successful',
            'status' => $paymentStatusDTO->status->value,
            'trans_code' => $paymentStatusDTO->transactionCode,
            'trans_date' => $paymentStatusDTO->transactionDate?->format('Y-m-d'),
            'booking' => $booking
        ], 200);
    }

    #[Get(
        uri: '{booking:\d+}/qr-cancel',
        description: 'Hủy booking ticket.'
    )]
    public function cancelQRBookingTicket(Booking $booking)
    {
        $success = $this->bookingService->cancelQRBookingTicket($booking);
        if ($success) {
            return Response::json([
                'message' => 'Cancel booking successful.'
            ], 200);
        }

        return Response::json([
            'message' => 'Cancel booking failed.',
        ], 500);
    }

    #[Post(
        uri: '/online',
        excludedMiddlewares: [AuthMiddleware::class],
        description: 'Thêm mới booking ticket online'
    )]
    public function createBookingOnline(BookingTicketDTO $bookingTicketDTO, Request $request)
    {
        // Lấy business_id khi ko đăng nhập (áp dụng cho tất cả các vé cùng 1 NCC)
        $lang_id            = $request->getPreferredLanguage() ?? 'vi';
        $ticket_prices      = $request->input('ticket_prices', []);
        $ticket_price_id    = $ticket_prices[0]['ticket_price_id'];
        $business_id        = (int) $this->ticketPriceService->getBusinessIdByTicketPriceId($ticket_price_id);
        Context::put('user.business_id', $business_id);
        $place_id           = (int) $this->ticketPriceService->getPlaceIdByTicketPriceId($ticket_price_id);
        $payment_type       = (int) $request->input('payment_type', 0);
        $country_code       = (int) $request->input('country_code', 0);
        $first_name         = $request->input('first_name', '');
        $last_name          = $request->input('last_name', '');
        $email              = $request->input('email', '');
        $phone              = $request->input('phone', '');

        if (!empty($email)) {
            $check = $this->customerRepository->checkExistEmail($email);
            if ($check) {
                $one_customer = $this->customerRepository->getOneByEmail($email);
                if ($one_customer) {
                    $bookingTicketDTO->customer_id = $one_customer['id'];
                }
            } else {
                $data_create_customer = [
                    'first_name'    => $first_name,
                    'last_name'     => $last_name,
                    'full_name'     => $first_name . ' ' . $last_name,
                    'status'        => 1,
                    'email'         => $email,
                    'phone'         => $phone,
                    'country_id'    => $country_code,
                    'id_number'     => null,
                    'id_issue_date' => null,
                    'dob'           => null,
                ];
                $pivotAttrs = [
                    'priority_level' => $request->priority ?? PriorityLevel::URGENT,
                    'note' => $request->note ?? null,
                ];
                $create_customer = $this->customerService->createCustomer($data_create_customer, $pivotAttrs);
                $bookingTicketDTO->customer_id = $create_customer['customerId'] ?? 0;
            }
        }

        // Tạo booking
        $paymentEnum    = PaymentType::tryFrom($payment_type);
        $bookingTicketDTO->business_id = $business_id;
        $bookingTicket  = $this->bookingService->createBookingTicket($bookingTicketDTO);
        if ($bookingTicket) {
            #-- Tạo invoice và payment
            $data_payment_method = $this->paymentMethodService->getPaymentMethodByPaymentType(
                $business_id,
                $paymentEnum
            );
            $payment_method_id = $data_payment_method->id;
            $dto = PaymentDTO::fromArray([
                'booking_id'        => $bookingTicket->id,
                'price'             => $bookingTicket->total_price,
                'payment_method_id' => $payment_method_id,
            ]);

            [$_, $payment] = $this->paymentService->createPaymentTicket(
                $dto,
                PaymentStatus::PENDING
            );
            switch (PaymentType::tryFrom($payment_type)) {
                case PaymentType::NEXTPAY_ONLINE:
                    $query = [
                        'booking_id'        => $bookingTicket->id,
                        'invoice_id'        => $payment->invoice_id,
                        'payment_id'        => $payment->id,
                        'business_id'       => $business_id,
                        'place_id'          => $place_id,
                        'lang_id'           => $lang_id,
                        'payment_method'    => $payment_type,
                    ];
                    $response = Payon::create($request)->createOrderPaynow([
                        'merchant_request_id'   => 'booking_' . time(),
                        'amount'                => $bookingTicket->total_price,
                        'description'           => "Thanh toán của {$bookingTicket->email}",
                        'url_redirect'          => env('URL_FRONT_END') . '/' . $lang_id . '/payment-success',
                        'url_notify'            => route('bkticket.nextpay_notify', $query),
                        'url_cancel'            => route('bkticket.nextpay_cancel', $query),
                        'customer_fullname'     => "{$bookingTicket->full_name}",
                        'customer_email'        => $bookingTicket->email,
                        'customer_mobile'       => $bookingTicket->phone,
                    ]);
                    if (!empty($urlCheckout = $response['data']['url_checkout'])) {
                        return Response::json([
                            'message'           => 'Create booking successful',
                            'booking_id'        => $bookingTicket->id,
                            'booking'           => $bookingTicket,
                            'url'               => $urlCheckout,
                        ]);
                    }
                    break;
                case PaymentType::ONEPAY:
                    $urlCheckout = $this->onepayService->createPaymentUrl([
                        'booking_id'    => (int) $bookingTicket->id,
                        'amount'        => $bookingTicket->total_price,
                        'email'         => $bookingTicket->email,
                        'phone'         => $bookingTicket->phone,
                        'lang_id'       => $lang_id,
                        'business_id'   => (int) $business_id,
                        'place_id'      => (int) $place_id,
                        'invoice_id'    => (int) $payment->invoice_id,
                        'payment_id'    => (int) $payment->id,
                    ]);
                    if (!empty($urlCheckout)) {
                        return Response::json([
                            'message'    => 'Create booking successful',
                            'booking_id' => $bookingTicket->id,
                            'booking'    => $bookingTicket,
                            'url'        => $urlCheckout,
                        ]);
                    }
                    break;
            }
        }
        return Response::json([
            'message' => 'Create booking failed'
        ], 500);
    }

    #[Post(
        '/notify',
        excludedMiddlewares: [AuthMiddleware::class],
        name: 'nextpay_notify',
        description: 'Thêm dữ liệu so khớp với nextpay online'
    )]
    public function notifyBooking(Request $request)
    {
        $booking_id         = (int) $request->input('booking_id', 0);
        $invoice_id         = (int) $request->input('invoice_id', 0);
        $payment_id         = (int) $request->input('payment_id', 0);
        $business_id        = (int) $request->input('business_id', 0);
        $place_id           = (int) $request->input('place_id', 0);
        $lang_id            = $request->input('lang_id', 'en');
        $transaction_detail = $request->input('transaction_detail', []);
        $transaction_id     = $transaction_detail['transaction_id'];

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
                    $this->invoiceService->issueTicketInvoice($invoice, 'Nextpay Online');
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

        return Response::json([
            'message' => 'success',
        ], 200);
    }

    #[Get(
        '/cancel',
        excludedMiddlewares: [AuthMiddleware::class],
        name: 'nextpay_cancel',
        description: 'Hủy bỏ thanh toán NextPay online'
    )]
    public function cancelNextpayBooking(Request $request)
    {
        $bookingId      = (int) $request->input('booking_id', 0);
        $invoiceId      = (int) $request->input('invoice_id', 0);
        $paymentId      = (int) $request->input('payment_id', 0);
        $businessId     = (int) $request->input('business_id', 0);
        $paymentMethod  = (int) $request->input('payment_method', 0);
        $langId         = $request->input('lang_id', 'en');

        if ($bookingId && $invoiceId && $paymentId && $paymentMethod) {
            // Lấy thông tin booking
            $booking = $this->bookingService->getOne($bookingId);
            // Cập nhật trạng thái Invoice
            if ($invoice = $this->invoiceService->getOne($invoiceId)) {
                $this->invoiceService->updateStatusInvoice($invoice, InvoiceStatusEnum::FAILED);
            }
            // Cập nhật trạng thái Payment
            if ($payment = $this->paymentService->getOne($paymentId)) {
                $this->paymentService->updateStatusPaymentTicket($payment, PaymentStatus::FAILED);
            }
            // Gửi email thông báo huỷ
            Coroutine::defer(function () use ($businessId, $booking, $langId) {
                $this->mailTemplateService->sendMailCancelPayment([
                    'lang_id'     => $langId,
                    'type'        => 'booking_ticket_cancel',
                    'email'       => $booking->email,
                    'business_id' => $businessId,
                    'booking_id'  => $booking->id,
                ]);
            });
            // Redirect về trang frontend
            $redirectUrl = $this->paymentUrlService->buildUrlCancelled($langId, $bookingId, $paymentMethod);
            return Response::redirect($redirectUrl);
        }
        return Response::json([
            'status'  => 'error',
            'message' => 'Missing or invalid parameters (booking_id, invoice_id, payment_id, payment_method)',
        ], 400);
    }

    #[Put(
        uri: '{booking:\d+}/atm-cancel'
    )]
    public function cancelBooking(Booking $booking)
    {
        $success = $this->bookingService->cancelATMBookingTicket($booking);
        if ($success) {
            return Response::json([
                'message' => 'Hủy thanh toán thành công.',
            ]);
        }

        return Response::json([
            'message' => 'Hủy thanh toán thất bại.',
        ], 500);
    }

    #[Put(
        uri: '{booking:\d+}/atm-status'
    )]
    public function getBookingStatus(Booking $booking)
    {
        $paymentStatusDTO = $this->bookingService->checkATMStatusBookingTicket($booking);

        return Response::json([
            'message' => 'Check status booking successful',
            'status' => $paymentStatusDTO->status->value,
            'trans_code' => $paymentStatusDTO->transactionCode,
            'trans_date' => $paymentStatusDTO->transactionDate?->format('Y-m-d'),
            'booking' => $booking
        ], 200);
    }

    #[Post(
        uri: '/get-booking-by-transaction-code',
        excludedMiddlewares: [AuthMiddleware::class],
        description: 'Lấy thông tin booking theo transaction code'
    )]
    public function getBookingInfoByTransactionCode(Request $request)
    {
        $lang_id = $request->input('lang_id', 'en');
        $transaction_code = $request->input('transaction_code', '');
        if (!$transaction_code) {
            return Response::json([
                'message' => 'Transaction code không hợp lệ'
            ], 400);
        }
        $results = $this->paymentService->getBookingByTransactionCode($transaction_code);
        if (!$results) {
            return Response::json([
                'message' => 'Không tìm thấy booking'
            ], 400);
        }
        $results['price_format'] = $this->currencyService->formatPriceSymbol(
            $results['price'],
            $lang_id,
            $results['currency_id'],
        );
        $results['payment_type_name'] = PaymentType::from($results['payment_type_id'])->getTitle($lang_id);

        return Response::json([
            'message' => 'success',
            'data'    => $results,
        ], 200);
    }

    #[Get(
        uri: '/get-full-info-booking-web',
        middlewares: [ResolvePlaceDomain::class],
        excludedMiddlewares: [AuthMiddleware::class],
        description: 'Lấy full thông tin booking'
    )]
    public function getFullInfoBookingWeb(Request $request)
    {
        return $this->getFullInfoBooking($request);
    }

    #[Get(
        uri: '/get-full-info-booking',
        description: 'Lấy full thông tin booking'
    )]
    public function getFullInfoBooking(Request $request)
    {
        $langId         = $request->getPreferredLanguage() ?? 'en';
        $bookingId      = (int) $request->input('booking_id', 0);
        $place_id       = (int) $request->input('place_id', Context::get('place_id', 0));
        $business_id    = Context::get('user.business_id');

        if (empty($bookingId)) {
            return Response::json([
                'message' => 'Invalid conditions for retrieving booking information',
            ], 400);
        }

        // Data booking
        $data_booking = $this->bookingService->getFullInfoBooking($bookingId, $langId);
        if (!$data_booking) {
            return Response::json([
                'message' => 'Booking not found',
            ], 404);
        }
        $data_booking->currency_symbol = $this->currencyService->getSymbol($data_booking->currency_id);

        // Data booking item
        $data_booking_item = $this->bookingItemService->getBookingTicketItemsByBookingId($bookingId);
        if (!$data_booking_item->isEmpty()) {
            $arr_result = [];
            foreach ($data_booking_item as $item) {
                $ticketId = $item['ticket_id'];
                if (!isset($arr_result[$ticketId])) {
                    $arr_result[$ticketId] = [
                        'ticket_id'     => $ticketId,
                        'ticket_title'  => $item['ticket_title'],
                        'objects'       => [],
                    ];
                }
                $arr_result[$ticketId]['objects'][] = [
                    'entity_id'             => $item['entity_id'],
                    'title'                 => $item['title'],
                    'quantity'              => $item['quantity'],
                    'price_sale_before_tax' => $item['price_sale_before_tax'],
                    'price_sale_after_tax'  => $item['price_sale_after_tax'],
                    'total_sale_before_tax' => $item['total_sale_before_tax'],
                    'total_sale_after_tax'  => $item['total_sale_after_tax'],
                    'tax'                   => $item['tax'],
                    'tax_included'          => $item['tax_included'],
                    'used_time'             => $item['used_time'],
                    'usage_status'          => $item['usage_status'],
                    'checker_id'            => $item['checker_id'],
                ];
            }
            // Reset key về dạng mảng thường
            $arr_result = array_values($arr_result);
            $data_booking->booking_item = $arr_result;
        }

        // Lấy tên phương thức thanh toán
        $arr_payment_type = $this->paymentMethodService->getArrayPaymentType(
            $data_booking->payment_method_id,
            $business_id,
            $langId
        );
        $data_booking->arr_payment_type = $arr_payment_type;

        // Lấy tên trạng thái sử dụng dịch vụ của booking
        $arr_service_usage_status = $this->bookingItemService->getArrOverallUsageStatusByBookingId(
            $bookingId,
            $langId
        );
        $data_booking->arr_service_usage_status = $arr_service_usage_status;

        // Lấy thông tin điếm bán
        $data_place = $this->placeRepository->getOne($place_id);
        $data_booking->data_place = $data_place;

        #-- Lấy danh sách user trong company
        $staff_data = Company::listStaff($business_id, $langId, 1);
        $list_potential = [];
        foreach ($staff_data as $key => $value) {
            $list_potential[] = [
                'title' => $value['name'],
                'value' => $key,
            ];
        }
        $cashier_id     = $data_booking->created_user_id;
        $cashier_key    = array_search($cashier_id, array_column($list_potential, 'value'));
        $cashier        = $cashier_key ? $list_potential[$cashier_key]['title'] : '';
        $data_booking->cashier = $cashier;

        // Lấy loại giá
        $data_booking->arr_price_type = [
            'value' => $data_booking->price_type,
            'title' => PriceType::from($data_booking->price_type)->getTitle($langId)
        ];

        // Lấy QR checkin
        $qr_checkin_url = Crypto::encrypt($data_booking->invoice_id);
        $data_booking->qr_checkin = $qr_checkin_url;

        return Response::json([
            'message' => 'Get full booking infor successfully',
            'data'    => $data_booking,
        ], 200);
    }
}