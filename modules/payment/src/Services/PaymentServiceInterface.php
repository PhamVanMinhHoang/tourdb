<?php

namespace Vietiso\Modules\Payment\Services;

use Carbon\Carbon;
use Vietiso\Core\Collection\Collection;
use Vietiso\Modules\Common\Services\BaseServiceInterface;
use Vietiso\Modules\Payment\DTOs\Request\PaymentDTO;
use Vietiso\Modules\Payment\Enums\PaymentStatus;
use Vietiso\Modules\Payment\Models\Payment;

interface PaymentServiceInterface extends BaseServiceInterface
{
    /**
     * Tạo payment ticket và invoice cùng thời điểm
     * 
     * @return [invoice, payment]|null
     */
    public function createPaymentTicket(
        PaymentDTO $paymentDTO,
        PaymentStatus $paymentStatus
    ): ?array;

    /**
     * Chi tiết thông tin 1 thanh toán.
     */
    public function getOne(int $paymentId): ?Payment;

    /**
     * Cập nhật trạng thái payment ticket 
     */
    public function updateStatusPaymentTicket(
        Payment $payment,
        PaymentStatus $paymentStatus,
        string $transaction_code = '',
    ): bool;

    /**
     * Chi tiết thông tin 1 booking theo transaction_code.
     */
    public function getBookingByTransactionCode(string $transaction_code): ?Payment;

    /**
     * Lấy tổng doanh thu trong khoảng thời gian của 1 địa điểm.
     */
    public function totalPriceInDateRange(string|Carbon|null $startDate, string|Carbon|null $endDate, int $place_id): ?float;

    /**
     * Tính tổng price theo từng loại payment_method_id của 1 địa điểm trong khoảng thời gian.
     */
    public function totalPricePaymentMethodInDateRange(string|Carbon|null $startDate, string|Carbon|null $endDate, $place_id): Collection;

    /**
     * Chi tiết thông tin 1 payment theo booking_id.
     */
    public function getInfoPaymentByBookingId(string $booking_id): ?Payment;
}