<?php

namespace Vietiso\Modules\Payment\Services;

use Carbon\Carbon;
use Vietiso\Core\Collection\Collection;
use Vietiso\Core\Context\Context;
use Vietiso\Core\Coroutine\Coroutine;
use Vietiso\Core\Database\DB;
use Vietiso\Core\Date\Date;
use Vietiso\Modules\Billing\Contracts\InvoiceServiceInterface;
use Vietiso\Modules\Billing\DTO\InvoiceDTO;
use Vietiso\Modules\Billing\Enums\InvoiceStatusEnum;
use Vietiso\Modules\Billing\Enums\InvoiceTypeEnum;
use Vietiso\Modules\Booking\Services\BookingItemServiceInterface;
use Vietiso\Modules\Common\Services\BaseService;
use Vietiso\Modules\Payment\DTOs\Request\PaymentDTO;
use Vietiso\Modules\Payment\Enums\CurrencyEnum;
use Vietiso\Modules\Payment\Enums\PaymentStatus;
use Vietiso\Modules\Payment\Models\Payment;

class PaymentService extends BaseService implements PaymentServiceInterface
{
    protected string $model = Payment::class;

    public function __construct(
        protected PaymentMethodServiceInterface $paymentMethodService,
        protected InvoiceServiceInterface $invoiceService,
        protected BookingItemServiceInterface $bookingItemService,
    ) {}

    /**
     * Tạo payment ticket và invoice cùng thời điểm
     * 
     * @return [invoice, payment]|null
     */
    public function createPaymentTicket(
        PaymentDTO $paymentDTO,
        PaymentStatus $paymentStatus,
    ): ?array {
        $payment = $this->model()
            ->where('booking_id', $paymentDTO->booking_id)
            ->first();
        if ($payment) {
            return [
                $this->invoiceService->detailTicketInvoice($payment->invoice_id),
                $payment
            ];
        }

        $results = DB::transaction(function () use ($paymentDTO, $paymentStatus) {
            $invoice = $this->invoiceService->createInvoice(InvoiceDTO::fromArray([
                'booking_id' => $paymentDTO->booking_id,
                'business_id' => Context::get('user.business_id'),
                'status' => InvoiceStatusEnum::PENDING,
                'total_amount' => $paymentDTO->price,
                'total_amount_before_tax' => $paymentDTO->price,
                'total_discount' => 0,
                'inv_type' => InvoiceTypeEnum::TICKET,
                'accounting_date' => Date::now(),
                'due_date' => Date::now(),
            ]));
            $paymentDTO->status = $paymentStatus;
            $paymentDTO->payment_date = Date::now();
            $paymentDTO->invoice_id = $invoice->id;
            $payment = $this->model()->create($paymentDTO);
            return [
                $this->invoiceService->detailTicketInvoice($invoice->id),
                $payment,
            ];
        });

        if (!empty($results)) {
            if ($paymentStatus === PaymentStatus::PAID) {
                [$invoice] = $results;
                Coroutine::defer(function () use ($invoice) {
                    $this->invoiceService->issueTicketInvoice($invoice, 'Chuyển Khoản');
                });
            }
            return $results;
        }

        return null;
    }

    /**
     * Chi tiết thông tin 1 thanh toán.
     */
    public function getOne(int $paymentId): ?Payment
    {
        return Payment::where('id', $paymentId)
            ->first();
    }

    /**
     * Cập nhật trạng thái payment ticket 
     */
    public function updateStatusPaymentTicket(
        Payment $payment,
        PaymentStatus $paymentStatus,
        string $transaction_code = '',
    ): bool {
        $payment = $this->model()
            ->where('id', $payment->id)
            ->first();

        if ($payment) {
            // cập nhật trạng thái
            $payment->status = $paymentStatus;
            $payment->transaction_code = $transaction_code;
            return $payment->save();
        }

        return false;
    }

    /**
     * Tạo yêu cầu thanh toán tới POS.
     */
    public function createPaymentRequestToPOS() {}

