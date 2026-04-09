<?php

namespace Vietiso\Modules\Booking\Services;

use Carbon\Carbon;
use Vietiso\Core\Collection\Collection;
use Vietiso\Modules\Booking\Models\BookingItem;
use Vietiso\Modules\Common\Services\BaseServiceInterface;

interface BookingItemServiceInterface extends BaseServiceInterface
{
    /**
     * Lấy booking item là ticket theo booking ID.
     * Chỉ lấy các trường (entity_id, quantity, price_sale, discount, total_sale)
     * và tính tổng quantity cho mỗi entity_id
     * @return Collection<BookingItem>
     */
    public function getBookingTicketItemsByBookingId(int $bookingId): Collection;

    /**
     * Hiển thị danh sách booking cho người kiểm xoát vé.
     * 
     * @return Collection<BookingItem>
     */
    public function getListBookingItemsForChecker(int $bookingId): Collection;

    /**
     * Lấy tổng số vé đã bán trong khoảng thời gian của 1 điểm.
     */
    public function totalQuantityTicketSoldInDateRange(string|Carbon|null $startDate, string|Carbon|null $endDate, int $place_id): ?int;

    /**
     * Lấy mảng 'usage_status' của các booking item theo booking ID.
     * Nếu tất cả các booking item đều có 'usage_status' = 1 thì trả về 'USED';
     * nếu tất cả đều là 0 thì trả về 'UNUSED';
     * nếu có cả 0 và 1 thì trả về 'INUSE'.
     * nếu không có booking item nào thì trả về null.
     * @param int $bookingId
     * @return string|null
     */
    public function getOverallUsageStatusByBookingId(int $bookingId): ?int;

    /**
     * Lấy trạng thái sử dụng dịch vụ của booking (value + title + color)
     */
    public function getArrOverallUsageStatusByBookingId(
        int $bookingId,
        string $langId = 'en'
    ): ?array;

    /**
     * Lấy place_id theo booking_id
     */
    public function getPlaceIdByBookingId(int $bookingId);

    /** Gom theo tháng */
    public function getTicketsByMonth($start, $end, $place_id): array;

    /** Gom theo ngày */
    public function seriesByDay($start, $end, $place_id): array;

    /** Gom theo thứ trong tuần (Thứ 2..Chủ nhật) trong khoảng filter */
    public function seriesByWeekday($start, $end, $place_id): array;

    /** Gom theo giờ trong 1 ngày */
    public function seriesByHour($start, $end, $place_id): array;

    /**
     * Lấy danh sách booking item theo danh sách booking ID.
     * 
     * @return Collection<BookingItem>
     */
    public function getListBookingItemByBookingIds(iterable $bookingIds): Collection;
}