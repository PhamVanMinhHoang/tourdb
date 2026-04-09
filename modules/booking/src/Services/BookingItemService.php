<?php

namespace Vietiso\Modules\Booking\Services;

use Carbon\Carbon;
use Vietiso\Core\Collection\Collection;
use Vietiso\Core\Database\DB;
use Vietiso\Modules\Booking\Enums\OverallUsageStatusEnum;
use Vietiso\Modules\Booking\Enums\TypeService;
use Vietiso\Modules\Booking\Enums\BookingItem\UsageStatusEnum;
use Vietiso\Modules\Booking\Models\BookingItem;
use Vietiso\Modules\Common\Helpers\Company;
use Vietiso\Modules\Common\Services\BaseService;
use Vietiso\Modules\Payment\Enums\PaymentStatus;

class BookingItemService extends BaseService implements BookingItemServiceInterface
{
    protected string $model = BookingItem::class;

    public function getBookingTicketItemsByBookingId(int $bookingId): Collection
    {
        return $this->model()
            ->join('ticket_prices', 'ticket_prices.id', 'booking_items.entity_id')
            ->join('place_objects', 'place_objects.id', 'ticket_prices.place_object_id')
            ->join('tickets', 'tickets.id', 'ticket_prices.ticket_id')
            ->where('booking_items.booking_id', $bookingId)
            ->where('booking_items.type_service', TypeService::TICKET)
            ->select(
                'booking_items.entity_id',
                'booking_items.price_sale_before_tax',
                'booking_items.price_sale_after_tax',
                'booking_items.total_sale_before_tax',
                'booking_items.total_sale_after_tax',
                'booking_items.discount',
                'booking_items.quantity',
                'booking_items.tax',
                'booking_items.tax_included',
                'booking_items.price_type',
                'booking_items.used_time',
                'booking_items.usage_status',
                'booking_items.checker_id',

                'place_objects.title',

                'tickets.id as ticket_id',
                'tickets.title as ticket_title',
            )
            ->get();
    }

    /**
     * Hiển thị danh sách booking cho người kiểm xoát vé.
     * 
     * @return Collection<BookingItem>
     */
    public function getListBookingItemsForChecker(int $bookingId): Collection
    {
        $bookingItems = $this->model()
            ->join('ticket_prices', 'ticket_prices.id', 'booking_items.entity_id')
            ->join('place_objects', 'place_objects.id', 'ticket_prices.place_object_id')
            ->join('tickets', 'tickets.id', 'ticket_prices.ticket_id')
            ->where('booking_items.booking_id', $bookingId)
            ->where('booking_items.type_service', TypeService::TICKET)
            ->select(
                'place_objects.title',
                'booking_items.quantity',
                'tickets.intro',
                'tickets.title as ticket_title',
                'booking_items.usage_status',
                'booking_items.checker_id',
                'booking_items.id',
                'booking_items.used_time',
            )
            ->get();

        $checkerIds = $bookingItems->pluck('checker_id')->unique()->filter(fn($checkerId) => $checkerId > 0);
        if ($checkerIds->isNotEmpty()) {
            $listPotentialContact = Company::getListPotentialContactIdByIds($checkerIds);
        } else {
            $listPotentialContact = [];
        }

        return $bookingItems->map(function ($bookingItem) use ($listPotentialContact) {
            $bookingItem['checker_name'] = '';
            $bookingItem['intro'] = strip_tags($bookingItem['intro']);
            if (!empty($listPotentialContact)) {
                foreach ($listPotentialContact as $potentialContact) {
                    if ($potentialContact['user_id'] == $bookingItem['checker_id']) {
                        $bookingItem['checker_name'] = $potentialContact['name'];
                    }
                }
            }
            return $bookingItem;
        });
    }

