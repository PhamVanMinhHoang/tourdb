<?php

namespace Vietiso\Modules\Ticket\Services\Implements;

use Vietiso\Modules\Ticket\Services\Contracts\PlaceServiceInterface;
use Vietiso\Modules\Ticket\Repositories\PlaceRepositoryInterface;
use Vietiso\Modules\Booking\Services\BookingItemServiceInterface;
use Vietiso\Modules\Booking\Enums\OverallUsageStatusEnum;
use Vietiso\Modules\Payment\Enums\PaymentStatus;
use Vietiso\Modules\Common\Helpers\Company;
use Vietiso\Modules\Ticket\Models\Place;
use Vietiso\Core\Context\Context;
use Vietiso\Core\Date\Date;

class PlaceService implements PlaceServiceInterface
{
    public function __construct(
        protected PlaceRepositoryInterface $placeRepository,
        protected BookingItemServiceInterface $bookingItemService
    ) {}

    /**
     * Lấy danh sách booking của một điểm bán vé của business.
     * gán tên nhân viên vào từng booking
     */
    public function listPlaceBooking(int $place_id, $lang_id, array $params): array
    {
        $business_id = Context::get('user.business_id');

        // Lấy danh sách nhân viên
        $list_staff = Company::listStaff($business_id, $lang_id);

        $list_booking = $this->placeRepository->listPlaceBooking($place_id, $params);

        $list_booking->getData()->map(function ($item) use ($lang_id, $list_staff) {
            // booking_date: "2025-08-21 09:30:18", convert to "09:30 21/08/2025"
            $item['booking_date'] = Date::parse($item['booking_date'])->format('H:i d/m/Y');
            // Gán tên nhân viên
            $item['staff_name'] = $list_staff[$item['staff_id']] ?? null;
            // Trả về mảng payment_status có label, color và value
            $payment_status = PaymentStatus::tryFrom($item['payment_status']);
            $item['payment_status'] = [
                'value' => $item['payment_status'],
                'label' => $payment_status?->getLabels($lang_id),
                'color' => $payment_status?->getColor(),
                'bg_color' => $payment_status?->getBackgroundColor(),
            ];
            // Trả về trạng thái sử dụng của booking
            $usage_status = $this->bookingItemService->getOverallUsageStatusByBookingId($item['booking_id']);
            $overall_status = OverallUsageStatusEnum::tryFrom($usage_status);
            $item['usage_status'] = [
                'value' => $overall_status->value,
                'label' => $overall_status->getLabels($lang_id),
                'color' => $overall_status->getColor(),
            ];

            return $item;
        });

        return $list_booking->toArray();
    }

    /**
     * Lấy thông tin điểm bán theo ID giá vé.
     */
    public function getPlaceByTicketPriceId(int $ticketPriceId): ?Place
    {
        return $this->placeRepository->model()
            ->join('tickets', 'tickets.place_id', 'places.id')
            ->join('ticket_prices', 'ticket_prices.ticket_id', 'tickets.id')
            ->where('ticket_prices.id', $ticketPriceId)
            ->select('places.*')
            ->first();
    }

    public function getPlaceByDomain(string $domain): ?Place
    {
        return $this->placeRepository->getPlaceByDomain($domain);
    }
}