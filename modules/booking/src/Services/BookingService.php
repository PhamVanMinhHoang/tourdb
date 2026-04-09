<?php

namespace Vietiso\Modules\Booking\Services;

use Carbon\Carbon;
use Vietiso\Core\Collection\Collection;
use Vietiso\Core\Context\Context;
use Vietiso\Core\Database\DB;
use Vietiso\Core\Date\Date;
use Vietiso\Modules\Booking\DTOs\BookingDTO;
use Vietiso\Modules\Booking\DTOs\BookingItemDTO;
use Vietiso\Modules\Booking\DTOs\BookingTicketDTO;
use Vietiso\Modules\Booking\Enums\BookingStatus;
use Vietiso\Modules\Booking\Enums\TypeService;
use Vietiso\Modules\Booking\Models\Booking;
use Vietiso\Modules\Booking\Models\BookingItem;
use Vietiso\Modules\Common\Services\BaseService;
use Vietiso\Modules\Customer\Models\Customer;
use Vietiso\Modules\Payment\DTOs\PaymentStatusDTO;
use Vietiso\Modules\Payment\Enums\PaymentType;
use Vietiso\Modules\Payment\PaymentInterface;
use Vietiso\Modules\Common\Enums\PriceType;
use Vietiso\Modules\Payment\Enums\PaymentStatus;
use Vietiso\Modules\Ticket\Services\TicketPriceServiceInterface;

class BookingService extends BaseService implements BookingServiceInterface
{
    protected string $model = Booking::class;

    public function __construct(
        protected BookingItemServiceInterface $bookingItemService,
        protected PaymentInterface $payment,
        protected TicketPriceServiceInterface $ticketPriceService
    ) {}

    public function createEmptyBooking(): Booking
    {
        return DB::transaction(function () {
            $booking = $this->model()->create([
                'deleted_at' => Date::now()
            ]);
            $booking->code = $this->generateBookingCode($booking->id);
            $booking->save();
            return $booking;
        });
    }

    public function updateBooking(BookingDTO $bookingDTO): Booking|false
    {
        return $this->model()->create($bookingDTO);
    }

    /**
     * Thêm booking ticket.
     */
    public function createBookingTicket(BookingTicketDTO $bookingTicketDTO): Booking
    {
        return DB::transaction(function () use ($bookingTicketDTO) {
            $ticketPriceIds = [];
            $arrQuantity = [];
            foreach ($bookingTicketDTO->ticket_prices as $ticketPrice) {
                $ticketPriceIds[] = $ticketPrice->ticket_price_id;
                $arrQuantity[$ticketPrice->ticket_price_id] = $ticketPrice->quantity;
            }

            $ticketPrices = $this->ticketPriceService->getListTicketPriceByIds(
                $ticketPriceIds,
                PriceType::tryFrom($bookingTicketDTO->price_type)
            );

            $listTicketPrices = new Collection;
            foreach ($ticketPrices as $ticketPrice) {
                $listTicketPrices[$ticketPrice->id] = [
                    'price_before_tax' => $ticketPrice->price_before_tax,
                    'price_after_tax' => $ticketPrice->price_after_tax,

                    'total_price_before_tax' => $ticketPrice->price_before_tax * $arrQuantity[$ticketPrice->id],
                    'total_price_after_tax' => $ticketPrice->price_after_tax * $arrQuantity[$ticketPrice->id],

                    'quantity' => $arrQuantity[$ticketPrice->id],
                    'tax' => $ticketPrice->tax,
                    'tax_included' => $ticketPrice->tax_included
                ];
            }

            if ($bookingTicketDTO->customer_id > 0) {
                $customer = Customer::find($bookingTicketDTO->customer_id);
            }

            $bookingTicket = $this->model()->create([
                'customer_id' => $bookingTicketDTO->customer_id,
                'full_name' => !empty($customer['full_name']) ? $customer['full_name'] : null,
                'email' => !empty($customer['email']) ? $customer['email'] : null,
                'phone' => !empty($customer['phone']) ? $customer['phone'] : null,
                'total_price' => $listTicketPrices->sum('total_price_after_tax'),
                'total_price_before_tax' => $listTicketPrices->sum('total_price_before_tax'),
                'currency_id' => 1299,
                'status' => BookingStatus::PENDING,
                'business_id' => $bookingTicketDTO->business_id,
                'business_tax_code' => $bookingTicketDTO->business_tax_code,
                'business_name' => $bookingTicketDTO->business_name,
                'business_address' => $bookingTicketDTO->business_address,
                'business_phone' => $bookingTicketDTO->business_phone,
                'business_email' => $bookingTicketDTO->business_email,
                'usage_date' => $bookingTicketDTO->usage_date,
                'counter_id' => $bookingTicketDTO->counter_id,
                'price_type' => PriceType::tryFrom($bookingTicketDTO->price_type),
            ]);
            $bookingTicket->code = $this->generateBookingCode($bookingTicket->id);
            $bookingTicket->save();

            foreach ($bookingTicketDTO->ticket_prices as $ticketPrice) {
                $tmpTicketPrice = $listTicketPrices[$ticketPrice->ticket_price_id];
                $this->bookingItemService->insert(BookingItemDTO::fromArray([
                    'booking_id' => $bookingTicket->id,
                    'type_service' => TypeService::TICKET,
                    'entity_id' => $ticketPrice->ticket_price_id,
                    'quantity' => $ticketPrice->quantity,

                    'price_sale_before_tax' => $tmpTicketPrice['price_before_tax'],
                    'price_sale_after_tax' => $tmpTicketPrice['price_after_tax'],

                    'total_sale_before_tax' => $tmpTicketPrice['total_price_before_tax'],
                    'total_sale_after_tax' => $tmpTicketPrice['total_price_after_tax'],

                    'tax' => $tmpTicketPrice['tax'],
                    'tax_included' => $tmpTicketPrice['tax_included'],

                    'business_id' => Context::get('user.business_id'),
                ]));
            }

            $paymentType = PaymentType::tryFrom($bookingTicketDTO->payment_type);
            if (
                $paymentType == PaymentType::NEXTPAY_QR
                || $paymentType == PaymentType::NEXTPAY_SDK
            ) {
                $bookingTicket->code  = $this->payment
                    ->driver($paymentType)
                    ->pay(
                        $bookingTicket->id,
                        $bookingTicket->total_price
                    );
            }

            return $bookingTicket;
        });
    }