    /**
     * Lấy tổng số vé đã bán trong khoảng thời gian của 1 điểm.
     */
    public function totalQuantityTicketSoldInDateRange(string|Carbon|null $startDate, string|Carbon|null $endDate, int $place_id): ?int
    {
        $query = $this->model()
            ->from('booking_items as bi')
            ->join('bookings', 'bookings.id', 'bi.booking_id', '=')
            ->join('counters', 'counters.id', 'bookings.counter_id', '=')
            ->join('payments', 'payments.booking_id', 'bookings.id', '=')
            ->where('payments.status', PaymentStatus::PAID)
            ->where('counters.place_id', $place_id);

        if (!empty($startDate) && !empty($endDate)) {
            $query->whereBetween('bi.created_at', [$startDate, $endDate]);
        }

        return $query->sum('quantity');
    }

    /**
     * Lấy mảng 'usage_status' của các booking item theo booking ID.
     * Nếu tất cả các booking item đều có 'usage_status' = 1 thì trả về 'USED';
     * nếu tất cả đều là 0 thì trả về 'UNUSED';
     * nếu có cả 0 và 1 thì trả về 'INUSE'.
     * nếu không có booking item nào thì trả về null.
     * @param int $bookingId
     * @return int|null
     */
    public function getOverallUsageStatusByBookingId(int $bookingId): ?int
    {
        $used = UsageStatusEnum::USED->value;

        $usageStatuses = $this->model()
            ->where('booking_id', $bookingId)
            ->pluck('usage_status')->unique()
            ->toArray();
        if (empty($usageStatuses)) {
            return null;
        }
        if (count($usageStatuses) == $used) {
            return $usageStatuses[0] == $used ? OverallUsageStatusEnum::USED->value : OverallUsageStatusEnum::UNUSED->value;
        }
        return OverallUsageStatusEnum::INUSE->value;
    }

    /**
     * Lấy trạng thái sử dụng dịch vụ của booking (value + title + color)
     */
    public function getArrOverallUsageStatusByBookingId(
        int $bookingId,
        string $langId = 'en'
    ): ?array {
        $usageStatuses = $this->model()
            ->where('booking_id', $bookingId)
            ->pluck('usage_status')
            ->unique()
            ->toArray();
        if (empty($usageStatuses)) {
            return null;
        }
        $status = null;
        // Nếu tất cả = 0
        if (count($usageStatuses) === 1 && $usageStatuses[0] === UsageStatusEnum::UNUSED->value) {
            $status = OverallUsageStatusEnum::UNUSED;
        }
        // Nếu tất cả = 1
        elseif (count($usageStatuses) === 1 && $usageStatuses[0] === UsageStatusEnum::USED->value) {
            $status = OverallUsageStatusEnum::USED;
        }
        // Có cả 0 và 1
        else {
            $status = OverallUsageStatusEnum::INUSE;
        }
        return $status->toArray($langId, $status->value);
    }

    /**
     * Lấy place_id theo booking_id
     */
    public function getPlaceIdByBookingId(int $bookingId)
    {
        $query = $this->model()
            ->join('ticket_prices', 'ticket_prices.id', 'booking_items.entity_id', '=')
            ->where('booking_items.booking_id', $bookingId)
            ->select('ticket_prices.place_id')
            ->first();

        return $query;
    }

    /** Gom theo tháng */
    public function getTicketsByMonth($start, $end, $place_id): array
    {
        // Query nhóm theo tháng trong khoảng filter
        $rows = DB::table('booking_items as bi')
            ->selectRaw("DATE_FORMAT(default_bi.created_at, '%Y-%m') AS bucket, COALESCE(SUM(default_bi.quantity), 0) AS total")
            ->join('bookings', 'bookings.id', 'bi.booking_id', '=')
            ->join('counters', 'counters.id', 'bookings.counter_id', '=')
            ->join('payments', 'payments.booking_id', 'bookings.id', '=')
            ->where('payments.status', PaymentStatus::PAID)
            ->where('counters.place_id', $place_id)
            ->whereBetween('bi.created_at', [$start, $end])
            ->groupBy('bucket')
            ->orderBy('bucket')
            ->get()
            ->pluck('total', 'bucket')
            ->toArray();

        // Fill các tháng không có dữ liệu
        $result = [];
        $cursor = $start->copy()->startOfMonth();
        while ($cursor <= $end) {
            $key = $cursor->format('Y-m');
            $result[$key] = (int)($rows[$key] ?? 0);
            $cursor->addMonth();
        }

        return $result;
    }

