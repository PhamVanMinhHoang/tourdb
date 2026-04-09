<?php

namespace Vietiso\Modules\Accommodation\Repositories\Interfaces;

use Vietiso\Modules\Common\Services\BaseServiceInterface;

interface AccommodationRepositoryInterface extends BaseServiceInterface
{
    /**
     * Lấy các thông tin của cơ sở lưu trú theo ID.
     * @param int $id
     * @param int $businessId
     * @return array
     */

    public function detail(int $id, int $businessId): array;

    public function list(array $filters, $businessId): \Vietiso\Core\Pagination\Paginator;

    /**
     * Create a new accommodation record.
     * @param array $data
     */
    public function create(array $data);

    public function updateAccommodation(int $id, array $data): int;

    public function getLogoMediaId(int $id): ?int;
}