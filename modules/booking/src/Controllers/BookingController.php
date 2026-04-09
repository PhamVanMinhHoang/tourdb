<?php

namespace Vietiso\Modules\Booking\Controllers;

use Vietiso\Core\Context\Context;
use Vietiso\Core\Database\DB;
use Vietiso\Core\Date\Date;
use Vietiso\Core\Http\Request;
use Vietiso\Core\Http\Response;
use Vietiso\Core\Route\Attributes\Get;
use Vietiso\Core\Route\Attributes\Group;
use Vietiso\Core\Route\Attributes\Post;
use Vietiso\Modules\Booking\DTOs\BookingDTO;
use Vietiso\Modules\Booking\Enums\TypeService;
use Vietiso\Modules\Booking\Enums\Vat;
use Vietiso\Modules\Booking\Models\Booking;
use Vietiso\Modules\Booking\Models\BookingItem;
use Vietiso\Modules\Booking\Services\BookingItemServiceInterface;
use Vietiso\Modules\Booking\Services\BookingServiceInterface;
use Vietiso\Modules\Common\Middlewares\AuthMiddleware;
use Vietiso\Modules\Common\Models\Currency;
use Vietiso\Modules\Customer\Middlewares\AuthCustomer;

#[Group(
    'api/booking',
    middlewares: [AuthMiddleware::class]
)]
class BookingController
{
    public function __construct(
        protected BookingServiceInterface $bookingService,
        protected BookingItemServiceInterface $bookingItemService,
    ) {}

    #[Post(
        uri: '',
        description: 'Thêm mới hoặc cập nhật booking.'
    )]
    public function updateBooking(BookingDTO $bookingDTO)
    {
        $booking = $this->bookingService->updateBooking($bookingDTO);
        if (!empty($booking)) {
            return Response::json([
                'message' => 'Save booking successful.',
            ]);
        }

        return Response::json([
            'message' => 'Save booking failed.',
        ], 500);
    }

    #[Get(
        uri: '{booking:\d+}'
    )]
    public function getDetailBooking(Request $request, Booking $booking)
    {
        $langId = $request->getPreferredLanguage() ?? 'en';
        return Response::json([
            'message' => 'Get booking successful.',
            'booking' => $booking,
            'currencies' => Currency::get(),
            'vat' => Vat::toArray($langId),
            'services' => TypeService::toArray($langId),
        ]);
    }

    #[Get(
        uri: '{booking:\d+}/items',
        description: 'Danh sách booking items cho người xoát vé.'
    )]
    public function getBookingTicketItemsByBookingId(Booking $booking)
    {
        $bookingItems = $this->bookingItemService->getListBookingItemsForChecker($booking->id);
        return Response::json([
            'message' => 'Get booking ticket items successful.',
            'booking_items' => $bookingItems,
        ]);
    }

    #[Post(
        uri: '{bookingItem:\d+}/apply-service',
        description: 'Sử dụng dịch vụ.'
    )]
    public function checkServiceUsage(BookingItem $bookingItem)
    {
        return DB::transaction(function () use ($bookingItem) {
            $bookingItem->used_time    = Date::now();
            $bookingItem->usage_status = 1;
            $bookingItem->checker_id   = Context::get('user.user_id');

            if (! $bookingItem->save()) {
                return Response::json([
                    'result'  => 'error',
                    'message' => 'Apply service failed.',
                ], 500);
            }

            Booking::query()
                ->whereKey($bookingItem->booking_id)
                ->update([
                    'service_usage_status' => $this->bookingItemService
                        ->getOverallUsageStatusByBookingId($bookingItem->booking_id),
                ]);

            return Response::json([
                'result'  => 'success',
                'message' => 'Apply service successful.',
            ]);
        });
    }

    #[Post(
        uri: 'create-booking-empty',
        description: 'Thêm mới booking rỗng'
    )]
    public function createEmptyBooking()
    {
        $booking = $this->bookingService->createEmptyBooking();
        if (!empty($booking)) {
            return Response::json([
                'message' => 'Create empty booking successful.',
                'booking' => $booking,
            ]);
        }

        return Response::json([
            'message' => 'Create empty booking failed.',
        ], 500);
    }

    #[Get(
        uri: 'visitvietnam',
        middlewares: [AuthCustomer::class],
        excludedMiddlewares: [AuthMiddleware::class],
        description: 'Lấy danh sách booking của khách hàng của trang visit vietnam.',
    )]
    public function getListBooking(Request $request)
    {
        $customerId = Context::get('customer_id');
        $type = strtolower($request->query('type', 'cancelled'));

        $bookings = match ($type) {
            'upcoming' => $this->bookingService->getListUpcomingBookingByCustomerId($customerId),
            'completed' => $this->bookingService->getListCompletedBookingByCustomerId($customerId),
            default => $this->bookingService->getListCanceledBookingByCustomerId($customerId)
        };

        return Response::json([
            'message' => 'Get list booking successful.',
            'bookings' => $bookings,
        ]);
    }
}
