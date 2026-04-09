<?php

namespace Vietiso\Modules\Booking\Services;

use Carbon\Carbon;
use Vietiso\Core\Collection\Collection;
use Vietiso\Core\Date\Date;
use Vietiso\Modules\Booking\DTOs\BookingDTO;
use Vietiso\Modules\Booking\DTOs\BookingTicketDTO;
use Vietiso\Modules\Booking\Enums\TypeService;
use Vietiso\Modules\Booking\Models\Booking;
use Vietiso\Modules\Common\Services\BaseServiceInterface;
use Vietiso\Modules\Payment\DTOs\PaymentStatusDTO;
use Vietiso\Modules\Payment\Enums\PaymentType;

interface BookingServiceInterface extends BaseServiceInterface
{
    /**
     * Tạo một booking rỗng (booking dành cho tour).
     */
    public function createEmptyBooking(): Booking;

    /**
     * Cập nhật booking.
     */
    public function updateBooking(BookingDTO $bookingDTO): Booking|false;

    /**
     * Thêm booking ticket.
     */
    public function createBookingTicket(BookingTicketDTO $BookingTicketDTO): Booking;

    /**
     * Kiểm tra tình trạng booking ticket qua qr.
     */
    public function checkQRStatusBookingTicket(Booking|int $booking): PaymentStatusDTO;

    /**
     * Hủy qr booking ticket.
     */
    public function cancelQRBookingTicket(Booking|int $booking): bool;

    /**
     * Kiểm tra tình trạng booking ticket qua atm.
     */
    public function checkATMStatusBookingTicket(Booking|int $booking): PaymentStatusDTO;

    /**
     * Hủy atm booking ticket.
     */
    public function cancelATMBookingTicket(Booking|int $booking): bool;

    /**
     * Lấy thông tin doanh thu một loại dịch trong 1 ngày.
     */
    public function getDailyBookedAmountByService(TypeService $typeService, int|array $entityId, Date $date);

    /**
     * Lấy tổng số người mua trong khoảng thời gian của 1 điểm.
     */
    public function totalCustomerBookInDateRange(string|Carbon|null $startDate, string|Carbon|null $endDate, $place_id): ?int;

    /**
     * Lấy tổng vế bán cho từng quầy trong khoảng thời gian của 1 điểm.
     */
    public function totalQuantityForCounterInDateRange(string|Carbon|null $startDate, string|Carbon|null $endDate, $place_id): ?Collection;

    /**
     * Lấy tổng giá bán cho từng quầy trong khoảng thời gian của 1 điểm.
     */
    public function totalPriceForCounterInDateRange(string|Carbon|null $startDate, string|Carbon|null $endDate, $place_id): ?Collection;

    /**
     * Lấy 1 bản ghi booking theo ID.
     */
    public function getOne(int $bookingId): ?Booking;

    /**
     * Lấy full thông tin booking
     */
    public function getFullInfoBooking(int $bookingId, string $langId = 'vi'): ?Booking;

    /**
     * Lấy danh sách booking sắp sử dụng của customer.
     */
    public function getListUpcomingBookingByCustomerId(int $customerId): Collection;

    /**
     * Lấy danh sách booking đã dùng của customer.
     */
    public function getListCompletedBookingByCustomerId(int $customerId): Collection;

    /**
     * Lấy danh sách booking đã hủy của customer.
     */
    public function getListCanceledBookingByCustomerId(int $customerId): Collection;
}