    /**
     * Kiểm tra tình trạng booking ticket.
     */
    public function checkQRStatusBookingTicket(Booking|int $booking): PaymentStatusDTO
    {
        if (is_int($booking)) {
            $booking = $this->find($booking);
        }

        return $this->payment->driver(PaymentType::NEXTPAY_QR)
            ->check($booking->id, $booking->total_price_before_tax);
    }

    /**
     * Hủy booking ticket.
     */
    public function cancelQRBookingTicket(Booking|int $booking): bool
    {
        return DB::transaction(function () use ($booking) {
            if (is_int($booking)) {
                $booking = $this->find($booking);
            }
            $totalPrice = $booking->total_price_before_tax;
            $booking->status = BookingStatus::CANCEL;

            if ($booking->save()) {
                $canceled = $this->payment
                    ->driver(PaymentType::NEXTPAY_QR)
                    ->cancel($booking->id, $totalPrice);
                if ($canceled) {
                    return true;
                }

                throw new \Exception('Cancel booking ticket failed.');
            }

            return false;
        });
    }

    /**
     * Kiểm tra tình trạng booking ticket qua atm.
     */
    public function checkATMStatusBookingTicket(Booking|int $booking): PaymentStatusDTO
    {
        if (is_int($booking)) {
            $booking = $this->find($booking);
        }
        return $this->payment->driver(PaymentType::NEXTPAY_SDK)
            ->check($booking->id, $booking->total_price_before_tax);
    }

    /**
     * Hủy atm booking ticket.
     */
    public function cancelATMBookingTicket(Booking|int $booking): bool
    {
        return DB::transaction(function () use ($booking) {
            if (is_int($booking)) {
                $booking = $this->find($booking);
            }

            $booking->status = BookingStatus::CANCEL;
            if ($booking->save()) {
                $canceled = $this->payment->driver(PaymentType::NEXTPAY_SDK)->cancel(
                    $booking->id,
                    $booking->total_price_before_tax
                );
                if (!$canceled) {
                    throw new \Exception('Hủy thanh toán thất bại.');
                }
            }
            return true;
        });
    }

