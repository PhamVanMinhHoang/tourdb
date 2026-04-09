<?php

namespace Vietiso\Modules\Booking\Services;

use Carbon\Carbon;
use Vietiso\Modules\Payment\Enums\PaymentType;
use Vietiso\Modules\Payment\Services\PaymentServiceInterface;

class ReportService implements ReportServiceInterface
{
    public function __construct(
        protected BookingServiceInterface $bookingService,
        protected BookingItemServiceInterface $bookingItemService,
        protected PaymentServiceInterface $paymentService,
    ) {}

    public function buildBookingReportData($startDate,$endDate,$place_id, $lang_id): array
    {
        // Lấy tổng giá trị payment trong khoảng thời gian
        $data_total_payment = $this->paymentService->totalPriceInDateRange(
            $startDate,
            $endDate,
            $place_id
        );

        // Lấy tổng số lượng vé đã bán trong khoảng thời gian của 1 địa điểm
        $data_total_quantity_ticket_sold = $this->bookingItemService->totalQuantityTicketSoldInDateRange(
            $startDate,
            $endDate,
            $place_id
        );

        // Lấy tổng số khách hàng đã book trong khoảng thời gian của 1 địa điểm
        $data_total_customer = $this->bookingService->totalCustomerBookInDateRange(
            $startDate,
            $endDate,
            $place_id
        );

        $ticket_series = $this->getTicketSeries($place_id, $startDate, $endDate, 'Y-m-d');

        // Lấy tổng giá trị payment theo từng phương thức thanh toán trong khoảng thời gian
        $data_total_payment_by_payment_method = $this->paymentService->totalPricePaymentMethodInDateRange(
            $startDate,
            $endDate,
            $place_id
        );

        $sum_total_price = 0;
        $data_total_payment_by_payment_method_map = [];
        foreach ($data_total_payment_by_payment_method as $key => $item) {
            $paymentType = PaymentType::from($item['payment_type_id']);
            $data_total_payment_by_payment_method_map[$key] = [
                'type'             => $paymentType->getGroupType(),
                'total_price'       => $item['total_price'],
//                'currency_id'       => $item['currency_id'],
//                'code'              => $item['code'],
                'symbol'            => $item['symbol_fix'],
                'color'             => $paymentType->getGroupColor(),
            ];

            $sum_total_price += $item['total_price'];
        }
        $data_by_payment_method = collect($data_total_payment_by_payment_method_map)
            ->groupBy('type')
            ->map(function ($items, $type) {
                return [
                    'type'        => $type,
                    'total_price' => $items->sum(function ($item) {
                        return (float)$item['total_price'];
                    }),
                    'symbol'      => $items->first()['symbol'],
                    'color'       => $items->first()['color'],
                ];
            })->values()->all();

        // Lấy tổng số lượng vé của từng quầy trong khoảng thời gian
        $data_total_quantity_for_counter = $this->bookingService->totalQuantityForCounterInDateRange(
            $startDate,
            $endDate,
            $place_id
        );
        // Lấy tổng giá trị payment của từng quầy trong khoảng thời gian
        $data_total_price_for_counter = $this->bookingService->totalPriceForCounterInDateRange(
            $startDate,
            $endDate,
            $place_id
        );
        // Convert thành collection key-value theo counter_id
        $quantityByCounter = collect($data_total_quantity_for_counter)
            ->filter(fn($item) => !is_null($item->counter_id)) // bỏ counter_id null
            ->keyBy('counter_id');
        $priceByCounter = collect($data_total_price_for_counter)
            ->filter(fn($item) => !is_null($item->counter_id)) // bỏ counter_id null
            ->keyBy('counter_id');
        $priceQuantityByCounter = $quantityByCounter->map(function ($item, $counterId) use ($priceByCounter) {
            return [
                'counter_id'     => $counterId,
                'counter_title'   => $item->counter_title,
                'total_quantity' => $item->total_quantity ?? 0,
                'total_price'    => $priceByCounter[$counterId]->total_price ?? 0,
            ];
        })->values();

        return [
            'total_payment'                     => $data_total_payment,
            'total_quantity_ticket_sold'        => $data_total_quantity_ticket_sold,
            'total_customer'                    => $data_total_customer,
            'total_payment_by_payment_method'   => $data_by_payment_method,
            'total_price_quantity_by_counter'   => $priceQuantityByCounter,
            'ticket_series' => $ticket_series,
            'sum_total_price'                  => $sum_total_price,
        ];
    }

    /**
     * Tính khoảng cách giữa 2 ngày theo logic:
     * - Nếu > 0 tháng => trả về số tháng
     * - Nếu tháng = 0 và > 0 tuần => trả về số tuần
     * - Nếu tuần = 0 => trả về số ngày
     *
     * @param string|Carbon $startDate   Ngày bắt đầu (string theo $format hoặc Carbon)
     * @param string|Carbon $endDate     Ngày kết thúc (string theo $format hoặc Carbon)
     * @param  string         $format      Định dạng ngày nếu truyền string (mặc định d/m/Y)
     * @return array{months:int, weeks:int, days:int}
     */
    public function getTicketSeries($place_id, Carbon|string|null $startDate, Carbon|string|null $endDate, string $format = 'd/m/Y'): array
    {
        // Nếu startDate null lấy ngày đầu tiên của năm hiện tại
        if (is_null($startDate)) {
            $startDate = Carbon::now()->startOfYear();
        }
        // Nếu endDate null lấy ngày hiện tại
        if (is_null($endDate)) {
            $endDate = Carbon::now();
        }

        $start = $startDate instanceof Carbon
            ? $startDate->copy()
            : Carbon::createFromFormat($format, $startDate)->startOfDay();

        $end = $endDate instanceof Carbon
            ? $endDate->copy()
            : Carbon::createFromFormat($format, $endDate)->startOfDay();

        if ($end->lessThan($start)) {
            [$start, $end] = [$end, $start];
        }

        // Tính số tháng
        $months = (int) $start->diffInMonths($end, true);

        $weeks = 0;
        $days = 0;

        if ($months === 0) {
            // tuần = floor(ngày / 7) để luôn là tuần trọn vẹn
            $totalDays = $start->diffInDays($end, true); // float
            $weeks = (int) floor($totalDays / 7);

            if ($weeks === 0) {
                // ngày: làm tròn hoặc ép int tùy nhu cầu; thường int-cast là đủ
                $days = (int) round($totalDays);
            }
        }

        // Nếu cùng 1 ngày -> lấy theo giờ
        if ($start->isSameDay($end)) {
            return $this->bookingItemService->seriesByHour($start, $end, $place_id); // ["00:00" => 0, ..., "23:00" => n]
        }

        // Nếu > 1 tháng -> lấy theo tháng
        if ($months > 1){
            return $this->bookingItemService->getTicketsByMonth($start, $end, $place_id);  // [YYYY-MM => count]
        }

        // Nếu đúng 1 tháng hoặc < 1 tháng nhưng > 1 tuần -> lấy theo ngày
        if ($months === 1 || ($months === 0 && $weeks > 1)) {
            return $this->bookingItemService->seriesByDay($start, $end,$place_id);   // [YYYY-MM-DD => count]
        }

        // Nếu đúng 1 tuần hoặc < 1 tuần nhưng > 1 ngày -> lấy theo thứ trong tuần
        if ($months === 0 && $weeks === 0 && $days > 1) {
            return $this->bookingItemService->seriesByWeekday($start, $end,$place_id);   // [YYYY-MM-DD => count]
        }

        // Khoảng rất ngắn -> trả theo ngày
        return $this->bookingItemService->seriesByDay($start, $end, $place_id);
    }
}