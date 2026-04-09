<?php

namespace Vietiso\Modules\Ticket\Repositories;

use Vietiso\Core\Collection\Collection;
use Vietiso\Core\Context\Context;
use Vietiso\Core\Database\DB;
use Vietiso\Core\Database\Query\JoinClause;
use Vietiso\Core\Date\Date;
use Vietiso\Core\Log\Log;
use Vietiso\Core\Pagination\Paginator;
use Vietiso\Modules\Booking\Models\Booking;
use Vietiso\Modules\Common\Services\BaseService;
use Vietiso\Modules\Ticket\Models\Place;

class PlaceRepository extends BaseService implements PlaceRepositoryInterface
{
    protected string $model = Place::class;

    /**
     * Danh sách booking của một điểm bán vé của business.
     * Có phân trang.
     * Có thể lọc theo: counter_id, staff_id, khoảng thời gian (theo created_at)
     * Tìm kiếm theo: id, customer full_name
     */
    public function listPlaceBooking(int $place_id, array $params): Paginator
    {
        $perPage = $params['per_page'] ?? 10;
        $page = $params['page'] ?? 1;
        $businessId = Context::get('user.business_id');

        $query = Booking::query()
            ->join('booking_items as bk_i', 'bk_i.booking_id', 'bookings.id')
            ->join('payments as p', 'p.booking_id', 'bookings.id')
            ->leftJoin('customers', 'customers.id', 'bookings.customer_id')
            ->leftJoin('counters', function (JoinClause $join) use ($place_id) {
                $join->on('counters.id', 'bookings.counter_id')
                    ->whereNull('counters.deleted_at');
            })
            ->where('counters.place_id', $place_id)
            ->where('bk_i.business_id', $businessId);

        if (!empty($params['search'])) {
            $query->where(function ($w) use ($params) {
                $w->where('bookings.id', "%{$params['search']}%", 'LIKE')
                    ->orWhere('customers.full_name', "%{$params['search']}%", 'LIKE');
            });
        }

        if (!empty($params['counter_id'])) {
            $query->where('bookings.counter_id', $params['counter_id']);
        }
        if (!empty($params['staff_id'])) {
            $query->where('bookings.created_user_id', $params['staff_id']);
        }
        if (isset($params['payment_status'])) {
            $query->where('p.status', $params['payment_status']);
        }

        // Lọc khoảng thời gian theo cột created_at trong bảng bookings
        if (!empty($params['start_date']) && !empty($params['end_date'])) {
            $query->whereBetween('bookings.created_at', [
                (new Date($params['start_date']))->startOfDay()->format('Y-m-d H:i:s'),
                (new Date($params['end_date']))->endOfDay()->format('Y-m-d H:i:s')
            ]);
        }

        $query->groupBy('bookings.id');
        $query->select(
            'bookings.id as booking_id',
            'bookings.total_price',
            'bookings.created_at as booking_date',
            'bookings.created_user_id as staff_id',
            DB::raw("COUNT(default_bookings.id) as total_items"),
            'p.status as payment_status',
            DB::raw("MAX(default_bk_i.used_time) as last_used_time"),
            'customers.full_name as customer_name',
            'counters.title as counter_name'
        )
        ->orderBy('bookings.created_at');

        return $query->paginate($perPage, $page);
    }

    /**
     * Lấy thông tin điểm bán vé
     * 
     * @param int $place_id
     * @return Collection
     */
    public function getOne(int $place_id): ?Place
    {
        $business_id = Context::get('user.business_id');
        $query = $this->model()
            ->where('id', $place_id)
            ->where('business_id', $business_id)
            ->whereNull('deleted_at')
            ->first();
        return $query;
    }

    public function getPlaceByDomain(string $domain): ?Place
    {
        $query = $this->model()
            ->where('website_url', $domain)
            ->whereNull('deleted_at')
            ->first();
        return $query;
    }
}