    /**
     * Lấy thông tin doanh thu vé tại một địa điểm trong ngày.
     */
    public function getDailyBookedAmountByService(TypeService $typeService, int|array $entityId, Date $date)
    {
        $bookingItem = $this->bookingItemService->model()->getTable();
        $query = $this->model()
            ->join($bookingItem, 'bookings.id', "$bookingItem.booking_id")
            ->where("$bookingItem.type_service", $typeService)
            ->where('bookings.status', BookingStatus::COMPLETED)
            ->whereBetween('bookings.created_at', [
                $date->startOfDay()->format('Y-m-d H:i:s'),
                $date->endOfDay()->format('Y-m-d H:i:s')
            ])
            ->selectRaw("sum(default_$bookingItem.price_sale_after_tax) as total_price")
            ->addSelectRaw("sum(default_$bookingItem.quantity) as total_quantity");

        if (is_int($entityId)) {
            $query->where("$bookingItem.entity_id", $entityId);
        } else if (is_array($entityId)) {
            $query->whereIn("$bookingItem.entity_id", $entityId);
        }

        $item = $query->first();

        if (empty($item)) {
            return [
                'total_price' => 0,
                'total_quantity' => 0,
            ];
        }

        return [
            'total_price' => $item->total_price,
            'total_quantity' => (int) $item->total_quantity,
        ];
    }

    /**
     * Tạo booking code dựa trên booking id.
     */
    protected function generateBookingCode(int $id, int $length = 8): string
    {
        // Base62: 0-9, A-Z, a-z
        $characters = '0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz';
        $base = strlen($characters);

        // Chuyển ID sang chuỗi Base62
        $code = '';
        $num = $id;
        do {
            $code = $characters[$num % $base] . $code;
            $num = intdiv($num, $base);
        } while ($num > 0);

        // Thêm ký tự ngẫu nhiên nếu còn thiếu độ dài
        $remaining = $length - strlen($code);
        for ($i = 0; $i < $remaining; $i++) {
            $code .= $characters[random_int(0, $base - 1)];
        }

        return $code;
    }

    /**
     * Lấy tổng số người mua trong khoảng thời gian của 1 điểm.
     */
    public function totalCustomerBookInDateRange(string|Carbon|null $startDate, string|Carbon|null $endDate, $place_id): ?int
    {
        $query = DB::table('bookings as b')
            ->join('counters as c', 'c.id', 'b.counter_id', '=')
            ->where('c.place_id', $place_id)
            ->where('b.customer_id', 0, '>')
            ->whereNull('b.deleted_at');

        if (!empty($startDate) && !empty($endDate)) {
            $query->whereBetween('b.created_at', [$startDate, $endDate]);
        };

        $result = $query->distinct()->count('customer_id');

        return $result;
    }

    /**
     * Lấy tổng vế bán cho từng quầy trong khoảng thời gian của 1 điểm.
     */
    public function totalQuantityForCounterInDateRange(string|Carbon|null $startDate, string|Carbon|null $endDate, $place_id): ?Collection
    {
        $table = $this->model()->getTable();
        $query = $this->model()
            ->from("$table as b")
            ->join('booking_items as bi', 'bi.booking_id', 'b.id', '=')
            ->join('counters as c', 'c.id', 'b.counter_id', '=')
            ->join('payments as p', 'p.booking_id', 'b.id', '=')
            ->where('p.status', PaymentStatus::PAID)
            ->where('c.place_id', $place_id)
            ->selectRaw(
                'default_b.counter_id, 
                default_c.title as counter_title,
                SUM(default_bi.quantity) as total_quantity',
            );
        if (!empty($startDate) && !empty($endDate)) {
            $query->whereBetween('b.created_at', [$startDate, $endDate]);
        };
        $query->whereNull('b.deleted_at')
            ->groupBy('b.counter_id');

        return $query->get();
    }

    /**
     * Lấy tổng giá bán cho từng quầy trong khoảng thời gian.
     */
    public function totalPriceForCounterInDateRange(string|Carbon|null $startDate, string|Carbon|null $endDate, $place_id): ?Collection
    {
        $table = $this->model()->getTable();
        $query = $this->model()
            ->from("$table as b")
            ->join('payments as p', 'p.booking_id', 'b.id', '=')
            ->join('counters as c', 'c.id', 'b.counter_id', '=')
            ->where('c.place_id', $place_id)
            ->selectRaw(
                'default_b.counter_id, 
                SUM(default_p.price) as total_price',
            );
            if (!empty($startDate) && !empty($endDate)) {
                $query->whereBetween('b.created_at', [$startDate, $endDate]);
            };
            $query
            ->whereNull('b.deleted_at')
            ->whereNull('p.deleted_at')
            ->where('p.status', PaymentStatus::PAID)
            ->groupBy('b.counter_id');

        return $query->get();
    }