    /**
     * Chi tiết thông tin 1 booking theo transaction_code.
     */
    public function getBookingByTransactionCode(string $transaction_code): ?Payment
    {
        $query = $this->model()
            ->select(
                'payments.id as payment_id',
                'payments.invoice_id',
                'payments.price',
                'payments.status as payment_status',
                'payments.payment_method_id',
                'payments.transaction_code',
                'payments.currency_id',
                'payments.payment_date',
                'payments.booking_id',

                'bookings.code as booking_code',
                'bookings.customer_id',
                'bookings.agent_id',
                'bookings.full_name',
                'bookings.email',
                'bookings.phone',

                'payment_methods.payment_type_id',
            )
            ->where('transaction_code', $transaction_code)
            ->join('bookings', 'bookings.id', 'payments.booking_id')
            ->join('payment_methods', 'payment_methods.id', 'payments.payment_method_id')
            ->first();

        return $query;
    }

    /**
     * Lấy tổng doanh thu trong khoảng thời gian của 1 địa điểm.
     */
    public function totalPriceInDateRange(string|Carbon|null $startDate, string|Carbon|null $endDate, int $place_id): ?float
    {
        $query = DB::table('payments as p')
            ->selectRaw('COALESCE(SUM(default_p.price), 0) as total_price')
            ->whereExists(function ($query) use ($startDate, $endDate, $place_id) {
                $query->select(DB::raw(1))
                    ->from('bookings as b')
                    ->join('counters as c', 'c.id', 'b.counter_id')
                    ->whereColumn('b.id', 'p.booking_id')
                    ->where('c.place_id', $place_id)
                    ->where('p.status', PaymentStatus::PAID)
                    ->whereNull('p.deleted_at');

                if (!empty($startDate) && !empty($endDate)) {
                    $query->whereBetween('p.payment_date', [$startDate, $endDate]);
                }
            });
        return $query->value('total_price');
    }

    /**
     * Lấy tổng price theo payment_type_id (join default_payment_methods) của 1 địa điểm trong khoảng thời gian.
     */
    public function totalPricePaymentMethodInDateRange(string|Carbon|null $startDate, string|Carbon|null $endDate, $place_id): Collection
    {
        $currencyVietNam = CurrencyEnum::VND->value;
        $table = $this->model()->getTable();
        $query = DB::table('payment_methods as pm')
            ->leftJoin("{$table} as p", function ($join) use ($currencyVietNam, $startDate, $endDate) {
                $join->on('p.payment_method_id', 'pm.id')
                    ->where('p.currency_id', $currencyVietNam)
                    ->where('p.status', PaymentStatus::PAID)
                    ->whereNull('p.deleted_at');
                if (!empty($startDate) && !empty($endDate)) {
                    $join->whereBetween('p.payment_date', [$startDate, $endDate]);
                }
            })
            ->leftJoin('currencies as c', 'c.id', 'p.currency_id', '=')
            ->leftJoin('bookings as b', 'b.id', 'p.booking_id', '=')
            ->leftJoin('counters as co', 'co.id', 'b.counter_id')
            ->select(
                'pm.payment_type_id',
                DB::raw('COALESCE(SUM(CASE WHEN default_co.place_id = ? THEN default_p.price ELSE 0 END), 0) as total_price', [$place_id]),
                DB::raw('(SELECT symbol FROM default_currencies WHERE id = ? LIMIT 1) as symbol_fix', [$currencyVietNam]),
            )
            ->groupBy('pm.payment_type_id')  // symbol có thể là NULL với phương thức không có payment
            ->orderBy('pm.payment_type_id')
            ->get();
        return $query;
    }

    /**
     * Chi tiết thông tin 1 payment theo booking_id.
     */
    public function getInfoPaymentByBookingId(string $booking_id): ?Payment
    {
        $query = $this->model()
            ->where('booking_id', $booking_id)
            ->first();
        return $query;
    }
}