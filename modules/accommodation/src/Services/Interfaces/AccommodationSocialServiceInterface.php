<?php

namespace Vietiso\Modules\Accommodation\Services\Interfaces;

use Vietiso\Core\Collection\Collection;

interface AccommodationSocialServiceInterface
{
    public function listFullSocial(int $accId): array;
    public function create($data, int $accommodationId);

    /**
     * Xóa các social của 1 accommodation
     * Gọi từ AccommodationSocialRepository
     * @param int $accommodationId
     */
    public function deleteByAccommodationId(int $accommodationId);
}