    /**
     * Lấy 1 bản ghi booking theo ID.
     */
    public function getOne(int $bookingId): ?Booking
    {
        $query = $this->model()
            ->whereNull('deleted_at')
            ->where('id', $bookingId)
            ->first();
        return $query;
    }

    /**
     * Lấy full thông tin booking
     */
    public function getFullInfoBooking(int $bookingId, string $langId = 'vi'): ?Booking
    {
        $query = $this->model()
            ->select(
                'bookings.id as booking_id',
                'bookings.code',
                'bookings.customer_id',
                'bookings.full_name',
                'bookings.email',
                'bookings.phone',
                'bookings.promotion_code',
                'bookings.total_price',
                'bookings.total_price_before_tax',
                'bookings.total_discount',
                'bookings.total_deposit',
                'bookings.currency_id',
                'bookings.status',
                'bookings.usage_date',
                'bookings.service_usage_status',
                'bookings.price_type',
                'bookings.created_user_id',     //Người bán vé

                'payments.id as payment_id',
                'payments.invoice_id',
                'payments.status as payment_status',
                'payments.payment_method_id',
                'payments.transaction_code',
                'payments.payment_date',

                'counters.id as counter_id',
                'counters.title as counter_title',

                'customers.first_name',
                'customers.last_name',
                'customers.full_name',
                'customers.country_id',

                'countries.name as country_name',
            )
            ->join('payments', 'payments.booking_id', 'bookings.id')
            ->join('counters', 'counters.id', 'bookings.counter_id')
            ->join('customers', 'customers.id', 'bookings.customer_id')
            ->join('countries', 'countries.code', 'customers.country_id')
            ->where('bookings.id', $bookingId)
            ->where('countries.lang_id', $langId)
            ->whereNull('bookings.deleted_at');

        return $query->first();
    }

    /**
     * Lấy danh sách booking sắp sử dụng của customer.
     */
    public function getListUpcomingBookingByCustomerId(int $customerId): Collection
    {
        $bookings = $this->model()
            ->where('customer_id', $customerId)
            ->whereIn('status', [
                BookingStatus::PENDING,
                BookingStatus::CONFIRM,
                BookingStatus::HOLD,
            ])
            ->whereNull('deleted_at')
            ->get();

        $bookingItems = $this->bookingItemService->getListBookingItemByBookingIds($bookings->pluck('id'));
        return $this->mapBookingItemsToBooking($bookings, $bookingItems);
    }

    /**
     * Lấy danh sách booking đã dùng của customer.
     */
    public function getListCompletedBookingByCustomerId(int $customerId): Collection
    {
        $bookings = $this->model()
            ->where('customer_id', $customerId)
            ->where('status', BookingStatus::COMPLETED)
            ->whereNull('deleted_at')
            ->get();

        $bookingItems = $this->bookingItemService->getListBookingItemByBookingIds($bookings->pluck('id'));
        return $this->mapBookingItemsToBooking($bookings, $bookingItems);
    }

    /**
     * Lấy danh sách booking đã hủy của customer.
     */
    public function getListCanceledBookingByCustomerId(int $customerId): Collection
    {
        $bookings = $this->model()
            ->where('customer_id', $customerId)
            ->where('status', BookingStatus::CANCEL)
            ->whereNull('deleted_at')
            ->get();

        $bookingItems = $this->bookingItemService->getListBookingItemByBookingIds($bookings->pluck('id'));
        return $this->mapBookingItemsToBooking($bookings, $bookingItems);
    }

    protected function mapBookingItemsToBooking(Collection $bookings, Collection $bookingItems): Collection
    {
        $bookings = $bookings->map(function (Booking $booking) use ($bookingItems) {
            $booking->items = $bookingItems->filter(fn(BookingItem $item) => $item->booking_id == $booking->id);
            return $booking;
        });

        return $bookings;
    }
}