    /** Gom theo ngày */
    public function seriesByDay($start, $end, $place_id): array
    {
        $row = DB::table('booking_items as bi')
            ->join('bookings', 'bookings.id', 'bi.booking_id', '=')
            ->join('counters', 'counters.id', 'bookings.counter_id', '=')
            ->join('payments', 'payments.booking_id', 'bookings.id', '=')
            ->where('payments.status', PaymentStatus::PAID)
            ->where('counters.place_id', $place_id)
            ->whereBetween('bi.created_at', [$start, $end])
            ->selectRaw("DATE_FORMAT(default_bi.created_at, '%m-%d') AS bucket, COALESCE(SUM(default_bi.quantity), 0) AS total")
            ->groupBy('bucket')
            ->orderBy('bucket')
            ->get()
            ->pluck('total', 'bucket')
            ->toArray();

        // Fill các ngày không có dữ liệu
        $result = [];
        $cursor = $start->copy()->startOfDay();
        while ($cursor <= $end) {
            $key = $cursor->format('m-d');
            $result[$key] = (int)($row[$key] ?? 0);
            $cursor->addDay();
        }

        return $result;
    }

    /** Gom theo thứ trong tuần (Thứ 2..Chủ nhật) trong khoảng filter */
    public function seriesByWeekday($start, $end, $place_id): array
    {
        $row = DB::table('booking_items as bi')
            ->selectRaw('WEEKDAY(default_bi.created_at) AS bucket, COALESCE(SUM(default_bi.quantity), 0) AS total')
            ->join('bookings', 'bookings.id', 'bi.booking_id', '=')
            ->join('counters', 'counters.id', 'bookings.counter_id', '=')
            ->join('payments', 'payments.booking_id', 'bookings.id', '=')
            ->where('payments.status', PaymentStatus::PAID)
            ->where('counters.place_id', $place_id)
            ->whereBetween('bi.created_at', [$start, $end])
            ->groupBy('bucket')
            ->orderBy('bucket')
            ->get()
            ->pluck('total', 'bucket')
            ->toArray();

        // Mảng label thứ trong tuần
        $labels = [
            0 => 'Monday',
            1 => 'Tuesday',
            2 => 'Wednesday',
            3 => 'Thursday',
            4 => 'Friday',
            5 => 'Saturday',
            6 => 'Sunday',
        ];

        // Fill các ngày không có dữ liệu
        $result = [];
        foreach ($labels as $key => $label) {
            $result[$label] = (int)($row[$key] ?? 0);
        }

        return $result;
    }

    /** Gom theo giờ trong 1 ngày */
    public function seriesByHour($start, $end, $place_id): array
    {
        $row = DB::table('booking_items as bi')
            ->selectRaw('HOUR(default_bi.created_at) AS bucket, COALESCE(SUM(default_bi.quantity), 0) AS total')
            ->join('bookings', 'bookings.id', 'bi.booking_id', '=')
            ->join('counters', 'counters.id', 'bookings.counter_id', '=')
            ->join('payments', 'payments.booking_id', 'bookings.id', '=')
            ->where('payments.status', PaymentStatus::PAID)
            ->where('counters.place_id', $place_id)
            ->whereBetween('bi.created_at', [$start, $end])
            ->groupBy('bucket')
            ->orderBy('bucket')
            ->get()
            ->pluck('total', 'bucket')
            ->toArray();

        // Fill các giờ không có dữ liệu
        $result = [];
        for ($hour = 0; $hour < 24; $hour++) {
            $label = sprintf('%02d:00', $hour);
            $result[$label] = (int)($row[$hour] ?? 0);
        }

        return $result;
    }

    /**
     * Lấy danh sách booking item theo danh sách booking ID.
     * 
     * @return Collection<BookingItem>
     */
    public function getListBookingItemByBookingIds(iterable $bookingIds): Collection
    {
        return $this
            ->model()
            ->whereIn('booking_id', $bookingIds)
            ->get();
    }
}