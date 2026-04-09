<?php

namespace Vietiso\Modules\Ticket\Repositories;

use Vietiso\Core\Collection\Collection;
use Vietiso\Core\Pagination\Paginator;
use Vietiso\Modules\Common\Services\BaseServiceInterface;
use Vietiso\Modules\Ticket\Models\Place;

interface PlaceRepositoryInterface extends BaseServiceInterface
{
    /**
     * Danh sách booking của một điểm bán vé của business.
     * Có phân trang.
     * Có thể lọc theo: counter_id, staff_id, khoảng thời gian (theo created_at)
     * Tìm kiếm theo: id, customer full_name
     */
    public function listPlaceBooking(int $place_id, array $params): Paginator;

    /**
     * Lấy thông tin điểm bán vé
     * 
     * @param int $place_id
     * @return Collection
     */
    public function getOne(int $place_id): ?Place;

    public function getPlaceByDomain(string $domain): ?Place;
}
